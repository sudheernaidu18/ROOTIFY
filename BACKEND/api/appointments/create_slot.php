<?php
/**
 * ROOTIFY - Create Appointment Slot (Approved Doctor)
 * POST /BACKEND/api/appointments/create_slot.php
 */

declare(strict_types=1);

require_once __DIR__ . '/../../config/auth_middleware.php';

setupApiHeaders();
requireMethod('POST');

try {
    $pdo = Database::getConnection();
    $doctor = requireApprovedDoctor($pdo);
    $doctorId = (int)$doctor['id'];

    $input = getJsonInput();
    $slotDate = cleanString($input['slot_date'] ?? '');
    $startTime = cleanString($input['start_time'] ?? '');
    $endTime = cleanString($input['end_time'] ?? '');
    $slotNotes = cleanString($input['slot_notes'] ?? '');

    if (!validateDateString($slotDate) || $slotDate < date('Y-m-d')) {
        jsonError('slot_date must be today or a future date (YYYY-MM-DD).', 422);
    }
    if (!validateTimeString($startTime) || !validateTimeString($endTime)) {
        jsonError('Valid start_time and end_time (HH:MM) are required.', 422);
    }

    $startNorm = normalizeTime($startTime);
    $endNorm = normalizeTime($endTime);
    if ($endNorm <= $startNorm) {
        jsonError('end_time must be after start_time.', 422);
    }

    // Check overlapping slots for this doctor on the same date
    $overlapStmt = $pdo->prepare(
        'SELECT id FROM doctor_availability
         WHERE doctor_id = :doc_id AND slot_date = :sdate
           AND start_time < :end_time AND end_time > :start_time
         LIMIT 1'
    );
    $overlapStmt->execute([
        ':doc_id'     => $doctorId,
        ':sdate'      => $slotDate,
        ':start_time' => $startNorm,
        ':end_time'   => $endNorm,
    ]);
    if ($overlapStmt->fetch()) {
        jsonError('This time slot overlaps with an existing slot on ' . $slotDate . '.', 409);
    }

    $stmt = $pdo->prepare(
        'INSERT INTO doctor_availability (doctor_id, slot_date, start_time, end_time, is_booked, slot_notes)
         VALUES (:doc_id, :sdate, :start_time, :end_time, 0, :notes)'
    );
    $stmt->execute([
        ':doc_id'     => $doctorId,
        ':sdate'      => $slotDate,
        ':start_time' => $startNorm,
        ':end_time'   => $endNorm,
        ':notes'      => $slotNotes !== '' ? $slotNotes : null,
    ]);

    jsonSuccess('Appointment slot published successfully.', [
        'slot' => [
            'id'         => (int)$pdo->lastInsertId(),
            'doctor_id'  => $doctorId,
            'slot_date'  => $slotDate,
            'start_time' => $startNorm,
            'end_time'   => $endNorm,
            'is_booked'  => 0,
            'slot_notes' => $slotNotes,
        ],
    ], 201);
} catch (Throwable $e) {
    handleApiException($e);
}
