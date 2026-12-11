<?php
/**
 * ROOTIFY - Individual Patient Clinical Details (Approved & Authorized Doctor)
 * GET /BACKEND/api/doctor/get_patient_details.php?patient_id=...
 */

declare(strict_types=1);

require_once __DIR__ . '/../../config/auth_middleware.php';
require_once __DIR__ . '/../../config/treatment_helper.php';

setupApiHeaders();
requireMethod('GET');

try {
    $pdo = Database::getConnection();
    $doc = requireApprovedDoctor($pdo);
    $doctorId = (int)$doc['id'];
    $patientId = isset($_GET['patient_id']) ? (int)$_GET['patient_id'] : 0;

    if ($patientId <= 0) {
        jsonError('Valid patient_id query parameter is required.', 422);
    }

    if (!canDoctorAccessPatient($pdo, $doctorId, $patientId)) {
        jsonError('Access denied: this patient has not booked an active consultation with you.', 403);
    }

    // Basic patient profile (never expose password_hash or token_version)
    $uStmt = $pdo->prepare(
        "SELECT u.id, u.full_name, u.email, u.phone, u.profile_image, u.created_at,
                pp.age, pp.gender, pp.blood_group, pp.medical_history, pp.allergies, pp.hair_goals
         FROM users u
         LEFT JOIN patient_profiles pp ON pp.user_id = u.id
         WHERE u.id = :pid AND u.role = 'patient' LIMIT 1"
    );
    $uStmt->execute([':pid' => $patientId]);
    $patient = $uStmt->fetch();
    if (!$patient) {
        jsonError('Patient not found.', 404);
    }
    $patient['id'] = (int)$patient['id'];
    $patient['profile_image_url'] = buildPublicUploadUrl($patient['profile_image']);

    // Assessments + 13 answers
    $aStmt = $pdo->prepare(
        'SELECT * FROM hair_assessments WHERE patient_id = :pid ORDER BY assessed_at DESC, id DESC'
    );
    $aStmt->execute([':pid' => $patientId]);
    $assessments = $aStmt->fetchAll();

    $ansStmt = $pdo->prepare(
        'SELECT question_number, question_text, selected_option, option_label, score_points
         FROM assessment_answers WHERE assessment_id = :aid ORDER BY question_number ASC'
    );
    foreach ($assessments as &$a) {
        $a['id'] = (int)$a['id'];
        $a['total_score'] = (int)$a['total_score'];
        $a['max_score'] = (int)$a['max_score'];
        $ansStmt->execute([':aid' => $a['id']]);
        $a['answers'] = $ansStmt->fetchAll();
    }
    unset($a);

    // Clinical images
    $iStmt = $pdo->prepare(
        'SELECT id, angle, image_path, capture_date, notes, created_at
         FROM clinical_images WHERE patient_id = :pid ORDER BY capture_date DESC, id DESC'
    );
    $iStmt->execute([':pid' => $patientId]);
    $images = $iStmt->fetchAll();
    foreach ($images as &$img) {
        $img['id'] = (int)$img['id'];
        $img['image_url'] = buildPublicUploadUrl($img['image_path']);
    }
    unset($img);

    // Treatment compliance
    $compliance = computePatientTreatmentMetrics($pdo, $patientId);

    // Appointment & consultation history with this doctor
    $apStmt = $pdo->prepare(
        'SELECT a.*, c.clinical_summary, c.observations, c.care_plan, c.follow_up_date
         FROM appointments a
         LEFT JOIN consultations c ON c.appointment_id = a.id
         WHERE a.patient_id = :pid AND a.doctor_id = :did
         ORDER BY a.appointment_date DESC, a.start_time DESC'
    );
    $apStmt->execute([':pid' => $patientId, ':did' => $doctorId]);
    $appointments = $apStmt->fetchAll();

    jsonSuccess('Patient clinical record loaded.', [
        'patient'              => $patient,
        'latest_assessment'    => $assessments[0] ?? null,
        'assessments'          => $assessments,
        'clinical_images'      => $images,
        'treatment_compliance' => $compliance,
        'appointments'         => $appointments,
    ]);
} catch (Throwable $e) {
    handleApiException($e);
}
