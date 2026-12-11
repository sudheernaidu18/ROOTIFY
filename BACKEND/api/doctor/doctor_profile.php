<?php
/**
 * ROOTIFY - Doctor Profile & Verification Details
 * GET / POST / PUT /BACKEND/api/doctor/doctor_profile.php
 */

declare(strict_types=1);

require_once __DIR__ . '/../../config/auth_middleware.php';

setupApiHeaders();
$method = requireMethod(['GET', 'POST', 'PUT']);

try {
    $pdo = Database::getConnection();
    $user = requireRole($pdo, 'doctor');
    $doctorId = (int)$user['id'];

    if ($method === 'GET') {
        $stmt = $pdo->prepare(
            'SELECT dp.*, dv.license_number, dv.reviewer_notes, dv.reviewed_at
             FROM doctor_profiles dp
             LEFT JOIN doctor_verifications dv ON dv.doctor_profile_id = dp.id
             WHERE dp.user_id = :uid LIMIT 1'
        );
        $stmt->execute([':uid' => $doctorId]);
        $profile = $stmt->fetch();

        jsonSuccess('Doctor profile loaded.', [
            'doctor' => [
                'id'                => $doctorId,
                'full_name'         => $user['full_name'],
                'email'             => $user['email'],
                'phone'             => $user['phone'],
                'profile_image_url' => buildPublicUploadUrl($user['profile_image']),
                'profile'           => $profile,
            ],
        ]);
    }

    $input = getJsonInput();
    $fullName = cleanString($input['full_name'] ?? $user['full_name']);
    $phone = cleanString($input['phone'] ?? $user['phone']);
    $qualification = cleanString($input['qualification'] ?? '');
    $specialization = cleanString($input['specialization'] ?? '');
    $years = isset($input['years_of_experience']) ? (int)$input['years_of_experience'] : null;
    $clinicName = cleanString($input['clinic_name'] ?? '');
    $clinicAddress = cleanString($input['clinic_address'] ?? '');
    $fee = isset($input['consultation_fee']) ? (float)$input['consultation_fee'] : null;
    $bio = cleanString($input['bio'] ?? '');

    if (strlen($fullName) < 2 || strlen($phone) < 7) {
        jsonError('Valid full_name and phone are required.', 422);
    }

    $pdo->beginTransaction();

    $uStmt = $pdo->prepare('UPDATE users SET full_name = :name, phone = :phone WHERE id = :id');
    $uStmt->execute([':name' => $fullName, ':phone' => $phone, ':id' => $doctorId]);

    $currStmt = $pdo->prepare('SELECT * FROM doctor_profiles WHERE user_id = :uid LIMIT 1');
    $currStmt->execute([':uid' => $doctorId]);
    $curr = $currStmt->fetch();

    if ($curr) {
        $dStmt = $pdo->prepare(
            'UPDATE doctor_profiles
             SET qualification = :qual, specialization = :spec, years_of_experience = :yrs,
                 clinic_name = :cname, clinic_address = :caddr, consultation_fee = :fee, bio = :bio
             WHERE user_id = :uid'
        );
        $dStmt->execute([
            ':qual'  => $qualification !== '' ? $qualification : $curr['qualification'],
            ':spec'  => $specialization !== '' ? $specialization : $curr['specialization'],
            ':yrs'   => $years !== null ? max(0, $years) : (int)$curr['years_of_experience'],
            ':cname' => $clinicName !== '' ? $clinicName : $curr['clinic_name'],
            ':caddr' => $clinicAddress !== '' ? $clinicAddress : $curr['clinic_address'],
            ':fee'   => $fee !== null ? max(0.0, $fee) : (float)$curr['consultation_fee'],
            ':bio'   => $bio !== '' ? $bio : $curr['bio'],
            ':uid'   => $doctorId,
        ]);
    }

    $pdo->commit();

    jsonSuccess('Doctor profile updated successfully.');
} catch (Throwable $e) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    handleApiException($e);
}
