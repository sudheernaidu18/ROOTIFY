<?php
/**
 * ROOTIFY - Update Patient Profile
 * POST / PUT /BACKEND/api/patient/update_profile.php
 */

declare(strict_types=1);

require_once __DIR__ . '/../../config/auth_middleware.php';

setupApiHeaders();
requireMethod(['POST', 'PUT']);

try {
    $pdo = Database::getConnection();
    $user = requireRole($pdo, 'patient');
    $patientId = (int)$user['id'];
    $input = getJsonInput();

    $fullName = cleanString($input['full_name'] ?? $user['full_name']);
    $phone = cleanString($input['phone'] ?? $user['phone']);
    $age = isset($input['age']) ? (int)$input['age'] : null;
    $gender = isset($input['gender']) ? cleanString($input['gender']) : null;
    $bloodGroup = cleanString($input['blood_group'] ?? '');
    $medicalHistory = cleanString($input['medical_history'] ?? '');
    $allergies = cleanString($input['allergies'] ?? '');
    $hairGoals = cleanString($input['hair_goals'] ?? '');
    $emergencyContact = cleanString($input['emergency_contact'] ?? '');

    if (strlen($fullName) < 2) {
        jsonError('Full name must be at least 2 characters.', 422);
    }
    if (strlen($phone) < 7) {
        jsonError('Phone number is invalid.', 422);
    }
    if ($age !== null && ($age < 12 || $age > 120)) {
        jsonError('Age must be between 12 and 120.', 422);
    }
    $validGenders = ['Male', 'Female', 'Other', 'Prefer not to say'];
    if ($gender !== null && !in_array($gender, $validGenders, true)) {
        jsonError('Invalid gender value.', 422);
    }

    $pdo->beginTransaction();

    $uStmt = $pdo->prepare('UPDATE users SET full_name = :name, phone = :phone WHERE id = :id');
    $uStmt->execute([
        ':name'  => $fullName,
        ':phone' => $phone,
        ':id'    => $patientId,
    ]);

    $currStmt = $pdo->prepare('SELECT age, gender FROM patient_profiles WHERE user_id = :uid LIMIT 1');
    $currStmt->execute([':uid' => $patientId]);
    $curr = $currStmt->fetch();

    if ($curr) {
        $pStmt = $pdo->prepare(
            'UPDATE patient_profiles
             SET age = :age, gender = :gender, blood_group = :blood,
                 medical_history = :history, allergies = :allergies,
                 hair_goals = :goals, emergency_contact = :emergency
             WHERE user_id = :uid'
        );
        $pStmt->execute([
            ':age'       => $age ?? (int)$curr['age'],
            ':gender'    => $gender ?? $curr['gender'],
            ':blood'     => $bloodGroup !== '' ? $bloodGroup : null,
            ':history'   => $medicalHistory !== '' ? $medicalHistory : null,
            ':allergies' => $allergies !== '' ? $allergies : null,
            ':goals'     => $hairGoals !== '' ? $hairGoals : null,
            ':emergency' => $emergencyContact !== '' ? $emergencyContact : null,
            ':uid'       => $patientId,
        ]);
    } else {
        $pStmt = $pdo->prepare(
            'INSERT INTO patient_profiles (user_id, age, gender, blood_group, medical_history, allergies, hair_goals, emergency_contact)
             VALUES (:uid, :age, :gender, :blood, :history, :allergies, :goals, :emergency)'
        );
        $pStmt->execute([
            ':uid'       => $patientId,
            ':age'       => $age ?? 25,
            ':gender'    => $gender ?? 'Prefer not to say',
            ':blood'     => $bloodGroup !== '' ? $bloodGroup : null,
            ':history'   => $medicalHistory !== '' ? $medicalHistory : null,
            ':allergies' => $allergies !== '' ? $allergies : null,
            ':goals'     => $hairGoals !== '' ? $hairGoals : null,
            ':emergency' => $emergencyContact !== '' ? $emergencyContact : null,
        ]);
    }

    $pdo->commit();

    jsonSuccess('Patient profile updated successfully.', [
        'full_name' => $fullName,
        'phone'     => $phone,
    ]);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    handleApiException($e);
}
