<?php
/**
 * ROOTIFY - Patient & Doctor Registration
 * POST /BACKEND/api/auth/register.php
 */

declare(strict_types=1);

require_once __DIR__ . '/../../config/helpers.php';
require_once __DIR__ . '/../../config/jwt.php';

setupApiHeaders();
requireMethod('POST');

try {
    $input = getJsonInput();
    $role = strtolower(cleanString($input['role'] ?? ''));
    $fullName = cleanString($input['full_name'] ?? '');
    $email = strtolower(cleanString($input['email'] ?? ''));
    $phone = cleanString($input['phone'] ?? '');
    $password = (string)($input['password'] ?? '');
    $confirmPassword = (string)($input['confirm_password'] ?? '');

    $errors = [];
    if (!in_array($role, ['patient', 'doctor'], true)) {
        $errors['role'] = 'Role must be patient or doctor.';
    }
    if (strlen($fullName) < 2) {
        $errors['full_name'] = 'Full name is required (at least 2 characters).';
    }
    if (!validateEmail($email)) {
        $errors['email'] = 'A valid email address is required.';
    }
    if (strlen($phone) < 7) {
        $errors['phone'] = 'A valid phone number is required.';
    }
    if (strlen($password) < 8) {
        $errors['password'] = 'Password must be at least 8 characters.';
    }
    if ($password !== $confirmPassword) {
        $errors['confirm_password'] = 'Password and confirm password do not match.';
    }

    // Role-specific validations
    if ($role === 'patient') {
        $age = (int)($input['age'] ?? 0);
        $gender = cleanString($input['gender'] ?? '');
        $validGenders = ['Male', 'Female', 'Other', 'Prefer not to say'];
        if ($age < 12 || $age > 120) {
            $errors['age'] = 'Age must be between 12 and 120.';
        }
        if (!in_array($gender, $validGenders, true)) {
            $errors['gender'] = 'Gender must be one of: ' . implode(', ', $validGenders);
        }
    } elseif ($role === 'doctor') {
        $qualification = cleanString($input['qualification'] ?? '');
        $specialization = cleanString($input['specialization'] ?? '');
        $yearsExperience = (int)($input['years_of_experience'] ?? -1);
        $clinicName = cleanString($input['clinic_name'] ?? '');

        if ($qualification === '') {
            $errors['qualification'] = 'Medical qualification is required.';
        }
        if ($specialization === '') {
            $errors['specialization'] = 'Specialization is required.';
        }
        if ($yearsExperience < 0 || $yearsExperience > 70) {
            $errors['years_of_experience'] = 'Years of experience must be between 0 and 70.';
        }
        if ($clinicName === '') {
            $errors['clinic_name'] = 'Clinic name is required.';
        }
    }

    if (!empty($errors)) {
        jsonError('Validation failed.', 422, $errors);
    }

    $pdo = Database::getConnection();

    $checkStmt = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
    $checkStmt->execute([':email' => $email]);
    if ($checkStmt->fetch()) {
        jsonError('An account with this email already exists.', 409);
    }

    $passwordHash = password_hash($password, PASSWORD_BCRYPT);

    $pdo->beginTransaction();

    $userStmt = $pdo->prepare(
        'INSERT INTO users (full_name, email, phone, password_hash, role, token_version, is_active)
         VALUES (:full_name, :email, :phone, :password_hash, :role, 1, 1)'
    );
    $userStmt->execute([
        ':full_name'     => $fullName,
        ':email'         => $email,
        ':phone'         => $phone,
        ':password_hash' => $passwordHash,
        ':role'          => $role,
    ]);
    $userId = (int)$pdo->lastInsertId();

    $profileData = [];
    if ($role === 'patient') {
        $age = (int)$input['age'];
        $gender = cleanString($input['gender']);
        $pStmt = $pdo->prepare(
            'INSERT INTO patient_profiles (user_id, age, gender, medical_history, hair_goals)
             VALUES (:user_id, :age, :gender, :medical_history, :hair_goals)'
        );
        $pStmt->execute([
            ':user_id'         => $userId,
            ':age'             => $age,
            ':gender'          => $gender,
            ':medical_history' => cleanString($input['medical_history'] ?? ''),
            ':hair_goals'      => cleanString($input['hair_goals'] ?? ''),
        ]);
        $profileData = [
            'age'    => $age,
            'gender' => $gender,
        ];
        createNotification(
            $pdo,
            $userId,
            'Welcome to ROOTIFY',
            'Start your hair wellness journey by taking the 13-question AI Hair Diagnostic Assessment.',
            'system'
        );
    } else {
        $qualification = cleanString($input['qualification']);
        $specialization = cleanString($input['specialization']);
        $yearsExperience = (int)$input['years_of_experience'];
        $clinicName = cleanString($input['clinic_name']);
        $clinicAddress = cleanString($input['clinic_address'] ?? '');
        $consultationFee = isset($input['consultation_fee']) && is_numeric($input['consultation_fee'])
            ? (float)$input['consultation_fee']
            : 500.00;
        $bio = cleanString($input['bio'] ?? '');
        $licenseNumber = cleanString($input['license_number'] ?? '');

        $dStmt = $pdo->prepare(
            'INSERT INTO doctor_profiles
             (user_id, qualification, specialization, years_of_experience, clinic_name, clinic_address, consultation_fee, bio, verification_status)
             VALUES (:user_id, :qualification, :specialization, :years, :clinic_name, :clinic_address, :fee, :bio, :status)'
        );
        $dStmt->execute([
            ':user_id'        => $userId,
            ':qualification'  => $qualification,
            ':specialization' => $specialization,
            ':years'          => $yearsExperience,
            ':clinic_name'    => $clinicName,
            ':clinic_address' => $clinicAddress,
            ':fee'            => $consultationFee,
            ':bio'            => $bio,
            ':status'         => 'approved',
        ]);
        $doctorProfileId = (int)$pdo->lastInsertId();

        $vStmt = $pdo->prepare(
            'INSERT INTO doctor_verifications (doctor_profile_id, license_number, verification_status, reviewer_notes, reviewed_at)
             VALUES (:dp_id, :license, :status, :notes, NOW())'
        );
        $vStmt->execute([
            ':dp_id'   => $doctorProfileId,
            ':license' => $licenseNumber !== '' ? $licenseNumber : null,
            ':status'  => 'approved',
            ':notes'   => 'Activated automatically upon doctor registration.',
        ]);

        $profileData = [
            'qualification'       => $qualification,
            'specialization'      => $specialization,
            'years_of_experience' => $yearsExperience,
            'clinic_name'         => $clinicName,
            'verification_status' => 'approved',
        ];

        createNotification(
            $pdo,
            $userId,
            'Account Activated',
            'Your doctor account is active and ready to manage slots, appointments, and authorized patient care.',
            'system'
        );
    }

    $pdo->commit();

    $token = JwtHelper::encode([
        'sub'  => $userId,
        'role' => $role,
        'ver'  => 1,
    ]);

    if (session_status() === PHP_SESSION_NONE) {
        @session_start();
    }
    $_SESSION['rootify_token'] = $token;
    $_SESSION['rootify_user_id'] = $userId;
    $_SESSION['rootify_role'] = $role;

    $message = $role === 'doctor'
        ? 'Doctor account registered successfully. Verification approval is pending before accessing patient records.'
        : 'Patient account registered successfully.';

    jsonSuccess($message, [
        'token' => $token,
        'user'  => [
            'id'        => $userId,
            'full_name' => $fullName,
            'email'     => $email,
            'phone'     => $phone,
            'role'      => $role,
            'profile'   => $profileData,
        ],
    ], 201);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    handleApiException($e);
}
