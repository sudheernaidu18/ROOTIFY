<?php
/**
 * ROOTIFY - Authentication & Role-Based Authorization Middleware
 */

declare(strict_types=1);

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/jwt.php';

function extractBearerToken(): ?string
{
    $headers = [];
    if (function_exists('getallheaders')) {
        $headers = getallheaders();
    }

    $authHeader = $headers['Authorization']
        ?? $headers['authorization']
        ?? $_SERVER['HTTP_AUTHORIZATION']
        ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION']
        ?? '';

    if (preg_match('/Bearer\s+(.+)$/i', $authHeader, $matches)) {
        return trim($matches[1]);
    }

    // Optional PHP session fallback if browser uses same-origin PHP session
    if (session_status() === PHP_SESSION_NONE) {
        @session_start();
    }
    if (!empty($_SESSION['rootify_token'])) {
        return (string)$_SESSION['rootify_token'];
    }

    return null;
}

function authenticateUser(PDO $pdo): array
{
    $token = extractBearerToken();
    if ($token === null || $token === '') {
        jsonError('Authentication required. Please provide a valid Bearer token.', 401);
    }

    try {
        $claims = JwtHelper::decode($token);
    } catch (Throwable $e) {
        jsonError('Invalid or expired authentication token: ' . $e->getMessage(), 401);
    }

    $userId = (int)($claims['sub'] ?? 0);
    $tokenVersion = (int)($claims['ver'] ?? 0);
    if ($userId <= 0) {
        jsonError('Invalid token subject.', 401);
    }

    $stmt = $pdo->prepare(
        'SELECT id, full_name, email, phone, role, profile_image, token_version, is_active, created_at
         FROM users WHERE id = :id LIMIT 1'
    );
    $stmt->execute([':id' => $userId]);
    $user = $stmt->fetch();

    if (!$user || (int)$user['is_active'] !== 1) {
        jsonError('Account not found or inactive.', 401);
    }

    if ((int)$user['token_version'] !== $tokenVersion) {
        jsonError('Session has been logged out or revoked. Please log in again.', 401);
    }

    return $user;
}

function requireRole(PDO $pdo, string|array $allowedRoles): array
{
    $user = authenticateUser($pdo);
    $roles = is_array($allowedRoles) ? $allowedRoles : [$allowedRoles];

    if (!in_array($user['role'], $roles, true)) {
        jsonError('Forbidden: your account role does not have access to this resource.', 403);
    }

    return $user;
}

function requireApprovedDoctor(PDO $pdo): array
{
    $user = requireRole($pdo, 'doctor');

    $stmt = $pdo->prepare(
        'SELECT id, qualification, specialization, years_of_experience, clinic_name, clinic_address,
                consultation_fee, bio, verification_status
         FROM doctor_profiles WHERE user_id = :user_id LIMIT 1'
    );
    $stmt->execute([':user_id' => $user['id']]);
    $profile = $stmt->fetch();

    if (!$profile) {
        jsonError('Doctor profile not found.', 404);
    }

    if ($profile['verification_status'] !== 'approved') {
        jsonError(
            'Your doctor account is currently "' . $profile['verification_status'] . '". Verification approval is required before accessing patient medical records or managing consultations.',
            403
        );
    }

    $user['doctor_profile'] = $profile;
    return $user;
}
