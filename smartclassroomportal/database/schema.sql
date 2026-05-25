-- Smart Classroom Portal Database Schema
-- MySQL 8+ Compatible

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

-- ============================================
-- DATABASE CREATION
-- ============================================
CREATE DATABASE IF NOT EXISTS `smartclassroom` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `smartclassroom`;

-- ============================================
-- TABLE: users
-- ============================================
CREATE TABLE `users` (
  `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(150) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `role` ENUM('admin', 'teacher', 'student') NOT NULL DEFAULT 'student',
  `profile_image` VARCHAR(255) DEFAULT NULL,
  `phone` VARCHAR(20) DEFAULT NULL,
  `status` ENUM('active', 'inactive', 'suspended') DEFAULT 'active',
  `email_verified` TINYINT(1) DEFAULT 0,
  `verification_token` VARCHAR(64) DEFAULT NULL,
  `reset_token` VARCHAR(64) DEFAULT NULL,
  `reset_token_expiry` DATETIME DEFAULT NULL,
  `remember_token` VARCHAR(64) DEFAULT NULL,
  `last_login` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `role_index` (`role`),
  KEY `status_index` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABLE: departments
-- ============================================
CREATE TABLE `departments` (
  `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `department_name` VARCHAR(100) NOT NULL,
  `department_code` VARCHAR(20) NOT NULL UNIQUE,
  `description` TEXT DEFAULT NULL,
  `head_of_department` INT(11) UNSIGNED DEFAULT NULL,
  `status` ENUM('active', 'inactive') DEFAULT 'active',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`head_of_department`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABLE: classes
-- ============================================
CREATE TABLE `classes` (
  `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `teacher_id` INT(11) UNSIGNED NOT NULL,
  `department_id` INT(11) UNSIGNED DEFAULT NULL,
  `class_name` VARCHAR(100) NOT NULL,
  `class_code` VARCHAR(20) NOT NULL UNIQUE,
  `description` TEXT DEFAULT NULL,
  `banner_image` VARCHAR(255) DEFAULT NULL,
  `academic_year` VARCHAR(20) DEFAULT NULL,
  `semester` VARCHAR(20) DEFAULT NULL,
  `status` ENUM('active', 'archived') DEFAULT 'active',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`teacher_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`department_id`) REFERENCES `departments`(`id`) ON DELETE SET NULL,
  KEY `class_code_index` (`class_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABLE: enrollments
-- ============================================
CREATE TABLE `enrollments` (
  `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `student_id` INT(11) UNSIGNED NOT NULL,
  `class_id` INT(11) UNSIGNED NOT NULL,
  `enrollment_date` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `status` ENUM('enrolled', 'dropped', 'completed') DEFAULT 'enrolled',
  `final_grade` VARCHAR(5) DEFAULT NULL,
  `gpa_points` DECIMAL(3,2) DEFAULT NULL,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`student_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`class_id`) REFERENCES `classes`(`id`) ON DELETE CASCADE,
  UNIQUE KEY `unique_enrollment` (`student_id`, `class_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABLE: attendance
-- ============================================
CREATE TABLE `attendance` (
  `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `student_id` INT(11) UNSIGNED NOT NULL,
  `class_id` INT(11) UNSIGNED NOT NULL,
  `date` DATE NOT NULL,
  `status` ENUM('present', 'absent', 'late', 'excused') NOT NULL,
  `marked_by` INT(11) UNSIGNED NOT NULL,
  `remarks` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`student_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`class_id`) REFERENCES `classes`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`marked_by`) REFERENCES `users`(`id`) ON DELETE RESTRICT,
  UNIQUE KEY `unique_attendance` (`student_id`, `class_id`, `date`),
  KEY `date_index` (`date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABLE: assignments
-- ============================================
CREATE TABLE `assignments` (
  `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `class_id` INT(11) UNSIGNED NOT NULL,
  `title` VARCHAR(200) NOT NULL,
  `description` TEXT NOT NULL,
  `instructions` TEXT DEFAULT NULL,
  `attachment` VARCHAR(255) DEFAULT NULL,
  `total_marks` INT(11) DEFAULT 100,
  `deadline` DATETIME NOT NULL,
  `allow_late_submission` TINYINT(1) DEFAULT 0,
  `late_penalty_percent` INT(11) DEFAULT 10,
  `status` ENUM('draft', 'published', 'closed') DEFAULT 'draft',
  `created_by` INT(11) UNSIGNED NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`class_id`) REFERENCES `classes`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`created_by`) REFERENCES `users`(`id`) ON DELETE RESTRICT,
  KEY `deadline_index` (`deadline`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABLE: submissions
-- ============================================
CREATE TABLE `submissions` (
  `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `assignment_id` INT(11) UNSIGNED NOT NULL,
  `student_id` INT(11) UNSIGNED NOT NULL,
  `file_path` VARCHAR(255) DEFAULT NULL,
  `submission_text` TEXT DEFAULT NULL,
  `submitted_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `is_late` TINYINT(1) DEFAULT 0,
  `marks` DECIMAL(5,2) DEFAULT NULL,
  `feedback` TEXT DEFAULT NULL,
  `graded_by` INT(11) UNSIGNED DEFAULT NULL,
  `graded_at` DATETIME DEFAULT NULL,
  `status` ENUM('submitted', 'graded', 'resubmitted') DEFAULT 'submitted',
  `attempt_number` INT(11) DEFAULT 1,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`assignment_id`) REFERENCES `assignments`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`student_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`graded_by`) REFERENCES `users`(`id`) ON DELETE SET NULL,
  UNIQUE KEY `unique_submission` (`assignment_id`, `student_id`, `attempt_number`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABLE: quizzes
-- ============================================
CREATE TABLE `quizzes` (
  `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `class_id` INT(11) UNSIGNED NOT NULL,
  `title` VARCHAR(200) NOT NULL,
  `description` TEXT DEFAULT NULL,
  `duration_minutes` INT(11) NOT NULL,
  `total_marks` INT(11) NOT NULL,
  `passing_marks` INT(11) DEFAULT 40,
  `start_time` DATETIME DEFAULT NULL,
  `end_time` DATETIME DEFAULT NULL,
  `randomize_questions` TINYINT(1) DEFAULT 0,
  `show_results` TINYINT(1) DEFAULT 1,
  `allow_review` TINYINT(1) DEFAULT 0,
  `max_attempts` INT(11) DEFAULT 1,
  `status` ENUM('draft', 'published', 'closed') DEFAULT 'draft',
  `created_by` INT(11) UNSIGNED NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`class_id`) REFERENCES `classes`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`created_by`) REFERENCES `users`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABLE: quiz_questions
