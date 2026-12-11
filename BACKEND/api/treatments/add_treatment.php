<?php
/**
 * ROOTIFY - Serum Calendar: Add or Deactivate Doctor-Advised Treatment
 * POST / DELETE /BACKEND/api/treatments/add_treatment.php
 */

declare(strict_types=1);

require_once __DIR__ . '/../../config/auth_middleware.php';

setupApiHeaders();
$method = requireMethod(['POST', 'DELETE']);

try {
    $pdo = Database::getConnection();
    $user = requireRole($pdo, 'patient');
    $patientId = (int)$user['id'];
    $input = getJsonInput();

    if ($method === 'DELETE' || (($input['action'] ?? '') === 'deactivate')) {
        $treatmentId = (int)($input['treatment_id'] ?? $_GET['treatment_id'] ?? 0);
        if ($treatmentId <= 0) {
            jsonError('Valid treatment_id is required.', 422);
        }
        $stmt = $pdo->prepare('UPDATE treatments SET is_active = 0 WHERE id = :id AND patient_id = :pid');
        $stmt->execute([':id' => $treatmentId, ':pid' => $patientId]);
        if ($stmt->rowCount() === 0) {
            jsonError('Treatment not found.', 404);
        }
        jsonSuccess('Treatment archived from active schedule.');
    }

    $treatmentName = cleanString($input['treatment_name'] ?? '');
    $prescribedBy = cleanString($input['prescribed_by'] ?? '');
    $frequency = max(1, min(4, (int)($input['frequency_per_day'] ?? 1)));
    $scheduleTime = cleanString($input['schedule_time'] ?? '21:00');
    $startDate = cleanString($input['start_date'] ?? date('Y-m-d'));
    $endDate = cleanString($input['end_date'] ?? '');
    $instructions = cleanString($input['instructions'] ?? '');

    if (strlen($treatmentName) < 2) {
        jsonError('Treatment or serum name is required.', 422);
    }
    if (!validateDateString($startDate)) {
        jsonError('Invalid start_date. Use YYYY-MM-DD.', 422);
    }
    if ($endDate !== '' && (!validateDateString($endDate) || $endDate < $startDate)) {
        jsonError('end_date must be a valid date on or after start_date.', 422);
    }
    if (!validateTimeString($scheduleTime)) {
        jsonError('Invalid schedule_time. Use HH:MM.', 422);
    }

    $stmt = $pdo->prepare(
        'INSERT INTO treatments
         (patient_id, treatment_name, prescribed_by, frequency_per_day, schedule_time, start_date, end_date, instructions, is_active)
         VALUES (:pid, :name, :doc, :freq, :stime, :sdate, :edate, :inst, 1)'
    );
    $stmt->execute([
        ':pid'   => $patientId,
        ':name'  => $treatmentName,
        ':doc'   => $prescribedBy !== '' ? $prescribedBy : null,
        ':freq'  => $frequency,
        ':stime' => normalizeTime($scheduleTime),
        ':sdate' => $startDate,
        ':edate' => $endDate !== '' ? $endDate : null,
        ':inst'  => $instructions !== '' ? $instructions : 'Follow your qualified dermatologist\'s usage instructions.',
    ]);
    $treatmentId = (int)$pdo->lastInsertId();

    jsonSuccess('Treatment schedule added.', [
        'treatment' => [
            'id'                => $treatmentId,
            'treatment_name'    => $treatmentName,
            'prescribed_by'     => $prescribedBy,
            'frequency_per_day' => $frequency,
            'schedule_time'     => normalizeTime($scheduleTime),
            'start_date'        => $startDate,
            'end_date'          => $endDate !== '' ? $endDate : null,
            'instructions'      => $instructions,
        ],
    ], 201);
} catch (Throwable $e) {
    handleApiException($e);
}
