<?php
/**
 * ROOTIFY - Visual Hair Progress Timeline (Patient self-view OR Authorized Doctor view)
 * GET /BACKEND/api/doctor/get_patient_timeline.php?patient_id=...
 */

declare(strict_types=1);

require_once __DIR__ . '/../../config/auth_middleware.php';
require_once __DIR__ . '/../../config/treatment_helper.php';

setupApiHeaders();
requireMethod('GET');

try {
    $pdo = Database::getConnection();
    $user = authenticateUser($pdo);

    if ($user['role'] === 'patient') {
        $patientId = (int)$user['id'];
    } elseif ($user['role'] === 'doctor') {
        $doc = requireApprovedDoctor($pdo);
        $patientId = isset($_GET['patient_id']) ? (int)$_GET['patient_id'] : 0;
        if ($patientId <= 0) {
            jsonError('patient_id query parameter is required.', 422);
        }
        if (!canDoctorAccessPatient($pdo, (int)$doc['id'], $patientId)) {
            jsonError('Access denied: you are not authorized to view this patient\'s timeline.', 403);
        }
    } else {
        jsonError('Forbidden.', 403);
    }

    // 1. Assessments
    $aStmt = $pdo->prepare(
        'SELECT id, total_score, max_score, risk_tier, explanation, assessed_at
         FROM hair_assessments WHERE patient_id = :pid ORDER BY assessed_at ASC, id ASC'
    );
    $aStmt->execute([':pid' => $patientId]);
    $assessments = $aStmt->fetchAll();

    // 2. Clinical images grouped by capture_date & angle
    $iStmt = $pdo->prepare(
        'SELECT id, angle, image_path, capture_date, notes
         FROM clinical_images WHERE patient_id = :pid ORDER BY capture_date ASC, id ASC'
    );
    $iStmt->execute([':pid' => $patientId]);
    $images = $iStmt->fetchAll();

    $imagesByDate = [];
    $imagesByAngle = [
        'Frontal'       => [],
        'Left Lateral'  => [],
        'Right Lateral' => [],
        'Vertex'        => [],
    ];
    foreach ($images as &$img) {
        $img['id'] = (int)$img['id'];
        $img['image_url'] = buildPublicUploadUrl($img['image_path']);
        $imagesByDate[$img['capture_date']][] = $img;
        if (isset($imagesByAngle[$img['angle']])) {
            $imagesByAngle[$img['angle']][] = $img;
        }
    }
    unset($img);

    // 3. Consultations
    $cStmt = $pdo->prepare(
        'SELECT c.*, a.appointment_date, u.full_name AS doctor_name
         FROM consultations c
         INNER JOIN appointments a ON a.id = c.appointment_id
         INNER JOIN users u ON u.id = c.doctor_id
         WHERE c.patient_id = :pid
         ORDER BY a.appointment_date ASC'
    );
    $cStmt->execute([':pid' => $patientId]);
    $consultations = $cStmt->fetchAll();

    // 4. Compliance snapshot
    $compliance = computePatientTreatmentMetrics($pdo, $patientId);

    // Build unified chronological timeline
    $events = [];
    foreach ($assessments as $idx => $a) {
        $events[] = [
            'event_type' => 'assessment',
            'date'       => substr($a['assessed_at'], 0, 10),
            'timestamp'  => $a['assessed_at'],
            'title'      => $idx === 0 ? 'Initial Hair Diagnostic Assessment' : 'Follow-Up Diagnostic Assessment',
            'summary'    => sprintf('Score: %d/%d (%s Risk)', $a['total_score'], $a['max_score'], $a['risk_tier']),
            'details'    => $a,
        ];
    }
    foreach ($imagesByDate as $date => $imgs) {
        $angles = array_values(array_unique(array_column($imgs, 'angle')));
        $events[] = [
            'event_type' => 'clinical_photos',
            'date'       => $date,
            'timestamp'  => $date . ' 12:00:00',
            'title'      => 'Clinical Scalp Photography (' . count($imgs) . ' angle' . (count($imgs) > 1 ? 's' : '') . ')',
            'summary'    => 'Captured: ' . implode(', ', $angles),
            'images'     => $imgs,
        ];
    }
    foreach ($consultations as $c) {
        $events[] = [
            'event_type' => 'consultation',
            'date'       => $c['appointment_date'],
            'timestamp'  => $c['appointment_date'] . ' 18:00:00',
            'title'      => 'Consultation with ' . $c['doctor_name'],
            'summary'    => $c['clinical_summary'],
            'details'    => $c,
        ];
    }

    usort($events, static fn(array $x, array $y): int => strcmp($y['timestamp'], $x['timestamp']));

    // Comparison pairs per angle (baseline vs latest)
    $angleComparisons = [];
    foreach ($imagesByAngle as $angle => $list) {
        if (!empty($list)) {
            $angleComparisons[$angle] = [
                'angle'    => $angle,
                'baseline' => $list[0],
                'latest'   => $list[count($list) - 1],
                'all'      => $list,
            ];
        }
    }

    jsonSuccess('Patient clinical timeline loaded.', [
        'patient_id'         => $patientId,
        'initial_assessment' => $assessments[0] ?? null,
        'latest_assessment'  => !empty($assessments) ? $assessments[count($assessments) - 1] : null,
        'assessments'        => $assessments,
        'treatment_compliance' => [
            'compliance_percentage' => $compliance['compliance_percentage'],
            'daily_streak'          => $compliance['daily_streak'],
            'completed_days'        => $compliance['completed_days'],
            'scheduled_days'        => $compliance['scheduled_days'],
        ],
        'angle_comparisons'  => $angleComparisons,
        'timeline_events'    => $events,
    ]);
} catch (Throwable $e) {
    handleApiException($e);
}
