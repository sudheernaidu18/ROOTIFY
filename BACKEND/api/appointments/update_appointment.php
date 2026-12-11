<?php
/**
 * ROOTIFY - Update Appointment Status
 * POST / PUT /BACKEND/api/appointments/update_appointment.php
 * Patient: Cancel (Pending or Approved upcoming) -> releases slot
 * Doctor:  Approve, Reject (releases slot), Completed (saves consultation notes)
 */

declare(strict_types=1);

require_once __DIR__ . '/../../config/auth_middleware.php';

setupApiHeaders();
requireMethod(['POST', 'PUT']);

try {
    $pdo = Database::getConnection();
    $user = authenticateUser($pdo);
    $input = getJsonInput();

    $appointmentId = (int)($input['appointment_id'] ?? 0);
    $newStatus = ucfirst(strtolower(cleanString($input['status'] ?? '')));

    if ($appointmentId <= 0) {
        jsonError('Valid appointment_id is required.', 422);
    }

    $validStatuses = ['Pending', 'Approved', 'Rejected', 'Completed', 'Cancelled'];
    if (!in_array($newStatus, $validStatuses, true)) {
        jsonError('Invalid status value.', 422);
    }

    $pdo->beginTransaction();

    $stmt = $pdo->prepare('SELECT * FROM appointments WHERE id = :id FOR UPDATE');
    $stmt->execute([':id' => $appointmentId]);
    $appt = $stmt->fetch();

    if (!$appt) {
        $pdo->rollBack();
        jsonError('Appointment not found.', 404);
    }

    if ($user['role'] === 'patient') {
        if ((int)$appt['patient_id'] !== (int)$user['id']) {
            $pdo->rollBack();
            jsonError('Forbidden.', 403);
        }
        if ($newStatus !== 'Cancelled') {
            $pdo->rollBack();
            jsonError('Patients can only cancel appointments.', 403);
        }
        if (!in_array($appt['status'], ['Pending', 'Approved'], true)) {
            $pdo->rollBack();
            jsonError('Only Pending or Approved appointments can be cancelled.', 409);
        }

        $cancelReason = cleanString($input['cancellation_reason'] ?? 'Cancelled by patient');
        $upStmt = $pdo->prepare('UPDATE appointments SET status = :st, cancellation_reason = :cr WHERE id = :id');
        $upStmt->execute([
            ':st' => 'Cancelled',
            ':cr' => $cancelReason,
            ':id' => $appointmentId,
        ]);

        // Release slot back to marketplace if date is still upcoming or today
        $relStmt = $pdo->prepare('UPDATE doctor_availability SET is_booked = 0 WHERE id = :sid');
        $relStmt->execute([':sid' => (int)$appt['slot_id']]);

        createNotification(
            $pdo,
            (int)$appt['doctor_id'],
            'Appointment Cancelled',
            sprintf('%s cancelled the appointment on %s.', $user['full_name'], $appt['appointment_date']),
            'appointment',
            $appointmentId
        );
    } elseif ($user['role'] === 'doctor') {
        $doc = requireApprovedDoctor($pdo);
        if ((int)$appt['doctor_id'] !== (int)$doc['id']) {
            $pdo->rollBack();
            jsonError('Forbidden: this appointment belongs to another doctor.', 403);
        }
        if (!in_array($newStatus, ['Approved', 'Rejected', 'Completed'], true)) {
            $pdo->rollBack();
            jsonError('Doctors can set status to Approved, Rejected, or Completed.', 422);
        }

        $doctorNotes = cleanString($input['doctor_notes'] ?? '');
        $upStmt = $pdo->prepare('UPDATE appointments SET status = :st, doctor_notes = :notes WHERE id = :id');
        $upStmt->execute([
            ':st'    => $newStatus,
            ':notes' => $doctorNotes !== '' ? $doctorNotes : $appt['doctor_notes'],
            ':id'    => $appointmentId,
        ]);

        if ($newStatus === 'Rejected') {
            $relStmt = $pdo->prepare('UPDATE doctor_availability SET is_booked = 0 WHERE id = :sid');
            $relStmt->execute([':sid' => (int)$appt['slot_id']]);
        }

        if ($newStatus === 'Completed') {
            $summary = cleanString($input['clinical_summary'] ?? $doctorNotes ?: 'Consultation completed.');
            $observations = cleanString($input['observations'] ?? '');
            $carePlan = cleanString($input['care_plan'] ?? '');
            $followUp = cleanString($input['follow_up_date'] ?? '');

            $cStmt = $pdo->prepare(
                'INSERT INTO consultations (appointment_id, patient_id, doctor_id, clinical_summary, observations, care_plan, follow_up_date)
                 VALUES (:aid, :pid, :did, :sum, :obs, :plan, :fdate)
                 ON DUPLICATE KEY UPDATE
                   clinical_summary = VALUES(clinical_summary),
                   observations = VALUES(observations),
                   care_plan = VALUES(care_plan),
                   follow_up_date = VALUES(follow_up_date)'
            );
            $cStmt->execute([
                ':aid'   => $appointmentId,
                ':pid'   => (int)$appt['patient_id'],
                ':did'   => (int)$doc['id'],
                ':sum'   => $summary,
                ':obs'   => $observations !== '' ? $observations : null,
                ':plan'  => $carePlan !== '' ? $carePlan : null,
                ':fdate' => ($followUp !== '' && validateDateString($followUp)) ? $followUp : null,
            ]);
        }

        createNotification(
            $pdo,
            (int)$appt['patient_id'],
            'Appointment ' . $newStatus,
            sprintf('Dr. %s updated your appointment on %s to %s.', $doc['full_name'], $appt['appointment_date'], $newStatus),
            'appointment',
            $appointmentId
        );
    } else {
        $pdo->rollBack();
        jsonError('Forbidden.', 403);
    }

    $pdo->commit();

    jsonSuccess('Appointment status updated to ' . $newStatus . '.', [
        'appointment_id' => $appointmentId,
        'status'         => $newStatus,
    ]);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    handleApiException($e);
}
