<?php
/**
 * ROOTIFY - Patient Dashboard Aggregator
 * GET /BACKEND/api/patient/patient_dashboard.php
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

    // Profile
    $pStmt = $pdo->prepare('SELECT * FROM patient_profiles WHERE user_id = :pid LIMIT 1');
    $pStmt->execute([':pid' => $patientId]);
    $profile = $pStmt->fetch() ?: null;

    // Latest diagnostic assessment
    $aStmt = $pdo->prepare(
        'SELECT id, total_score, max_score, risk_tier, explanation, recommendations, disclaimer, assessed_at
         FROM hair_assessments
         WHERE patient_id = :pid
         ORDER BY assessed_at DESC, id DESC LIMIT 1'
    );
    $aStmt->execute([':pid' => $patientId]);
    $latestAssessment = $aStmt->fetch() ?: null;

    // Latest clinical image
    $iStmt = $pdo->prepare(
        'SELECT id, angle, image_path, capture_date, notes, created_at
         FROM clinical_images
         WHERE patient_id = :pid
         ORDER BY capture_date DESC, id DESC LIMIT 1'
    );
    $iStmt->execute([':pid' => $patientId]);
    $latestImage = $iStmt->fetch() ?: null;
    if ($latestImage) {
        $latestImage['image_url'] = buildPublicUploadUrl($latestImage['image_path']);
    }

    // Treatment compliance & today's reminders
    $compliance = computePatientTreatmentMetrics($pdo, $patientId);
    $pendingReminders = array_values(array_filter(
        $compliance['treatments'],
        static fn(array $t): bool => $t['today_status'] !== 'completed'
    ));

    // Upcoming appointments
    $apptStmt = $pdo->prepare(
        "SELECT a.id, a.appointment_date, a.start_time, a.end_time, a.status, a.reason,
                u.full_name AS doctor_name, dp.specialization, dp.clinic_name
         FROM appointments a
         INNER JOIN users u ON u.id = a.doctor_id
         INNER JOIN doctor_profiles dp ON dp.user_id = a.doctor_id
         WHERE a.patient_id = :pid
           AND a.appointment_date >= CURDATE()
           AND a.status IN ('Pending', 'Approved')
         ORDER BY a.appointment_date ASC, a.start_time ASC
         LIMIT 5"
    );
    $apptStmt->execute([':pid' => $patientId]);
    $upcomingAppointments = $apptStmt->fetchAll();

    // Recent notifications
    $nStmt = $pdo->prepare(
        'SELECT id, title, message, type, is_read, created_at
         FROM notifications WHERE user_id = :pid
         ORDER BY created_at DESC LIMIT 5'
    );
    $nStmt->execute([':pid' => $patientId]);
    $notifications = $nStmt->fetchAll();

    jsonSuccess('Patient dashboard loaded.', [
        'welcome_message' => 'Welcome back, ' . $user['full_name'],
        'patient' => [
            'id'                => $patientId,
            'full_name'         => $user['full_name'],
            'email'             => $user['email'],
            'phone'             => $user['phone'],
            'profile_image_url' => buildPublicUploadUrl($user['profile_image']),
            'profile'           => $profile,
        ],
        'latest_assessment'     => $latestAssessment,
        'latest_image'          => $latestImage,
        'treatment_compliance'  => [
            'compliance_percentage' => $compliance['compliance_percentage'],
            'completed_days'        => $compliance['completed_days'],
            'scheduled_days'        => $compliance['scheduled_days'],
            'daily_streak'          => $compliance['daily_streak'],
            'active_treatments'     => count($compliance['treatments']),
        ],
        'daily_reminders'       => $pendingReminders,
        'upcoming_appointments' => $upcomingAppointments,
        'notifications'         => $notifications,
    ]);
} catch (Throwable $e) {
    handleApiException($e);
}
