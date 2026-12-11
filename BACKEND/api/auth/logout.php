<?php
/**
 * ROOTIFY - Logout (Revokes active JWT via token_version increment & clears session)
 * POST /BACKEND/api/auth/logout.php
 */

declare(strict_types=1);

require_once __DIR__ . '/../../config/auth_middleware.php';

setupApiHeaders();
requireMethod(['POST', 'GET']);

try {
    $pdo = Database::getConnection();
    $user = authenticateUser($pdo);

    $stmt = $pdo->prepare('UPDATE users SET token_version = token_version + 1 WHERE id = :id');
    $stmt->execute([':id' => $user['id']]);

    if (session_status() === PHP_SESSION_NONE) {
        @session_start();
    }
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    @session_destroy();

    jsonSuccess('Logged out successfully.');
} catch (Throwable $e) {
    handleApiException($e);
}
