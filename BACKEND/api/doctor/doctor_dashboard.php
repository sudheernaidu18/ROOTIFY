<?php
/**
 * ROOTIFY - Doctor Command Center Dashboard
 * GET /BACKEND/api/doctor/doctor_dashboard.php
 */

declare(strict_types=1);

require_once __DIR__ . '/../../config/auth_middleware.php';

setupApiHeaders();
requireMethod('GET');

try {
    $pdo = Database::getConnection();
    $user = requireRole($pdo, 'doctor');
    $doctorId = (int)$user['id'];

    $dpStmt = $pdo->prepare('SELECT * FROM doctor_profiles WHERE user_id = :uid LIMIT 1');
    $dpStmt->execute([':uid' => $doctorId]);
    $doctorProfile = $dpStmt->fetch();

    if (!$doctorProfile) {
        jsonError('Doctor profile not found.', 404);
    }

    if ($doctorProfile['verification_status'] !== 'approved') {
        jsonSuccess('Doctor verification pending.', [
            'restricted'          => true,
            'verification_status' => $doctorProfile['verification_status'],
            'doctor'              => [
                'id'            => $doctorId,
                'full_name'     => $user['full_name'],
                'qualification' => $doctorProfile['qualification'],
                'specialization'=> $doctorProfile['specialization'],
                'clinic_name'   => $doctorProfile['clinic_name'],
            ],
            'metrics' => [
                'total_patients'         => 0,
                'authorized_patients'    => 0,
                'pending_requests'       => 0,
                'todays_appointments'    => 0,
                'upcoming_appointments'  => 0,
                'completed_consultations'=> 0,
            ],
        ]);
    }

    // Total registered patients on platform (aggregate count only, no private details)
    $totalRegistered = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'patient' AND is_active = 1")->fetchColumn();

    // Authorized patients assigned to this doctor via appointments
    $authStmt = $pdo->prepare(
        "SELECT COUNT(DISTINCT patient_id) FROM appointments
         WHERE doctor_id = :did AND status IN ('Pending', 'Approved', 'Completed')"
    );
    $authStmt->execute([':did' => $doctorId]);
    $authorizedPatients = (int)$authStmt->fetchColumn();

    // Pending consultation requests
    $pendStmt = $pdo->prepare(
        "SELECT COUNT(*) FROM appointments WHERE doctor_id = :did AND status = 'Pending'"
    );
    $pendStmt->execute([':did' => $doctorId]);
    $pendingRequests = (int)$pendStmt->fetchColumn();

    // Today's appointments
    $todayStmt = $pdo->prepare(
        "SELECT COUNT(*) FROM appointments
         WHERE doctor_id = :did AND appointment_date = CURDATE() AND status IN ('Pending', 'Approved')"
    );
    $todayStmt->execute([':did' => $doctorId]);
    $todaysAppointments = (int)$todayStmt->fetchColumn();

    // Upcoming appointments
    $upStmt = $pdo->prepare(
        "SELECT COUNT(*) FROM appointments
         WHERE doctor_id = :did AND appointment_date >= CURDATE() AND status = 'Approved'"
    );
    $upStmt->execute([':did' => $doctorId]);
    $upcomingAppointments = (int)$upStmt->fetchColumn();

    // Completed consultations
    $compStmt = $pdo->prepare(
        "SELECT COUNT(*) FROM appointments WHERE doctor_id = :did AND status = 'Completed'"
    );
    $compStmt->execute([':did' => $doctorId]);
    $completedConsultations = (int)$compStmt->fetchColumn();

    // Pending requests list
    $reqListStmt = $pdo->prepare(
        "SELECT a.id, a.patient_id, a.appointment_date, a.start_time, a.end_time, a.reason, a.status,
                u.full_name AS patient_name, pp.age AS patient_age, pp.gender AS patient_gender
         FROM appointments a
         INNER JOIN users u ON u.id = a.patient_id
         LEFT JOIN patient_profiles pp ON pp.user_id = a.patient_id
         WHERE a.doctor_id = :did AND a.status = 'Pending'
         ORDER BY a.appointment_date ASC, a.start_time ASC LIMIT 8"
    );
    $reqListStmt->execute([':did' => $doctorId]);
    $pendingList = $reqListStmt->fetchAll();

    // Upcoming schedule
    $schedStmt = $pdo->prepare(
        "SELECT a.id, a.patient_id, a.appointment_date, a.start_time, a.end_time, a.reason, a.status,
                u.full_name AS patient_name, u.phone AS patient_phone
         FROM appointments a
         INNER JOIN users u ON u.id = a.patient_id
         WHERE a.doctor_id = :did AND a.appointment_date >= CURDATE() AND a.status IN ('Approved', 'Pending')
         ORDER BY a.appointment_date ASC, a.start_time ASC LIMIT 8"
    );
    $schedStmt->execute([':did' => $doctorId]);
    $upcomingList = $schedStmt->fetchAll();

    // Risk-tier breakdown for authorized patients (for dashboard chart)
    $riskStmt = $pdo->prepare(
        "SELECT ha.risk_tier, COUNT(*) AS cnt
         FROM hair_assessments ha
         INNER JOIN (
             SELECT patient_id, MAX(id) AS latest_id
             FROM hair_assessments
             GROUP BY patient_id
         ) latest ON latest.latest_id = ha.id
         WHERE ha.patient_id IN (
             SELECT DISTINCT patient_id FROM appointments
             WHERE doctor_id = :did AND status IN ('Pending', 'Approved', 'Completed')
         )
         GROUP BY ha.risk_tier"
    );
    $riskStmt->execute([':did' => $doctorId]);
    $riskChart = ['Low' => 0, 'Moderate' => 0, 'High' => 0];
    foreach ($riskStmt->fetchAll() as $row) {
        $riskChart[$row['risk_tier']] = (int)$row['cnt'];
    }

    // Appointment status chart
    $statusStmt = $pdo->prepare(
        'SELECT status, COUNT(*) AS cnt FROM appointments WHERE doctor_id = :did GROUP BY status'
    );
    $statusStmt->execute([':did' => $doctorId]);
    $statusChart = [];
    foreach ($statusStmt->fetchAll() as $row) {
        $statusChart[$row['status']] = (int)$row['cnt'];
    }

    jsonSuccess('Doctor command center loaded.', [
        'restricted'          => false,
        'verification_status' => 'approved',
        'doctor' => [
            'id'                  => $doctorId,
            'full_name'           => $user['full_name'],
            'email'               => $user['email'],
            'qualification'       => $doctorProfile['qualification'],
            'specialization'      => $doctorProfile['specialization'],
            'years_of_experience' => (int)$doctorProfile['years_of_experience'],
            'clinic_name'         => $doctorProfile['clinic_name'],
            'profile_image_url'   => buildPublicUploadUrl($user['profile_image']),
        ],
        'metrics' => [
            'total_patients'          => $totalRegistered,
            'authorized_patients'     => $authorizedPatients,
            'pending_requests'        => $pendingRequests,
            'todays_appointments'     => $todaysAppointments,
            'upcoming_appointments'   => $upcomingAppointments,
            'completed_consultations' => $completedConsultations,
        ],
        'pending_requests_list' => $pendingList,
        'upcoming_schedule'     => $upcomingList,
        'charts' => [
            'patient_risk_distribution' => $riskChart,
            'appointment_statuses'      => $statusChart,
        ],
    ]);
} catch (Throwable $e) {
    handleApiException($e);
}
