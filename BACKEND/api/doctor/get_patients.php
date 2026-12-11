<?php
/**
 * ROOTIFY - Authorized Patient List for Approved Doctor
 * GET /BACKEND/api/doctor/get_patients.php?search=...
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
    $search = cleanString($_GET['search'] ?? '');

    $sql = "SELECT DISTINCT u.id, u.full_name, u.email, u.phone, u.profile_image,
                   pp.age, pp.gender, pp.hair_goals,
                   (SELECT ha.risk_tier FROM hair_assessments ha WHERE ha.patient_id = u.id ORDER BY ha.assessed_at DESC, ha.id DESC LIMIT 1) AS latest_risk_tier,
                   (SELECT ha.total_score FROM hair_assessments ha WHERE ha.patient_id = u.id ORDER BY ha.assessed_at DESC, ha.id DESC LIMIT 1) AS latest_score,
                   (SELECT MAX(a2.appointment_date) FROM appointments a2 WHERE a2.patient_id = u.id AND a2.doctor_id = :did1) AS last_appointment_date,
                   (SELECT COUNT(*) FROM clinical_images ci WHERE ci.patient_id = u.id) AS total_images
            FROM users u
            INNER JOIN appointments a ON a.patient_id = u.id
            LEFT JOIN patient_profiles pp ON pp.user_id = u.id
            WHERE a.doctor_id = :did2
              AND a.status IN ('Pending', 'Approved', 'Completed')
              AND u.role = 'patient'";

    $params = [
        ':did1' => $doctorId,
        ':did2' => $doctorId,
    ];

    if ($search !== '') {
        if (ctype_digit($search)) {
            $sql .= ' AND u.id = :pid_exact';
            $params[':pid_exact'] = (int)$search;
        } else {
            $sql .= ' AND (u.full_name LIKE :s1 OR u.email LIKE :s2)';
            $like = '%' . $search . '%';
            $params[':s1'] = $like;
            $params[':s2'] = $like;
        }
    }

    $sql .= ' ORDER BY last_appointment_date DESC, u.full_name ASC';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $patients = $stmt->fetchAll();

    foreach ($patients as &$p) {
        $pid = (int)$p['id'];
        $p['id'] = $pid;
        $p['age'] = $p['age'] !== null ? (int)$p['age'] : null;
        $p['latest_score'] = $p['latest_score'] !== null ? (int)$p['latest_score'] : null;
        $p['total_images'] = (int)$p['total_images'];
        $p['profile_image_url'] = buildPublicUploadUrl($p['profile_image']);
        $compliance = computePatientTreatmentMetrics($pdo, $pid);
        $p['compliance_percentage'] = $compliance['compliance_percentage'];
    }
    unset($p);

    jsonSuccess('Authorized patients loaded.', [
        'total_count' => count($patients),
        'patients'    => $patients,
    ]);
} catch (Throwable $e) {
    handleApiException($e);
}
