<?php
/**
 * ROOTIFY - Shared API Helpers, CORS, Validation & Authorization
 */

declare(strict_types=1);

require_once __DIR__ . '/database.php';

function setupApiHeaders(): void
{
    header('Content-Type: application/json; charset=utf-8');
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
    header('X-Content-Type-Options: nosniff');

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
        http_response_code(204);
        exit;
    }
}

function jsonResponse(array $payload, int $statusCode = 200): never
{
    http_response_code($statusCode);
    echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

function jsonSuccess(string $message, array $data = [], int $statusCode = 200): never
{
    jsonResponse([
        'success' => true,
        'message' => $message,
        'data'    => $data,
    ], $statusCode);
}

function jsonError(string $message, int $statusCode = 400, array $errors = []): never
{
    $response = [
        'success' => false,
        'message' => $message,
    ];
    if (!empty($errors)) {
        $response['errors'] = $errors;
    }
    jsonResponse($response, $statusCode);
}

function requireMethod(string|array $allowedMethods): string
{
    $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    $allowed = is_array($allowedMethods) ? array_map('strtoupper', $allowedMethods) : [strtoupper($allowedMethods)];
    if (!in_array($method, $allowed, true)) {
        jsonError('Method not allowed. Allowed: ' . implode(', ', $allowed), 405);
    }
    return $method;
}

function getJsonInput(): array
{
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
    if (stripos($contentType, 'application/json') !== false) {
        $raw = file_get_contents('php://input');
        if ($raw === false || trim($raw) === '') {
            return [];
        }
        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            jsonError('Invalid JSON request body', 400);
        }
        return $decoded;
    }

    if (!empty($_POST)) {
        return $_POST;
    }

    $raw = file_get_contents('php://input');
    if ($raw !== false && trim($raw) !== '') {
        $decoded = json_decode($raw, true);
        if (is_array($decoded)) {
            return $decoded;
        }
        parse_str($raw, $parsed);
        if (is_array($parsed)) {
            return $parsed;
        }
    }

    return [];
}

function cleanString(?string $value): string
{
    return trim((string)$value);
}

function validateEmail(string $email): bool
{
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

function validateDateString(string $date): bool
{
    $dt = DateTime::createFromFormat('Y-m-d', $date);
    return $dt !== false && $dt->format('Y-m-d') === $date;
}

function validateTimeString(string $time): bool
{
    $dt = DateTime::createFromFormat('H:i:s', $time) ?: DateTime::createFromFormat('H:i', $time);
    return $dt !== false;
}

function normalizeTime(string $time): string
{
    $dt = DateTime::createFromFormat('H:i:s', $time);
    if ($dt !== false) {
        return $dt->format('H:i:s');
    }
    $dt = DateTime::createFromFormat('H:i', $time);
    if ($dt !== false) {
        return $dt->format('H:i:s');
    }
    return $time;
}

function getUploadBaseUrl(): string
{
    $forwardedProto = strtolower(trim($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''));
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || $forwardedProto === 'https'
        || (($_SERVER['HTTP_X_FORWARDED_SSL'] ?? '') === 'on');
    $scheme = $isHttps ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    // SCRIPT_NAME typically looks like /ROOTIFY/BACKEND/api/module/file.php
    $pos = strpos($scriptName, '/BACKEND/');
    $prefix = $pos !== false ? substr($scriptName, 0, $pos) : '';
    return $scheme . '://' . $host . $prefix . '/BACKEND/';
}

function buildPublicUploadUrl(?string $relativePath): ?string
{
    if ($relativePath === null || trim($relativePath) === '') {
        return null;
    }
    $clean = ltrim(str_replace('\\', '/', $relativePath), '/');
    return getUploadBaseUrl() . $clean;
}

/**
 * Checks whether an approved doctor is authorized to view a patient's private medical records.
 * Authorization rule:
 *   The patient has at least one appointment (Pending, Approved, or Completed) with this doctor.
 */
function canDoctorAccessPatient(PDO $pdo, int $doctorUserId, int $patientUserId): bool
{
    $stmt = $pdo->prepare(
        "SELECT 1 FROM appointments
         WHERE doctor_id = :doctor_id
           AND patient_id = :patient_id
           AND status IN ('Pending', 'Approved', 'Completed')
         LIMIT 1"
    );
    $stmt->execute([
        ':doctor_id'  => $doctorUserId,
        ':patient_id' => $patientUserId,
    ]);
    return (bool)$stmt->fetchColumn();
}

function createNotification(PDO $pdo, int $userId, string $title, string $message, string $type = 'system', ?int $relatedId = null): void
{
    $stmt = $pdo->prepare(
        'INSERT INTO notifications (user_id, title, message, type, related_id) VALUES (:user_id, :title, :message, :type, :related_id)'
    );
    $stmt->execute([
        ':user_id'    => $userId,
        ':title'      => $title,
        ':message'    => $message,
        ':type'       => $type,
        ':related_id' => $relatedId,
    ]);
}

function handleApiException(Throwable $e): never
{
    error_log('[ROOTIFY API ERROR] ' . $e->getMessage());
    jsonError('An internal server error occurred. Please try again later.', 500);
}
