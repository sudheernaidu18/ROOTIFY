<?php
/**
 * ROOTIFY - Get Clinical Images (Date-wise, Angle-filtered, Timeline Comparison)
 * GET /BACKEND/api/gallery/get_images.php
 */

declare(strict_types=1);

require_once __DIR__ . '/../../config/auth_middleware.php';

setupApiHeaders();
requireMethod('GET');

try {
    $pdo = Database::getConnection();
    $user = authenticateUser($pdo);

    if ($user['role'] === 'patient') {
        $targetPatientId = (int)$user['id'];
    } elseif ($user['role'] === 'doctor') {
        $doc = requireApprovedDoctor($pdo);
        $targetPatientId = isset($_GET['patient_id']) ? (int)$_GET['patient_id'] : 0;
        if ($targetPatientId <= 0) {
            jsonError('patient_id query parameter is required for doctors.', 422);
        }
        if (!canDoctorAccessPatient($pdo, (int)$doc['id'], $targetPatientId)) {
            jsonError('Access denied: you are not authorized to view this patient\'s clinical images.', 403);
        }
    } else {
        jsonError('Forbidden.', 403);
    }

    $angle = cleanString($_GET['angle'] ?? '');
    $dateFilter = cleanString($_GET['date'] ?? '');

    $sql = 'SELECT id, patient_id, angle, image_path, file_name, file_size, mime_type, capture_date, notes, created_at
            FROM clinical_images WHERE patient_id = :pid';
    $params = [':pid' => $targetPatientId];

    if ($angle !== '') {
        $sql .= ' AND angle = :angle';
        $params[':angle'] = $angle;
    }
    if ($dateFilter !== '' && validateDateString($dateFilter)) {
        $sql .= ' AND capture_date = :cdate';
        $params[':cdate'] = $dateFilter;
    }

    $sql .= ' ORDER BY capture_date DESC, id DESC';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    $groupedByDate = [];
    $byAngle = [
        'Frontal'       => [],
        'Left Lateral'  => [],
        'Right Lateral' => [],
        'Vertex'        => [],
    ];

    foreach ($rows as &$r) {
        $r['id'] = (int)$r['id'];
        $r['patient_id'] = (int)$r['patient_id'];
        $r['file_size'] = (int)$r['file_size'];
        $r['image_url'] = buildPublicUploadUrl($r['image_path']);
        $groupedByDate[$r['capture_date']][] = $r;
        if (isset($byAngle[$r['angle']])) {
            $byAngle[$r['angle']][] = $r;
        }
    }
    unset($r);

    $dateGroups = [];
    foreach ($groupedByDate as $date => $imgs) {
        $dateGroups[] = [
            'capture_date' => $date,
            'count'        => count($imgs),
            'images'       => $imgs,
        ];
    }

    // Build comparison pairs (earliest vs latest per angle)
    $comparisons = [];
    foreach ($byAngle as $ang => $list) {
        if (count($list) >= 1) {
            $latest = $list[0];
            $earliest = $list[count($list) - 1];
            $comparisons[$ang] = [
                'angle'    => $ang,
                'count'    => count($list),
                'earliest' => $earliest,
                'latest'   => $latest,
            ];
        }
    }

    jsonSuccess('Clinical images loaded.', [
        'total_count' => count($rows),
        'images'      => $rows,
        'by_date'     => $dateGroups,
        'comparisons' => $comparisons,
    ]);
} catch (Throwable $e) {
    handleApiException($e);
}