-- ============================================
CREATE TABLE `quiz_questions` (
  `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `quiz_id` INT(11) UNSIGNED NOT NULL,
  `question_type` ENUM('mcq', 'true_false', 'short_answer') NOT NULL DEFAULT 'mcq',
  `question_text` TEXT NOT NULL,
  `option_a` VARCHAR(255) DEFAULT NULL,
  `option_b` VARCHAR(255) DEFAULT NULL,
  `option_c` VARCHAR(255) DEFAULT NULL,
  `option_d` VARCHAR(255) DEFAULT NULL,
  `correct_answer` VARCHAR(255) NOT NULL,
  `explanation` TEXT DEFAULT NULL,
  `marks` INT(11) DEFAULT 1,
  `order_num` INT(11) DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`quiz_id`) REFERENCES `quizzes`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABLE: quiz_attempts
-- ============================================
CREATE TABLE `quiz_attempts` (
  `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `quiz_id` INT(11) UNSIGNED NOT NULL,
  `student_id` INT(11) UNSIGNED NOT NULL,
  `score` DECIMAL(5,2) DEFAULT 0,
  `total_questions` INT(11) DEFAULT 0,
  `correct_answers` INT(11) DEFAULT 0,
  `started_at` DATETIME NOT NULL,
  `submitted_at` DATETIME DEFAULT NULL,
  `time_taken_seconds` INT(11) DEFAULT 0,
  `status` ENUM('in_progress', 'completed', 'timeout') DEFAULT 'in_progress',
  `ip_address` VARCHAR(45) DEFAULT NULL,
  `user_agent` VARCHAR(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`quiz_id`) REFERENCES `quizzes`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`student_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  KEY `status_index` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABLE: quiz_attempt_answers
-- ============================================
CREATE TABLE `quiz_attempt_answers` (
  `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `attempt_id` INT(11) UNSIGNED NOT NULL,
  `question_id` INT(11) UNSIGNED NOT NULL,
  `selected_answer` VARCHAR(255) DEFAULT NULL,
  `is_correct` TINYINT(1) DEFAULT 0,
  `marks_obtained` DECIMAL(5,2) DEFAULT 0,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`attempt_id`) REFERENCES `quiz_attempts`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`question_id`) REFERENCES `quiz_questions`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABLE: exams
