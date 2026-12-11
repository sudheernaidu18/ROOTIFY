<?php
/**
 * ROOTIFY - Authenticated User Profile & Password Management
 * GET / POST / PUT /BACKEND/api/auth/profile.php
 */

declare(strict_types=1);

require_once __DIR__ . '/../../config/auth_middleware.php';

setupApiHeaders();
$method = requireMethod(['GET', 'POST', 'PUT']);

try {
    $pdo = Database::getConnection();
    $user = authenticateUser($pdo);

    if ($method === 'GET') {
        $profile = null;
        if ($user['role'] === 'patient') {
            $stmt = $pdo->prepare(
                'SELECT age, gender, blood_group, medical_history, allergies, hair_goals, emergency_contact
                 FROM patient_profiles WHERE user_id = :uid LIMIT 1'
            );
            $stmt->execute([':uid' => $user['id']]);
            $profile = $stmt->fetch() ?: null;
        } elseif ($user['role'] === 'doctor') {
            $stmt = $pdo->prepare(
                'SELECT dp.*, dv.license_number, dv.reviewer_notes, dv.reviewed_at
                 FROM doctor_profiles dp
                 LEFT JOIN doctor_verifications dv ON dv.doctor_profile_id = dp.id
                 WHERE dp.user_id = :uid LIMIT 1'
            );
            $stmt->execute([':uid' => $user['id']]);
            $profile = $stmt->fetch() ?: null;
        }

        $notifStmt = $pdo->prepare(
            'SELECT COUNT(*) FROM notifications WHERE user_id = :uid AND is_read = 0'
        );
        $notifStmt->execute([':uid' => $user['id']]);

        jsonSuccess('Profile loaded.', [
            'user' => [
                'id'                => (int)$user['id'],
                'full_name'         => $user['full_name'],
                'email'             => $user['email'],
                'phone'             => $user['phone'],
                'role'              => $user['role'],
                'profile_image_url' => buildPublicUploadUrl($user['profile_image']),
                'created_at'        => $user['created_at'],
                'unread_notifications' => (int)$notifStmt->fetchColumn(),
                'profile'           => $profile,
            ],
        ]);
    }

    // Password change action
    $input = getJsonInput();
    if (($input['action'] ?? '') === 'change_password' || isset($input['new_password'])) {
        $currentPassword = (string)($input['current_password'] ?? '');
        $newPassword = (string)($input['new_password'] ?? '');
        $confirmPassword = (string)($input['confirm_password'] ?? '');

        if ($currentPassword === '' || strlen($newPassword) < 8 || $newPassword !== $confirmPassword) {
            jsonError('Provide current password, a new password (min 8 chars), and matching confirmation.', 422);
        }

        $pwStmt = $pdo->prepare('SELECT password_hash FROM users WHERE id = :id LIMIT 1');
        $pwStmt->execute([':id' => $user['id']]);
        $row = $pwStmt->fetch();

        if (!$row || !password_verify($currentPassword, $row['password_hash'])) {
            jsonError('Current password is incorrect.', 401);
        }

        $newHash = password_hash($newPassword, PASSWORD_BCRYPT);
        $upStmt = $pdo->prepare('UPDATE users SET password_hash = :hash WHERE id = :id');
        $upStmt->execute([
            ':hash' => $newHash,
            ':id'   => $user['id'],
        ]);

        jsonSuccess('Password updated successfully.');
    }

    // Optional profile image upload
    if (!empty($_FILES['profile_image']) && $_FILES['profile_image']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['profile_image'];
        if ((int)$file['size'] > MAX_UPLOAD_SIZE_BYTES) {
            jsonError('Profile image exceeds 5 MB limit.', 422);
        }
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);
        if (!isset(ALLOWED_IMAGE_MIMES[$mime])) {
            jsonError('Only JPG, PNG, and WEBP images are allowed.', 422);
        }
        if (!is_dir(PROFILE_UPLOAD_DIR)) {
            mkdir(PROFILE_UPLOAD_DIR, 0755, true);
        }
        $ext = ALLOWED_IMAGE_MIMES[$mime];
        $filename = sprintf('user_%d_%s.%s', $user['id'], bin2hex(random_bytes(8)), $ext);
        $destPath = PROFILE_UPLOAD_DIR . DIRECTORY_SEPARATOR . $filename;
        if (!move_uploaded_file($file['tmp_name'], $destPath)) {
            jsonError('Failed to save profile image.', 500);
        }
        $relPath = 'uploads/profiles/' . $filename;
        $stmt = $pdo->prepare('UPDATE users SET profile_image = :img WHERE id = :id');
        $stmt->execute([':img' => $relPath, ':id' => $user['id']]);
        jsonSuccess('Profile image updated.', [
            'profile_image_url' => buildPublicUploadUrl($relPath),
        ]);
    }

    jsonError('No valid profile action provided.', 400);
} catch (Throwable $e) {
    handleApiException($e);
}
