<?php
/**
 * ROOTIFY - Verified Doctor Directory (Public & Patient)
 * GET /BACKEND/api/appointments/get_doctors.php
 */

declare(strict_types=1);

require_once __DIR__ . '/../../config/helpers.php';

setupApiHeaders();
requireMethod('GET');

try {
    $pdo = Database::getConnection();
    $search = cleanString($_GET['search'] ?? '');
    $specialization = cleanString($_GET['specialization'] ?? '');

    $sql = "SELECT u.id, u.full_name, u.email, u.phone, u.profile_image,
                   dp.qualification, dp.specialization, dp.years_of_experience,
                   dp.clinic_name, dp.clinic_address, dp.consultation_fee, dp.bio,
                   dp.verification_status,
                   (SELECT COUNT(*) FROM doctor_availability da
                    WHERE da.doctor_id = u.id AND da.is_booked = 0 AND da.slot_date >= CURDATE()) AS available_slots_count
            FROM users u
            INNER JOIN doctor_profiles dp ON dp.user_id = u.id
            WHERE u.role = 'doctor'
              AND u.is_active = 1
              AND dp.verification_status = 'approved'";

    $params = [];
    if ($search !== '') {
        $sql .= ' AND (u.full_name LIKE :s1 OR dp.specialization LIKE :s2 OR dp.clinic_name LIKE :s3)';
        $like = '%' . $search . '%';
        $params[':s1'] = $like;
        $params[':s2'] = $like;
        $params[':s3'] = $like;
    }
    if ($specialization !== '') {
        $sql .= ' AND dp.specialization LIKE :spec';
        $params[':spec'] = '%' . $specialization . '%';
    }

    $sql .= ' ORDER BY dp.years_of_experience DESC, u.full_name ASC';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $doctors = $stmt->fetchAll();

    foreach ($doctors as &$doc) {
        $doc['id'] = (int)$doc['id'];
        $doc['years_of_experience'] = (int)$doc['years_of_experience'];
        $doc['consultation_fee'] = (float)$doc['consultation_fee'];
        $doc['available_slots_count'] = (int)$doc['available_slots_count'];
        $doc['profile_image_url'] = buildPublicUploadUrl($doc['profile_image']);
    }
    unset($doc);

    jsonSuccess('Verified doctors loaded.', [
        'total_count' => count($doctors),
        'doctors'     => $doctors,
    ]);
} catch (Throwable $e) {
    handleApiException($e);
}