-- ============================================
CREATE TABLE `exams` (
  `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `class_id` INT(11) UNSIGNED NOT NULL,
  `exam_type` ENUM('midterm', 'final', 'quarterly', 'other') NOT NULL,
  `title` VARCHAR(200) NOT NULL,
  `description` TEXT DEFAULT NULL,
  `total_marks` INT(11) NOT NULL,
  `weightage_percent` INT(11) DEFAULT 0,
  `exam_date` DATE DEFAULT NULL,
  `duration_minutes` INT(11) DEFAULT NULL,
  `room_allocation` VARCHAR(100) DEFAULT NULL,
  `status` ENUM('scheduled', 'ongoing', 'completed') DEFAULT 'scheduled',
  `created_by` INT(11) UNSIGNED NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`class_id`) REFERENCES `classes`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`created_by`) REFERENCES `users`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABLE: results
-- ============================================
CREATE TABLE `results` (
  `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `exam_id` INT(11) UNSIGNED NOT NULL,
  `student_id` INT(11) UNSIGNED NOT NULL,
  `marks_obtained` DECIMAL(5,2) NOT NULL,
  `grade` VARCHAR(5) DEFAULT NULL,
  `gpa_points` DECIMAL(3,2) DEFAULT NULL,
  `remarks` TEXT DEFAULT NULL,
  `graded_by` INT(11) UNSIGNED DEFAULT NULL,
  `graded_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `published` TINYINT(1) DEFAULT 0,
  `published_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`exam_id`) REFERENCES `exams`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`student_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`graded_by`) REFERENCES `users`(`id`) ON DELETE SET NULL,
  UNIQUE KEY `unique_result` (`exam_id`, `student_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABLE: timetables
-- ============================================
CREATE TABLE `timetables` (
  `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `class_id` INT(11) UNSIGNED NOT NULL,
  `subject_name` VARCHAR(100) NOT NULL,
  `day_of_week` ENUM('monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday') NOT NULL,
  `start_time` TIME NOT NULL,
  `end_time` TIME NOT NULL,
  `room_number` VARCHAR(20) DEFAULT NULL,
  `teacher_id` INT(11) UNSIGNED DEFAULT NULL,
  `academic_year` VARCHAR(20) DEFAULT NULL,
  `semester` VARCHAR(20) DEFAULT NULL,
  `status` ENUM('active', 'cancelled') DEFAULT 'active',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`class_id`) REFERENCES `classes`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`teacher_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABLE: resources
-- ============================================
CREATE TABLE `resources` (
  `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `class_id` INT(11) UNSIGNED NOT NULL,
  `title` VARCHAR(200) NOT NULL,
  `description` TEXT DEFAULT NULL,
  `file_path` VARCHAR(255) NOT NULL,
  `file_type` ENUM('pdf', 'docx', 'pptx', 'image', 'zip', 'video', 'other') NOT NULL,
  `file_size` INT(11) DEFAULT 0,
  `category` VARCHAR(50) DEFAULT 'general',
  `download_count` INT(11) DEFAULT 0,
  `uploaded_by` INT(11) UNSIGNED NOT NULL,
  `status` ENUM('active', 'hidden') DEFAULT 'active',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`class_id`) REFERENCES `classes`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`uploaded_by`) REFERENCES `users`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABLE: announcements
-- ============================================
CREATE TABLE `announcements` (
  `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `class_id` INT(11) UNSIGNED DEFAULT NULL,
  `title` VARCHAR(200) NOT NULL,
  `content` TEXT NOT NULL,
  `announcement_type` ENUM('general', 'urgent', 'assignment', 'quiz', 'exam') DEFAULT 'general',
  `priority` ENUM('low', 'medium', 'high') DEFAULT 'medium',
  `posted_by` INT(11) UNSIGNED NOT NULL,
  `pinned` TINYINT(1) DEFAULT 0,
  `expires_at` DATETIME DEFAULT NULL,
  `status` ENUM('draft', 'published', 'archived') DEFAULT 'draft',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`class_id`) REFERENCES `classes`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`posted_by`) REFERENCES `users`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABLE: notifications
