<?php
/**
 * ROOTIFY - Doctor Appointment Request & Consultation Management
 * GET / POST / PUT /BACKEND/api/doctor/manage_appointments.php
 */

declare(strict_types=1);

require_once __DIR__ . '/../../config/auth_middleware.php';

setupApiHeaders();
$method = requireMethod(['GET', 'POST', 'PUT']);

try {
    $pdo = Database::getConnection();
    $doc = requireApprovedDoctor($pdo);
    $doctorId = (int)$doc['id'];

    if ($method === 'GET') {
        $status = cleanString($_GET['status'] ?? '');
        $sql = "SELECT a.*, u.full_name AS patient_name, u.email AS patient_email, u.phone AS patient_phone,
                       pp.age AS patient_age, pp.gender AS patient_gender,
                       (SELECT ha.risk_tier FROM hair_assessments ha WHERE ha.patient_id = a.patient_id ORDER BY ha.assessed_at DESC, ha.id DESC LIMIT 1) AS patient_risk_tier,
                       c.clinical_summary, c.observations, c.care_plan, c.follow_up_date
                FROM appointments a
                INNER JOIN users u ON u.id = a.patient_id
                LEFT JOIN patient_profiles pp ON pp.user_id = a.patient_id
                LEFT JOIN consultations c ON c.appointment_id = a.id
                WHERE a.doctor_id = :did";
        $params = [':did' => $doctorId];
        if ($status !== '') {
            $sql .= ' AND a.status = :st';
            $params[':st'] = $status;
        }
        $sql .= ' ORDER BY a.appointment_date DESC, a.start_time DESC';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        jsonSuccess('Doctor appointments loaded.', ['appointments' => $rows]);
    }

    // Forward status updates cleanly using transactional logic
    $input = getJsonInput();
    $appointmentId = (int)($input['appointment_id'] ?? 0);
    $newStatus = ucfirst(strtolower(cleanString($input['status'] ?? '')));

    if ($appointmentId <= 0 || !in_array($newStatus, ['Approved', 'Rejected', 'Completed'], true)) {
        jsonError('Provide valid appointment_id and status (Approved, Rejected, or Completed).', 422);
    }

    $pdo->beginTransaction();

    $stmt = $pdo->prepare('SELECT * FROM appointments WHERE id = :id AND doctor_id = :did FOR UPDATE');
    $stmt->execute([':id' => $appointmentId, ':did' => $doctorId]);
    $appt = $stmt->fetch();
    if (!$appt) {
        $pdo->rollBack();
        jsonError('Appointment not found.', 404);
    }

    $doctorNotes = cleanString($input['doctor_notes'] ?? '');
    $up = $pdo->prepare('UPDATE appointments SET status = :st, doctor_notes = :notes WHERE id = :id');
    $up->execute([
        ':st'    => $newStatus,
        ':notes' => $doctorNotes !== '' ? $doctorNotes : $appt['doctor_notes'],
        ':id'    => $appointmentId,
    ]);

    if ($newStatus === 'Rejected') {
        $rel = $pdo->prepare('UPDATE doctor_availability SET is_booked = 0 WHERE id = :sid');
        $rel->execute([':sid' => (int)$appt['slot_id']]);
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
            ':did'   => $doctorId,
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

    $pdo->commit();

    jsonSuccess('Appointment updated to ' . $newStatus . '.', [
        'appointment_id' => $appointmentId,
        'status'         => $newStatus,
    ]);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    handleApiException($e);
}
