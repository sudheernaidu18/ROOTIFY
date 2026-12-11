<?php
/**
 * ROOTIFY - Doctor Availability Slot Management
 * GET / POST / PUT / DELETE /BACKEND/api/doctor/manage_slots.php
 */

declare(strict_types=1);

require_once __DIR__ . '/../../config/auth_middleware.php';

setupApiHeaders();
$method = requireMethod(['GET', 'POST', 'PUT', 'DELETE']);

try {
    $pdo = Database::getConnection();
    $doc = requireApprovedDoctor($pdo);
    $doctorId = (int)$doc['id'];

    if ($method === 'GET') {
        $stmt = $pdo->prepare(
            'SELECT da.*, a.id AS appointment_id, a.status AS appointment_status, u.full_name AS patient_name
             FROM doctor_availability da
             LEFT JOIN appointments a ON a.slot_id = da.id AND a.status IN ("Pending", "Approved", "Completed")
             LEFT JOIN users u ON u.id = a.patient_id
             WHERE da.doctor_id = :did
             ORDER BY da.slot_date DESC, da.start_time ASC'
        );
        $stmt->execute([':did' => $doctorId]);
        $slots = $stmt->fetchAll();

        foreach ($slots as &$s) {
            $s['id'] = (int)$s['id'];
            $s['is_booked'] = (int)$s['is_booked'];
        }
        unset($s);

        jsonSuccess('Doctor slots loaded.', ['slots' => $slots]);
    }

    $input = getJsonInput();

    if ($method === 'POST') {
        $slotDate = cleanString($input['slot_date'] ?? '');
        $startTime = cleanString($input['start_time'] ?? '');
        $endTime = cleanString($input['end_time'] ?? '');
        $slotNotes = cleanString($input['slot_notes'] ?? '');

        if (!validateDateString($slotDate) || $slotDate < date('Y-m-d')) {
            jsonError('slot_date must be today or a future date (YYYY-MM-DD).', 422);
        }
        if (!validateTimeString($startTime) || !validateTimeString($endTime)) {
            jsonError('Valid start_time and end_time are required.', 422);
        }
        $sNorm = normalizeTime($startTime);
        $eNorm = normalizeTime($endTime);
        if ($eNorm <= $sNorm) {
            jsonError('end_time must be after start_time.', 422);
        }

        $overlap = $pdo->prepare(
            'SELECT id FROM doctor_availability
             WHERE doctor_id = :did AND slot_date = :sdate AND start_time < :etime AND end_time > :stime LIMIT 1'
        );
        $overlap->execute([':did' => $doctorId, ':sdate' => $slotDate, ':stime' => $sNorm, ':etime' => $eNorm]);
        if ($overlap->fetch()) {
            jsonError('Time slot overlaps with an existing slot.', 409);
        }

        $ins = $pdo->prepare(
            'INSERT INTO doctor_availability (doctor_id, slot_date, start_time, end_time, is_booked, slot_notes)
             VALUES (:did, :sdate, :stime, :etime, 0, :notes)'
        );
        $ins->execute([
            ':did'   => $doctorId,
            ':sdate' => $slotDate,
            ':stime' => $sNorm,
            ':etime' => $eNorm,
            ':notes' => $slotNotes !== '' ? $slotNotes : null,
        ]);

        jsonSuccess('Slot created.', ['slot_id' => (int)$pdo->lastInsertId()], 201);
    }

    if ($method === 'PUT') {
        $slotId = (int)($input['slot_id'] ?? 0);
        if ($slotId <= 0) {
            jsonError('Valid slot_id is required.', 422);
        }

        $currStmt = $pdo->prepare('SELECT * FROM doctor_availability WHERE id = :id AND doctor_id = :did LIMIT 1');
        $currStmt->execute([':id' => $slotId, ':did' => $doctorId]);
        $slot = $currStmt->fetch();
        if (!$slot) {
            jsonError('Slot not found.', 404);
        }
        if ((int)$slot['is_booked'] === 1) {
            jsonError('Booked slots cannot be edited.', 409);
        }

        $slotDate = cleanString($input['slot_date'] ?? $slot['slot_date']);
        $startTime = normalizeTime(cleanString($input['start_time'] ?? $slot['start_time']));
        $endTime = normalizeTime(cleanString($input['end_time'] ?? $slot['end_time']));
        $slotNotes = cleanString($input['slot_notes'] ?? (string)$slot['slot_notes']);

        if (!validateDateString($slotDate) || $endTime <= $startTime) {
            jsonError('Invalid slot date or time range.', 422);
        }

        $up = $pdo->prepare(
            'UPDATE doctor_availability
             SET slot_date = :sdate, start_time = :stime, end_time = :etime, slot_notes = :notes
             WHERE id = :id AND doctor_id = :did AND is_booked = 0'
        );
        $up->execute([
            ':sdate' => $slotDate,
            ':stime' => $startTime,
            ':etime' => $endTime,
            ':notes' => $slotNotes !== '' ? $slotNotes : null,
            ':id'    => $slotId,
            ':did'   => $doctorId,
        ]);

        jsonSuccess('Slot updated successfully.');
    }

    // DELETE unbooked slot
    $slotId = (int)($input['slot_id'] ?? $_GET['slot_id'] ?? 0);
    if ($slotId <= 0) {
        jsonError('Valid slot_id is required.', 422);
    }

    $del = $pdo->prepare('DELETE FROM doctor_availability WHERE id = :id AND doctor_id = :did AND is_booked = 0');
    $del->execute([':id' => $slotId, ':did' => $doctorId]);
    if ($del->rowCount() === 0) {
        jsonError('Slot not found or already booked (booked slots cannot be deleted).', 409);
    }

    jsonSuccess('Unbooked slot deleted.');
} catch (Throwable $e) {
    handleApiException($e);
}
