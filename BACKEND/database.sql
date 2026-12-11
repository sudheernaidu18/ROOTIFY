-- ============================================================================
-- ROOTIFY - Hair Wellness Ecosystem
-- MySQL Database Schema & Seed Data (rootify_db)
-- Compatible with MySQL 8.0+ / MariaDB 10.4+ (XAMPP)
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `rootify_db`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `rootify_db`;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `notifications`;
DROP TABLE IF EXISTS `consultations`;
DROP TABLE IF EXISTS `treatment_logs`;
DROP TABLE IF EXISTS `treatments`;
DROP TABLE IF EXISTS `appointments`;
DROP TABLE IF EXISTS `doctor_availability`;
DROP TABLE IF EXISTS `clinical_images`;
DROP TABLE IF EXISTS `assessment_answers`;
DROP TABLE IF EXISTS `hair_assessments`;
DROP TABLE IF EXISTS `doctor_verifications`;
DROP TABLE IF EXISTS `doctor_profiles`;
DROP TABLE IF EXISTS `patient_profiles`;
DROP TABLE IF EXISTS `users`;

SET FOREIGN_KEY_CHECKS = 1;

-- ----------------------------------------------------------------------------
-- 1. users
-- ----------------------------------------------------------------------------
CREATE TABLE `users` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `full_name` VARCHAR(120) NOT NULL,
  `email` VARCHAR(190) NOT NULL,
  `phone` VARCHAR(25) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `role` ENUM('patient', 'doctor', 'admin') NOT NULL DEFAULT 'patient',
  `profile_image` VARCHAR(255) DEFAULT NULL,
  `token_version` INT UNSIGNED NOT NULL DEFAULT 1,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`),
  KEY `idx_users_role` (`role`),
  KEY `idx_users_name` (`full_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2. patient_profiles
-- ----------------------------------------------------------------------------
CREATE TABLE `patient_profiles` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `age` TINYINT UNSIGNED NOT NULL,
  `gender` ENUM('Male', 'Female', 'Other', 'Prefer not to say') NOT NULL,
  `blood_group` VARCHAR(10) DEFAULT NULL,
  `medical_history` TEXT DEFAULT NULL,
  `allergies` TEXT DEFAULT NULL,
  `hair_goals` VARCHAR(255) DEFAULT NULL,
  `emergency_contact` VARCHAR(100) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_patient_user` (`user_id`),
  CONSTRAINT `fk_patient_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. doctor_profiles
-- ----------------------------------------------------------------------------
CREATE TABLE `doctor_profiles` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `qualification` VARCHAR(150) NOT NULL,
  `specialization` VARCHAR(150) NOT NULL,
  `years_of_experience` TINYINT UNSIGNED NOT NULL DEFAULT 0,
  `clinic_name` VARCHAR(160) NOT NULL,
  `clinic_address` VARCHAR(255) DEFAULT NULL,
  `consultation_fee` DECIMAL(10,2) NOT NULL DEFAULT 500.00,
  `bio` TEXT DEFAULT NULL,
  `verification_status` ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_doctor_user` (`user_id`),
  KEY `idx_doctor_verification` (`verification_status`),
  KEY `idx_doctor_specialization` (`specialization`),
  CONSTRAINT `fk_doctor_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 4. doctor_verifications
-- ----------------------------------------------------------------------------
CREATE TABLE `doctor_verifications` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `doctor_profile_id` BIGINT UNSIGNED NOT NULL,
  `license_number` VARCHAR(100) DEFAULT NULL,
  `document_path` VARCHAR(255) DEFAULT NULL,
  `verification_status` ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
  `reviewed_by` VARCHAR(120) DEFAULT NULL,
  `reviewer_notes` TEXT DEFAULT NULL,
  `reviewed_at` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_doc_verif_profile` (`doctor_profile_id`),
  KEY `idx_doc_verif_status` (`verification_status`),
  CONSTRAINT `fk_verif_doctor_profile` FOREIGN KEY (`doctor_profile_id`) REFERENCES `doctor_profiles` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 5. hair_assessments
-- ----------------------------------------------------------------------------
CREATE TABLE `hair_assessments` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `patient_id` BIGINT UNSIGNED NOT NULL,
  `total_score` INT UNSIGNED NOT NULL,
  `max_score` INT UNSIGNED NOT NULL DEFAULT 39,
  `risk_tier` ENUM('Low', 'Moderate', 'High') NOT NULL,
  `explanation` TEXT NOT NULL,
  `recommendations` TEXT NOT NULL,
  `disclaimer` VARCHAR(500) NOT NULL DEFAULT 'This is a preliminary AI-inspired risk assessment and not a medical diagnosis. Please consult a qualified dermatologist for clinical evaluation.',
  `assessed_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_assessment_patient_date` (`patient_id`, `assessed_at`),
  CONSTRAINT `fk_assessment_patient` FOREIGN KEY (`patient_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 6. assessment_answers
