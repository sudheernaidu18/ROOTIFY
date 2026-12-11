<?php
/**
 * ROOTIFY - User Login (Patient & Doctor)
 * POST /BACKEND/api/auth/login.php
 */

declare(strict_types=1);

require_once __DIR__ . '/../../config/helpers.php';
require_once __DIR__ . '/../../config/jwt.php';

setupApiHeaders();
requireMethod('POST');

try {
    $input = getJsonInput();
    $email = strtolower(cleanString($input['email'] ?? ''));
    $password = (string)($input['password'] ?? '');
    $expectedRole = strtolower(cleanString($input['role'] ?? ''));

    if (!validateEmail($email) || $password === '') {
        jsonError('Valid email and password are required.', 422);
    }

    $pdo = Database::getConnection();
    $stmt = $pdo->prepare(
        'SELECT id, full_name, email, phone, password_hash, role, profile_image, token_version, is_active, created_at
         FROM users WHERE email = :email LIMIT 1'
    );
    $stmt->execute([':email' => $email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        jsonError('Invalid email or password.', 401);
    }

    if ((int)$user['is_active'] !== 1) {
        jsonError('Your account is inactive. Please contact support.', 403);
    }

    if ($expectedRole !== '' && $user['role'] !== $expectedRole) {
        jsonError('This account is registered as "' . $user['role'] . '", not "' . $expectedRole . '".', 403);
    }

    $profile = null;
    if ($user['role'] === 'patient') {
        $pStmt = $pdo->prepare('SELECT age, gender, blood_group, medical_history, allergies, hair_goals FROM patient_profiles WHERE user_id = :id LIMIT 1');
        $pStmt->execute([':id' => $user['id']]);
        $profile = $pStmt->fetch() ?: null;
    } elseif ($user['role'] === 'doctor') {
        $dStmt = $pdo->prepare(
            'SELECT qualification, specialization, years_of_experience, clinic_name, clinic_address, consultation_fee, bio, verification_status
             FROM doctor_profiles WHERE user_id = :id LIMIT 1'
        );
        $dStmt->execute([':id' => $user['id']]);
        $profile = $dStmt->fetch() ?: null;
    }

    $token = JwtHelper::encode([
        'sub'  => (int)$user['id'],
        'role' => $user['role'],
        'ver'  => (int)$user['token_version'],
    ]);

    if (session_status() === PHP_SESSION_NONE) {
        @session_start();
    }
    $_SESSION['rootify_token'] = $token;
    $_SESSION['rootify_user_id'] = (int)$user['id'];
    $_SESSION['rootify_role'] = $user['role'];

    jsonSuccess('Login successful.', [
        'token' => $token,
        'user'  => [
            'id'                => (int)$user['id'],
            'full_name'         => $user['full_name'],
            'email'             => $user['email'],
            'phone'             => $user['phone'],
            'role'              => $user['role'],
            'profile_image_url' => buildPublicUploadUrl($user['profile_image']),
            'profile'           => $profile,
        ],
    ]);
} catch (Throwable $e) {
    handleApiException($e);
}
