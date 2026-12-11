<?php
/**
 * ROOTIFY - Get Treatment Compliance & Weekly Progress
 * GET /BACKEND/api/treatments/get_compliance.php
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
    $metrics = computePatientTreatmentMetrics($pdo, $patientId, $month);

    $reminders = array_values(array_filter(
        $metrics['treatments'],
        static fn(array $t): bool => $t['today_status'] !== 'completed'
    ));

    jsonSuccess('Treatment compliance summary loaded.', [
        'month'                 => $metrics['month'],
        'compliance_percentage' => $metrics['compliance_percentage'],
        'completed_days'        => $metrics['completed_days'],
        'scheduled_days'        => $metrics['scheduled_days'],
        'missed_days'           => $metrics['missed_days'],
        'daily_streak'          => $metrics['daily_streak'],
        'weekly_progress'       => $metrics['weekly_progress'],
        'treatments'            => $metrics['treatments'],
        'today_reminders'       => $reminders,
    ]);
} catch (Throwable $e) {
    handleApiException($e);
}
