<?php
/**
 * ROOTIFY - Delete Clinical Image
 * DELETE / POST /BACKEND/api/gallery/delete_image.php
 */

declare(strict_types=1);

require_once __DIR__ . '/../../config/auth_middleware.php';

setupApiHeaders();
requireMethod(['DELETE', 'POST']);

try {
    $pdo = Database::getConnection();
    $user = requireRole($pdo, 'patient');
    $patientId = (int)$user['id'];

    $input = getJsonInput();
    $imageId = (int)($input['image_id'] ?? $_GET['image_id'] ?? 0);
    if ($imageId <= 0) {
        jsonError('Valid image_id is required.', 422);
    }

    $stmt = $pdo->prepare('SELECT id, image_path FROM clinical_images WHERE id = :id AND patient_id = :pid LIMIT 1');
    $stmt->execute([':id' => $imageId, ':pid' => $patientId]);
    $image = $stmt->fetch();

    if (!$image) {
        jsonError('Clinical image not found or access denied.', 404);
    }

    $delStmt = $pdo->prepare('DELETE FROM clinical_images WHERE id = :id AND patient_id = :pid');
    $delStmt->execute([':id' => $imageId, ':pid' => $patientId]);

    $fullPath = BACKEND_ROOT . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $image['image_path']);
    if (is_file($fullPath)) {
        @unlink($fullPath);
    }

    jsonSuccess('Clinical image deleted successfully.', ['deleted_id' => $imageId]);
} catch (Throwable $e) {
    handleApiException($e);
}
