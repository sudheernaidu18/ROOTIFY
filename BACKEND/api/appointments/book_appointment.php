<?php
/**
 * ROOTIFY - Book Appointment (Transactional Double-Booking Prevention)
 * POST /BACKEND/api/appointments/book_appointment.php
 */

declare(strict_types=1);

require_once __DIR__ . '/../../config/auth_middleware.php';

setupApiHeaders();
requireMethod('POST');

try {
    $pdo = Database::getConnection();
    $user = requireRole($pdo, 'patient');
    $patientId = (int)$user['id'];

    $input = getJsonInput();
    $slotId = (int)($input['slot_id'] ?? 0);
    $reason = cleanString($input['reason'] ?? '');

    if ($slotId <= 0) {
        jsonError('Valid slot_id is required.', 422);
    }

    $pdo->beginTransaction();

    // Lock the slot row inside transaction to guarantee no double-booking
    $slotStmt = $pdo->prepare(
        "SELECT da.*, dp.verification_status, u.full_name AS doctor_name
         FROM doctor_availability da
         INNER JOIN doctor_profiles dp ON dp.user_id = da.doctor_id
         INNER JOIN users u ON u.id = da.doctor_id
         WHERE da.id = :slot_id
         FOR UPDATE"
    );
    $slotStmt->execute([':slot_id' => $slotId]);
    $slot = $slotStmt->fetch();

    if (!$slot) {
        $pdo->rollBack();
        jsonError('Selected appointment slot does not exist.', 404);
    }
    if ($slot['verification_status'] !== 'approved') {
        $pdo->rollBack();
        jsonError('Selected doctor is not verified for consultations.', 403);
    }
    if ((int)$slot['is_booked'] === 1) {
        $pdo->rollBack();
        jsonError('This appointment slot has already been booked. Please refresh and choose another slot.', 409);
    }
    if ($slot['slot_date'] < date('Y-m-d')) {
        $pdo->rollBack();
        jsonError('Cannot book a slot in the past.', 422);
    }

    $markStmt = $pdo->prepare('UPDATE doctor_availability SET is_booked = 1 WHERE id = :id AND is_booked = 0');
    $markStmt->execute([':id' => $slotId]);
    if ($markStmt->rowCount() !== 1) {
        $pdo->rollBack();
        jsonError('Slot could not be reserved because it was just booked.', 409);
    }

    $apptStmt = $pdo->prepare(
        'INSERT INTO appointments (patient_id, doctor_id, slot_id, appointment_date, start_time, end_time, status, reason)
         VALUES (:pid, :did, :sid, :adate, :stime, :etime, :status, :reason)'
    );
    $apptStmt->execute([
        ':pid'    => $patientId,
        ':did'    => (int)$slot['doctor_id'],
        ':sid'    => $slotId,
        ':adate'  => $slot['slot_date'],
        ':stime'  => $slot['start_time'],
        ':etime'  => $slot['end_time'],
        ':status' => 'Pending',
        ':reason' => $reason !== '' ? $reason : 'Hair & scalp consultation',
    ]);
    $appointmentId = (int)$pdo->lastInsertId();

    createNotification(
        $pdo,
        (int)$slot['doctor_id'],
        'New Appointment Request',
        sprintf('%s requested an appointment on %s at %s.', $user['full_name'], $slot['slot_date'], substr($slot['start_time'], 0, 5)),
        'appointment',
        $appointmentId
    );
    createNotification(
        $pdo,
        $patientId,
        'Appointment Requested',
        sprintf('Your appointment request with %s on %s is Pending approval.', $slot['doctor_name'], $slot['slot_date']),
        'appointment',
        $appointmentId
    );

    $pdo->commit();

    jsonSuccess('Appointment booked successfully and is awaiting doctor approval.', [
        'appointment' => [
            'id'               => $appointmentId,
            'slot_id'          => $slotId,
            'doctor_id'        => (int)$slot['doctor_id'],
            'doctor_name'      => $slot['doctor_name'],
            'appointment_date' => $slot['slot_date'],
            'start_time'       => $slot['start_time'],
            'end_time'         => $slot['end_time'],
            'status'           => 'Pending',
            'reason'           => $reason !== '' ? $reason : 'Hair & scalp consultation',
        ],
    ], 201);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    handleApiException($e);
}