-- ============================================
CREATE TABLE `notifications` (
  `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT(11) UNSIGNED NOT NULL,
  `title` VARCHAR(200) NOT NULL,
  `message` TEXT NOT NULL,
  `type` ENUM('info', 'warning', 'success', 'danger') DEFAULT 'info',
  `link` VARCHAR(255) DEFAULT NULL,
  `is_read` TINYINT(1) DEFAULT 0,
  `read_at` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  KEY `is_read_index` (`is_read`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABLE: activity_logs
-- ============================================
CREATE TABLE `activity_logs` (
  `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT(11) UNSIGNED DEFAULT NULL,
  `action` VARCHAR(100) NOT NULL,
  `description` TEXT DEFAULT NULL,
  `table_affected` VARCHAR(50) DEFAULT NULL,
  `record_id` INT(11) DEFAULT NULL,
  `ip_address` VARCHAR(45) DEFAULT NULL,
  `user_agent` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL,
  KEY `action_index` (`action`),
  KEY `created_at_index` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABLE: system_settings
-- ============================================
CREATE TABLE `system_settings` (
  `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `setting_key` VARCHAR(100) NOT NULL UNIQUE,
  `setting_value` TEXT DEFAULT NULL,
  `setting_type` ENUM('string', 'number', 'boolean', 'json') DEFAULT 'string',
  `description` VARCHAR(255) DEFAULT NULL,
  `updated_by` INT(11) UNSIGNED DEFAULT NULL,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`updated_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABLE: password_resets
-- ============================================
CREATE TABLE `password_resets` (
  `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `email` VARCHAR(150) NOT NULL,
  `token` VARCHAR(64) NOT NULL,
  `expires_at` DATETIME NOT NULL,
  `used` TINYINT(1) DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `token_index` (`token`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- INSERT DEFAULT ADMIN USER
-- ============================================
-- Password: admin123 (hashed with PASSWORD_DEFAULT)
INSERT INTO `users` (`name`, `email`, `password`, `role`, `status`, `email_verified`) 
VALUES ('System Administrator', 'admin@smartclassroom.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 'active', 1);

-- ============================================
-- INSERT DEFAULT SYSTEM SETTINGS
-- ============================================
INSERT INTO `system_settings` (`setting_key`, `setting_value`, `setting_type`, `description`) VALUES
('site_name', 'Smart Classroom Portal', 'string', 'Website name'),
('site_logo', '/assets/images/logo.png', 'string', 'Site logo path'),
('enable_registration', '1', 'boolean', 'Allow user registration'),
('default_timezone', 'UTC', 'string', 'Default timezone'),
('max_file_upload_mb', '10', 'number', 'Maximum file upload size in MB'),
('allowed_file_types', 'pdf,docx,pptx,png,jpg,jpeg,zip', 'string', 'Allowed file extensions'),
('session_timeout_minutes', '120', 'number', 'Session timeout in minutes'),
('enable_email_notifications', '0', 'boolean', 'Enable email notifications'),
('maintenance_mode', '0', 'boolean', 'Maintenance mode status');

COMMIT;