-- ----------------------------------------------------------------------------
CREATE TABLE `assessment_answers` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `assessment_id` BIGINT UNSIGNED NOT NULL,
  `question_number` TINYINT UNSIGNED NOT NULL,
  `question_text` VARCHAR(255) NOT NULL,
  `selected_option` VARCHAR(60) NOT NULL,
  `option_label` VARCHAR(255) NOT NULL,
  `score_points` TINYINT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_assessment_question` (`assessment_id`, `question_number`),
  CONSTRAINT `fk_answer_assessment` FOREIGN KEY (`assessment_id`) REFERENCES `hair_assessments` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 7. clinical_images
-- ----------------------------------------------------------------------------
CREATE TABLE `clinical_images` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `patient_id` BIGINT UNSIGNED NOT NULL,
  `angle` ENUM('Frontal', 'Left Lateral', 'Right Lateral', 'Vertex') NOT NULL,
  `image_path` VARCHAR(255) NOT NULL,
  `file_name` VARCHAR(190) NOT NULL,
  `file_size` INT UNSIGNED NOT NULL,
  `mime_type` VARCHAR(80) NOT NULL,
  `capture_date` DATE NOT NULL,
  `notes` VARCHAR(500) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_images_patient_date` (`patient_id`, `capture_date`),
  KEY `idx_images_angle` (`angle`),
  CONSTRAINT `fk_image_patient` FOREIGN KEY (`patient_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 8. doctor_availability
-- ----------------------------------------------------------------------------
CREATE TABLE `doctor_availability` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `doctor_id` BIGINT UNSIGNED NOT NULL,
  `slot_date` DATE NOT NULL,
  `start_time` TIME NOT NULL,
  `end_time` TIME NOT NULL,
  `is_booked` TINYINT(1) NOT NULL DEFAULT 0,
  `slot_notes` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_doctor_slot` (`doctor_id`, `slot_date`, `start_time`, `end_time`),
  KEY `idx_avail_date_booked` (`slot_date`, `is_booked`),
  CONSTRAINT `fk_avail_doctor` FOREIGN KEY (`doctor_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 9. appointments
-- ----------------------------------------------------------------------------
CREATE TABLE `appointments` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `patient_id` BIGINT UNSIGNED NOT NULL,
  `doctor_id` BIGINT UNSIGNED NOT NULL,
  `slot_id` BIGINT UNSIGNED NOT NULL,
  `appointment_date` DATE NOT NULL,
  `start_time` TIME NOT NULL,
  `end_time` TIME NOT NULL,
  `status` ENUM('Pending', 'Approved', 'Rejected', 'Completed', 'Cancelled') NOT NULL DEFAULT 'Pending',
  `reason` VARCHAR(500) DEFAULT NULL,
  `doctor_notes` TEXT DEFAULT NULL,
  `cancellation_reason` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_appt_patient` (`patient_id`, `status`),
  KEY `idx_appt_doctor` (`doctor_id`, `appointment_date`, `status`),
  KEY `idx_appt_slot` (`slot_id`),
  CONSTRAINT `fk_appt_patient` FOREIGN KEY (`patient_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_appt_doctor` FOREIGN KEY (`doctor_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_appt_slot` FOREIGN KEY (`slot_id`) REFERENCES `doctor_availability` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 10. treatments
-- ----------------------------------------------------------------------------
CREATE TABLE `treatments` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `patient_id` BIGINT UNSIGNED NOT NULL,
  `treatment_name` VARCHAR(150) NOT NULL,
  `prescribed_by` VARCHAR(150) DEFAULT NULL,
  `frequency_per_day` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `schedule_time` TIME NOT NULL DEFAULT '21:00:00',
  `start_date` DATE NOT NULL,
  `end_date` DATE DEFAULT NULL,
  `instructions` TEXT DEFAULT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_treatments_patient_active` (`patient_id`, `is_active`),
  CONSTRAINT `fk_treatment_patient` FOREIGN KEY (`patient_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 11. treatment_logs
-- ----------------------------------------------------------------------------
CREATE TABLE `treatment_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `treatment_id` BIGINT UNSIGNED NOT NULL,
  `patient_id` BIGINT UNSIGNED NOT NULL,
  `log_date` DATE NOT NULL,
  `status` ENUM('completed', 'missed', 'pending') NOT NULL DEFAULT 'completed',
  `completed_at` DATETIME DEFAULT NULL,
  `notes` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_treatment_log_day` (`treatment_id`, `log_date`),
  KEY `idx_logs_patient_date` (`patient_id`, `log_date`),
  CONSTRAINT `fk_log_treatment` FOREIGN KEY (`treatment_id`) REFERENCES `treatments` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_log_patient` FOREIGN KEY (`patient_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 12. consultations
-- ----------------------------------------------------------------------------
CREATE TABLE `consultations` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `appointment_id` BIGINT UNSIGNED NOT NULL,
  `patient_id` BIGINT UNSIGNED NOT NULL,
  `doctor_id` BIGINT UNSIGNED NOT NULL,
  `clinical_summary` TEXT NOT NULL,
  `observations` TEXT DEFAULT NULL,
  `care_plan` TEXT DEFAULT NULL,
  `follow_up_date` DATE DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_consultation_appt` (`appointment_id`),
  KEY `idx_consult_patient` (`patient_id`),
  KEY `idx_consult_doctor` (`doctor_id`),
  CONSTRAINT `fk_consult_appt` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_consult_patient` FOREIGN KEY (`patient_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_consult_doctor` FOREIGN KEY (`doctor_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 13. notifications
-- ----------------------------------------------------------------------------
CREATE TABLE `notifications` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `title` VARCHAR(160) NOT NULL,
  `message` TEXT NOT NULL,
  `type` ENUM('appointment', 'treatment', 'assessment', 'verification', 'system') NOT NULL DEFAULT 'system',
  `is_read` TINYINT(1) NOT NULL DEFAULT 0,
  `related_id` BIGINT UNSIGNED DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_notif_user_read` (`user_id`, `is_read`, `created_at`),
  CONSTRAINT `fk_notif_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- SAMPLE TEST DATA
-- Default password for all seeded demo accounts: password
-- BCRYPT hash generated by PHP password_hash('password', PASSWORD_BCRYPT)
-- ============================================================================

INSERT INTO `users` (`id`, `full_name`, `email`, `phone`, `password_hash`, `role`, `is_active`) VALUES
(1, 'Aarav Patel', 'patient@rootify.com', '+91-9876543210', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'patient', 1),
(2, 'Priya Nair', 'priya@rootify.com', '+91-9876543211', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'patient', 1),
(3, 'Dr. Ananya Sharma', 'doctor@rootify.com', '+91-9811122233', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'doctor', 1),
(4, 'Dr. Vikram Mehta', 'vikram@rootify.com', '+91-9811122244', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'doctor', 1),
(5, 'Dr. Meera Kulkarni', 'pending.doctor@rootify.com', '+91-9811122255', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'doctor', 1);

INSERT INTO `patient_profiles` (`user_id`, `age`, `gender`, `blood_group`, `medical_history`, `allergies`, `hair_goals`) VALUES
(1, 28, 'Male', 'B+', 'Mild seasonal shedding over the past 8 months. No chronic systemic conditions.', 'None known', 'Stabilize crown thinning and improve scalp hydration'),
(2, 31, 'Female', 'O+', 'Post-stress telogen shedding observed 4 months ago.', 'Sulfates', 'Restore hair density along part line');

INSERT INTO `doctor_profiles` (`id`, `user_id`, `qualification`, `specialization`, `years_of_experience`, `clinic_name`, `clinic_address`, `consultation_fee`, `bio`, `verification_status`) VALUES
(1, 3, 'MD (Dermatology), Fellowship in Trichology', 'Clinical Trichology & Scalp Disorders', 11, 'Rootify Derm & Hair Clinic, Bengaluru', '42 Indiranagar 100ft Road, Bengaluru', 800.00, 'Specialist in evidence-based scalp diagnostics, alopecia management, and non-surgical hair restoration protocols.', 'approved'),
(2, 4, 'MBBS, DDVL, Hair Restoration Specialist', 'Androgenetic Alopecia & Follicular Care', 9, 'Verdant Follicle Care Center, Mumbai', '18 Bandra West, Mumbai', 950.00, 'Focused on early pattern hair loss intervention, nutritional trichology, and longitudinal photographic tracking.', 'approved'),
(3, 5, 'MBBS, MD Dermatology', 'General Dermatology & Trichology', 4, 'Kulkarni Skin & Hair Studio, Pune', '7 Koregaon Park, Pune', 600.00, 'Awaiting medical board verification to begin online consultations.', 'pending');

INSERT INTO `doctor_verifications` (`doctor_profile_id`, `license_number`, `verification_status`, `reviewed_by`, `reviewer_notes`, `reviewed_at`) VALUES
(1, 'KMC-2015-88421', 'approved', 'Rootify Medical Board', 'Medical license and dermatology fellowship verified.', NOW()),
(2, 'MMC-2017-54190', 'approved', 'Rootify Medical Board', 'Active registration verified with Maharashtra Medical Council.', NOW()),
(3, 'MMC-2022-91044', 'pending', NULL, 'Submitted credentials for verification.', NULL);

INSERT INTO `hair_assessments` (`id`, `patient_id`, `total_score`, `max_score`, `risk_tier`, `explanation`, `recommendations`, `assessed_at`) VALUES
(1, 1, 18, 39, 'Moderate', 'Your assessment indicates a Moderate hair risk score (18/39). Primary contributing factors include family history, elevated daily stress, and moderate hair shedding duration.', 'Maintain consistent sleep (7-8 hours), track scalp photos monthly across all four angles, follow your dermatologist-advised serum routine, and schedule a clinical check-in.', DATE_SUB(NOW(), INTERVAL 14 DAY));

INSERT INTO `assessment_answers` (`assessment_id`, `question_number`, `question_text`, `selected_option`, `option_label`, `score_points`) VALUES
(1, 1, 'Family history of hair loss', 'one_side', 'One parent or grandparent', 2),
(1, 2, 'Duration of hair fall', '6_12_months', '6 to 12 months', 2),
(1, 3, 'Hair fall severity', 'moderate', 'Noticeable shedding (50-100+ strands/day)', 2),
(1, 4, 'Sleep duration', '5_6_hours', '5-6 hours per night', 2),
(1, 5, 'Stress level', 'high', 'Frequently stressed', 2),
(1, 6, 'Daily diet quality', 'average', 'Moderately balanced', 1),
(1, 7, 'Water consumption', '1_2_liters', '1 to 2 liters/day', 1),
(1, 8, 'Scalp condition', 'combination', 'Oily T-zone / mixed scalp', 1),
(1, 9, 'Dandruff or itching', 'mild', 'Occasional mild flakes or itch', 1),
(1, 10, 'Recent illness or major lifestyle changes', 'none', 'None in past 6 months', 0),
(1, 11, 'Hair treatment history', 'otc_serums', 'Over-the-counter serums/oils', 1),
(1, 12, 'Hair washing frequency', '2_3_week', '2-3 times per week', 1),
(1, 13, 'Physical activity level', 'light', '1-2 days per week', 2);

INSERT INTO `doctor_availability` (`id`, `doctor_id`, `slot_date`, `start_time`, `end_time`, `is_booked`, `slot_notes`) VALUES
(1, 3, DATE_SUB(CURDATE(), INTERVAL 5 DAY), '10:00:00', '10:30:00', 1, 'Initial scalp review'),
(2, 3, DATE_ADD(CURDATE(), INTERVAL 1 DAY), '11:00:00', '11:30:00', 1, 'Morning video/clinic slot'),
(3, 3, DATE_ADD(CURDATE(), INTERVAL 2 DAY), '15:00:00', '15:30:00', 0, 'Afternoon trichology consultation'),
(4, 3, DATE_ADD(CURDATE(), INTERVAL 3 DAY), '16:30:00', '17:00:00', 0, 'Evening follow-up slot'),
(5, 4, DATE_ADD(CURDATE(), INTERVAL 1 DAY), '14:00:00', '14:30:00', 0, 'Alopecia evaluation slot'),
(6, 4, DATE_ADD(CURDATE(), INTERVAL 4 DAY), '10:30:00', '11:00:00', 0, 'Morning consultation');

INSERT INTO `appointments` (`id`, `patient_id`, `doctor_id`, `slot_id`, `appointment_date`, `start_time`, `end_time`, `status`, `reason`, `doctor_notes`) VALUES
(1, 1, 3, 1, DATE_SUB(CURDATE(), INTERVAL 5 DAY), '10:00:00', '10:30:00', 'Completed', 'Initial trichology assessment and scalp baseline review', 'Reviewed 4-angle images and advised daily tracking.'),
(2, 1, 3, 2, DATE_ADD(CURDATE(), INTERVAL 1 DAY), '11:00:00', '11:30:00', 'Approved', 'Follow-up on 14-day serum compliance and crown photos', 'Bring latest Vertex and Frontal photos.');

INSERT INTO `consultations` (`appointment_id`, `patient_id`, `doctor_id`, `clinical_summary`, `observations`, `care_plan`, `follow_up_date`) VALUES
(1, 1, 3, 'Early-stage diffuse thinning with mild seborrheic flakiness.', 'Moderate risk assessment (18/39). Scalp barrier mildly dehydrated.', 'Continue physician-recommended peptide scalp serum once nightly and gentle ketoconazole wash as instructed. Re-evaluate in 4 weeks.', DATE_ADD(CURDATE(), INTERVAL 23 DAY));

INSERT INTO `treatments` (`id`, `patient_id`, `treatment_name`, `prescribed_by`, `frequency_per_day`, `schedule_time`, `start_date`, `instructions`, `is_active`) VALUES
(1, 1, 'Botanical Peptide Scalp Serum (Doctor Advised)', 'Dr. Ananya Sharma', 1, '21:30:00', DATE_SUB(CURDATE(), INTERVAL 10 DAY), 'Apply 1 ml gently on dry scalp along partings before sleep as instructed by your doctor.', 1);

INSERT INTO `treatment_logs` (`treatment_id`, `patient_id`, `log_date`, `status`, `completed_at`) VALUES
(1, 1, DATE_SUB(CURDATE(), INTERVAL 9 DAY), 'completed', DATE_SUB(NOW(), INTERVAL 9 DAY)),
(1, 1, DATE_SUB(CURDATE(), INTERVAL 8 DAY), 'completed', DATE_SUB(NOW(), INTERVAL 8 DAY)),
(1, 1, DATE_SUB(CURDATE(), INTERVAL 7 DAY), 'completed', DATE_SUB(NOW(), INTERVAL 7 DAY)),
(1, 1, DATE_SUB(CURDATE(), INTERVAL 6 DAY), 'missed', NULL),
(1, 1, DATE_SUB(CURDATE(), INTERVAL 5 DAY), 'completed', DATE_SUB(NOW(), INTERVAL 5 DAY)),
(1, 1, DATE_SUB(CURDATE(), INTERVAL 4 DAY), 'completed', DATE_SUB(NOW(), INTERVAL 4 DAY)),
(1, 1, DATE_SUB(CURDATE(), INTERVAL 3 DAY), 'completed', DATE_SUB(NOW(), INTERVAL 3 DAY)),
(1, 1, DATE_SUB(CURDATE(), INTERVAL 2 DAY), 'completed', DATE_SUB(NOW(), INTERVAL 2 DAY)),
(1, 1, DATE_SUB(CURDATE(), INTERVAL 1 DAY), 'completed', DATE_SUB(NOW(), INTERVAL 1 DAY));

INSERT INTO `notifications` (`user_id`, `title`, `message`, `type`, `is_read`, `related_id`) VALUES
(1, 'Appointment Approved', 'Dr. Ananya Sharma approved your follow-up consultation scheduled for tomorrow at 11:00 AM.', 'appointment', 0, 2),
(1, 'Daily Serum Reminder', 'Remember to log your evening Botanical Peptide Scalp Serum routine in the Serum Calendar.', 'treatment', 0, 1),
(3, 'Upcoming Approved Consultation', 'You have an approved appointment with Aarav Patel tomorrow at 11:00 AM.', 'appointment', 0, 2);
