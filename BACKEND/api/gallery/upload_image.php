<?php
/**
 * ROOTIFY - Four-Angle Clinical Hair Gallery Upload
 * POST /BACKEND/api/gallery/upload_image.php (multipart/form-data)
 * Fields: image (file), angle ('Frontal'|'Left Lateral'|'Right Lateral'|'Vertex'),
 *         capture_date (YYYY-MM-DD, optional), notes (optional)
 */

declare(strict_types=1);

require_once __DIR__ . '/../../config/auth_middleware.php';

setupApiHeaders();
requireMethod('POST');

try {
    $pdo = Database::getConnection();
    $user = requireRole($pdo, 'patient');
    $patientId = (int)$user['id'];

    $angle = cleanString($_POST['angle'] ?? '');
    $validAngles = ['Frontal', 'Left Lateral', 'Right Lateral', 'Vertex'];
    if (!in_array($angle, $validAngles, true)) {
        jsonError('Angle must be one of: Frontal, Left Lateral, Right Lateral, Vertex.', 422);
    }

    $captureDate = cleanString($_POST['capture_date'] ?? date('Y-m-d'));
    if (!validateDateString($captureDate)) {
        jsonError('Invalid capture_date format. Use YYYY-MM-DD.', 422);
    }

    $notes = cleanString($_POST['notes'] ?? '');

    if (empty($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
        $errCode = $_FILES['image']['error'] ?? -1;
        jsonError('Image upload failed or no image file provided (error code: ' . $errCode . ').', 422);
    }

    $file = $_FILES['image'];
    $fileSize = (int)$file['size'];
    if ($fileSize <= 0 || $fileSize > MAX_UPLOAD_SIZE_BYTES) {
        jsonError('Image file size must be between 1 byte and 5 MB.', 422);
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $finfo->file($file['tmp_name']);
    if (!isset(ALLOWED_IMAGE_MIMES[$mimeType])) {
        jsonError('Unsupported image format. Only JPG, PNG, and WEBP are allowed.', 422);
    }

    if (@getimagesize($file['tmp_name']) === false) {
        jsonError('Uploaded file is not a valid image.', 422);
    }

    if (!is_dir(CLINICAL_UPLOAD_DIR)) {
        mkdir(CLINICAL_UPLOAD_DIR, 0755, true);
    }

    $ext = ALLOWED_IMAGE_MIMES[$mimeType];
    $angleSlug = strtolower(str_replace(' ', '_', $angle));
    $safeName = sprintf('p%d_%s_%s_%s.%s', $patientId, $angleSlug, date('Ymd'), bin2hex(random_bytes(6)), $ext);
    $destPath = CLINICAL_UPLOAD_DIR . DIRECTORY_SEPARATOR . $safeName;

    if (!move_uploaded_file($file['tmp_name'], $destPath)) {
        jsonError('Could not save uploaded image to server storage.', 500);
    }

    $relPath = 'uploads/clinical_images/' . $safeName;
    $stmt = $pdo->prepare(
        'INSERT INTO clinical_images (patient_id, angle, image_path, file_name, file_size, mime_type, capture_date, notes)
         VALUES (:pid, :angle, :path, :fname, :fsize, :mime, :cdate, :notes)'
    );
    $stmt->execute([
        ':pid'   => $patientId,
        ':angle' => $angle,
        ':path'  => $relPath,
        ':fname' => $safeName,
        ':fsize' => $fileSize,
        ':mime'  => $mimeType,
        ':cdate' => $captureDate,
        ':notes' => $notes !== '' ? $notes : null,
    ]);
    $imageId = (int)$pdo->lastInsertId();

    jsonSuccess('Clinical image uploaded successfully.', [
        'image' => [
            'id'           => $imageId,
            'patient_id'   => $patientId,
            'angle'        => $angle,
            'image_path'   => $relPath,
            'image_url'    => buildPublicUploadUrl($relPath),
            'file_name'    => $safeName,
            'file_size'    => $fileSize,
            'mime_type'    => $mimeType,
            'capture_date' => $captureDate,
            'notes'        => $notes,
        ],
    ], 201);
} catch (Throwable $e) {
    handleApiException($e);
}
