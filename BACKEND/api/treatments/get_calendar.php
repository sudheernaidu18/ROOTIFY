<?php
/**
 * ROOTIFY - Get Serum Calendar & Monthly Schedule
 * GET /BACKEND/api/treatments/get_calendar.php?month=YYYY-MM&treatment_id=...
 */

declare(strict_types=1);

require_once __DIR__ . '/../../config/auth_middleware.php';
require_once __DIR__ . '/../../config/treatment_helper.php';

setupApiHeaders();
requireMethod('GET');

try {
    $pdo = Database::getConnection();
    $user = requireRole($pdo, 'patient');
    $patientId = (int)$user['id'];

    $month = cleanString($_GET['month'] ?? date('Y-m'));
    if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
        jsonError('Invalid month format. Use YYYY-MM.', 422);
    }
    $treatmentId = isset($_GET['treatment_id']) ? (int)$_GET['treatment_id'] : null;

    $metrics = computePatientTreatmentMetrics($pdo, $patientId, $month, $treatmentId);

    jsonSuccess('Treatment calendar loaded.', $metrics);
} catch (Throwable $e) {
    handleApiException($e);
}
