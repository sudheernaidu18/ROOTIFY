<?php
/**
 * ROOTIFY - Mark Daily Treatment Completed or Missed
 * POST /BACKEND/api/treatments/mark_completed.php
 */

declare(strict_types=1);

require_once __DIR__ . '/../../config/auth_middleware.php';
require_once __DIR__ . '/../../config/treatment_helper.php';

setupApiHeaders();
requireMethod('POST');

try {
    $pdo = Database::getConnection();
    $user = requireRole($pdo, 'patient');
    $patientId = (int)$user['id'];

    $input = getJsonInput();
    $treatmentId = (int)($input['treatment_id'] ?? 0);
    $logDate = cleanString($input['log_date'] ?? date('Y-m-d'));
    $status = strtolower(cleanString($input['status'] ?? 'completed'));
    $notes = cleanString($input['notes'] ?? '');

    if ($treatmentId <= 0) {
        jsonError('Valid treatment_id is required.', 422);
    }
    if (!validateDateString($logDate) || $logDate > date('Y-m-d')) {
        jsonError('log_date must be today or an earlier date (YYYY-MM-DD).', 422);
    }
    if (!in_array($status, ['completed', 'missed'], true)) {
        jsonError('Status must be completed or missed.', 422);
    }

    $tStmt = $pdo->prepare('SELECT id, treatment_name, start_date FROM treatments WHERE id = :id AND patient_id = :pid AND is_active = 1 LIMIT 1');
    $tStmt->execute([':id' => $treatmentId, ':pid' => $patientId]);
    $treatment = $tStmt->fetch();
    if (!$treatment) {
        jsonError('Active treatment not found.', 404);
    }

    $completedAt = $status === 'completed' ? date('Y-m-d H:i:s') : null;
    $stmt = $pdo->prepare(
        'INSERT INTO treatment_logs (treatment_id, patient_id, log_date, status, completed_at, notes)
         VALUES (:tid, :pid, :ldate, :status, :cat, :notes)
         ON DUPLICATE KEY UPDATE
           status = VALUES(status),
           completed_at = VALUES(completed_at),
           notes = VALUES(notes)'
    );
    $stmt->execute([
        ':tid'    => $treatmentId,
        ':pid'    => $patientId,
        ':ldate'  => $logDate,
        ':status' => $status,
        ':cat'    => $completedAt,
        ':notes'  => $notes !== '' ? $notes : null,
    ]);

    $metrics = computePatientTreatmentMetrics($pdo, $patientId, substr($logDate, 0, 7));

    jsonSuccess('Treatment log updated for ' . $logDate . '.', [
        'treatment_id'          => $treatmentId,
        'log_date'              => $logDate,
        'status'                => $status,
        'compliance_percentage' => $metrics['compliance_percentage'],
        'daily_streak'          => $metrics['daily_streak'],
        'completed_days'        => $metrics['completed_days'],
        'scheduled_days'        => $metrics['scheduled_days'],
    ]);
} catch (Throwable $e) {
    handleApiException($e);
}
