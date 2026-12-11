<?php
/**
 * ROOTIFY - Appointment History (Patient & Approved Doctor)
 * GET /BACKEND/api/appointments/appointment_history.php
 */

declare(strict_types=1);

require_once __DIR__ . '/../../config/auth_middleware.php';

setupApiHeaders();
requireMethod('GET');

try {
    $pdo = Database::getConnection();
    $user = authenticateUser($pdo);
    $statusFilter = cleanString($_GET['status'] ?? '');

    if ($user['role'] === 'patient') {
        $sql = "SELECT a.*, u.full_name AS doctor_name, u.phone AS doctor_phone,
                       dp.qualification, dp.specialization, dp.clinic_name, dp.consultation_fee,
                       c.clinical_summary, c.care_plan, c.follow_up_date
                FROM appointments a
                INNER JOIN users u ON u.id = a.doctor_id
                INNER JOIN doctor_profiles dp ON dp.user_id = a.doctor_id
                LEFT JOIN consultations c ON c.appointment_id = a.id
                WHERE a.patient_id = :uid";
    } elseif ($user['role'] === 'doctor') {
        $doc = requireApprovedDoctor($pdo);
        $user['id'] = $doc['id'];
        $sql = "SELECT a.*, u.full_name AS patient_name, u.email AS patient_email, u.phone AS patient_phone,
                       pp.age AS patient_age, pp.gender AS patient_gender,
                       c.clinical_summary, c.care_plan, c.follow_up_date
                FROM appointments a
                INNER JOIN users u ON u.id = a.patient_id
                LEFT JOIN patient_profiles pp ON pp.user_id = a.patient_id
                LEFT JOIN consultations c ON c.appointment_id = a.id
                WHERE a.doctor_id = :uid";
    } else {
        jsonError('Forbidden.', 403);
    }

    $params = [':uid' => (int)$user['id']];
    if ($statusFilter !== '') {
        $sql .= ' AND a.status = :st';
        $params[':st'] = $statusFilter;
    }

    $sql .= ' ORDER BY a.appointment_date DESC, a.start_time DESC';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $appointments = $stmt->fetchAll();

    foreach ($appointments as &$a) {
        $a['id'] = (int)$a['id'];
        $a['patient_id'] = (int)$a['patient_id'];
        $a['doctor_id'] = (int)$a['doctor_id'];
        $a['slot_id'] = (int)$a['slot_id'];
    }
    unset($a);

    jsonSuccess('Appointment history loaded.', [
        'total_count'  => count($appointments),
        'appointments' => $appointments,
    ]);
} catch (Throwable $e) {
    handleApiException($e);
}
