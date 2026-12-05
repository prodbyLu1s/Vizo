-- GENERATED from database/migrations/*.sql. Do not edit.
-- Reference replay for an EMPTY selected database; no DROP, no seed.
-- Use python database/setup_db.py for tracked upgrades and data steps.

-- Canonical v1 baseline. Never edit after deployment.

CREATE TABLE `users` (
    `user_id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `full_name` VARCHAR(100) NOT NULL,
    `email` VARCHAR(150) NOT NULL UNIQUE,
    `password` VARCHAR(255) NOT NULL,
    `role` ENUM('admin', 'teacher', 'student') NOT NULL DEFAULT 'student',
    `plan_type` ENUM('free', 'basic', 'pro') NOT NULL DEFAULT 'free',
    `credits` INT UNSIGNED NOT NULL DEFAULT 20,
    `active_session_id` VARCHAR(128) DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `exams` (
    `exam_id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT UNSIGNED NOT NULL,
    `exam_code` VARCHAR(20) NOT NULL UNIQUE,
    `title` VARCHAR(255) NOT NULL,
    `duration_minutes` SMALLINT UNSIGNED NOT NULL,
    `max_violations` TINYINT UNSIGNED NOT NULL DEFAULT 3,
    `is_published` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `questions` (
    `question_id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `exam_id` INT UNSIGNED NOT NULL,
    `content` TEXT NOT NULL,
    `points` DECIMAL(5,2) DEFAULT 1.00,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`exam_id`) REFERENCES `exams`(`exam_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `question_options` (
    `option_id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `question_id` INT UNSIGNED NOT NULL,
    `option_label` CHAR(1) NOT NULL,
    `option_content` TEXT NOT NULL,
    `is_correct` TINYINT(1) DEFAULT 0,
    FOREIGN KEY (`question_id`) REFERENCES `questions`(`question_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `exam_attempts` (
    `attempt_id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `exam_id` INT UNSIGNED NOT NULL,
    `user_id` INT UNSIGNED NOT NULL,
    `start_time` DATETIME NOT NULL,
    `end_time` DATETIME NOT NULL,
    `submitted_at` DATETIME DEFAULT NULL,
    `violation_count` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `status` ENUM('in_progress', 'submitted', 'locked') NOT NULL,
    `score` DECIMAL(5,2) DEFAULT NULL,
    FOREIGN KEY (`exam_id`) REFERENCES `exams`(`exam_id`) ON DELETE CASCADE,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `student_answers` (
    `student_answer_id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `attempt_id` INT UNSIGNED NOT NULL,
    `question_id` INT UNSIGNED NOT NULL,
    `option_id` INT UNSIGNED DEFAULT NULL,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY `uk_attempt_question` (`attempt_id`, `question_id`),
    FOREIGN KEY (`attempt_id`) REFERENCES `exam_attempts`(`attempt_id`) ON DELETE CASCADE,
    FOREIGN KEY (`question_id`) REFERENCES `questions`(`question_id`) ON DELETE CASCADE,
    FOREIGN KEY (`option_id`) REFERENCES `question_options`(`option_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `classes` (
    `class_id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT UNSIGNED NOT NULL,
    `class_name` VARCHAR(150) NOT NULL,
    `class_code` VARCHAR(20) NOT NULL UNIQUE,
    `description` TEXT DEFAULT NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `class_members` (
    `class_member_id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `class_id` INT UNSIGNED NOT NULL,
    `user_id` INT UNSIGNED NOT NULL,
    `joined_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `status` ENUM('pending', 'active', 'removed') NOT NULL DEFAULT 'active',
    UNIQUE KEY `uk_class_user` (`class_id`, `user_id`),
    FOREIGN KEY (`class_id`) REFERENCES `classes`(`class_id`) ON DELETE CASCADE,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `class_exams` (
    `class_exam_id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `class_id` INT UNSIGNED NOT NULL,
    `exam_id` INT UNSIGNED NOT NULL,
    `open_time` DATETIME DEFAULT NULL,
    `close_time` DATETIME DEFAULT NULL,
    `assigned_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY `uk_class_exam` (`class_id`, `exam_id`),
    FOREIGN KEY (`class_id`) REFERENCES `classes`(`class_id`) ON DELETE CASCADE,
    FOREIGN KEY (`exam_id`) REFERENCES `exams`(`exam_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Additive upgrade. A Python data step runs before 0003.
CREATE TABLE exam_versions (
 version_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 exam_id INT UNSIGNED NOT NULL,
 version_number INT UNSIGNED NOT NULL,
 title VARCHAR(255) NOT NULL,
 duration_minutes SMALLINT UNSIGNED NOT NULL,
 question_count INT UNSIGNED NOT NULL,
 snapshot_json JSON NOT NULL,
 content_hash CHAR(64) NOT NULL,
 published_at DATETIME NOT NULL,
 UNIQUE KEY uk_exam_version (exam_id, version_number),
 UNIQUE KEY uk_exam_content (exam_id, content_hash),
 UNIQUE KEY uk_exam_version_id (exam_id, version_id),
 CONSTRAINT fk_version_exam FOREIGN KEY (exam_id) REFERENCES exams(exam_id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Stable identifiers used by published JSON must survive even before answers exist.
CREATE TABLE exam_version_items (
 version_item_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 version_id INT UNSIGNED NOT NULL,
 question_id INT UNSIGNED NOT NULL,
 option_id INT UNSIGNED NULL,
 UNIQUE KEY uk_version_item (version_id, question_id, option_id),
 CONSTRAINT fk_item_version FOREIGN KEY (version_id) REFERENCES exam_versions(version_id) ON DELETE CASCADE,
 CONSTRAINT fk_item_question FOREIGN KEY (question_id) REFERENCES questions(question_id) ON DELETE RESTRICT,
 CONSTRAINT fk_item_option FOREIGN KEY (option_id) REFERENCES question_options(option_id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE class_exams
 ADD COLUMN version_id INT UNSIGNED NULL,
 ADD COLUMN room_code VARCHAR(20) NULL,
 ADD KEY idx_class_assignments (class_id, class_exam_id),
 ADD UNIQUE KEY uk_assignment_room (room_code),
 ADD UNIQUE KEY uk_assignment_version (class_exam_id, version_id),
 ADD CONSTRAINT fk_assignment_version FOREIGN KEY (exam_id, version_id) REFERENCES exam_versions(exam_id, version_id) ON DELETE RESTRICT;
ALTER TABLE class_exams DROP INDEX uk_class_exam;

ALTER TABLE exam_attempts
 ADD COLUMN class_exam_id INT UNSIGNED NULL,
 ADD COLUMN version_id INT UNSIGNED NULL,
 ADD COLUMN attribution_status ENUM('linked','legacy_unattributed') NOT NULL DEFAULT 'legacy_unattributed',
 ADD KEY idx_attempt_assignment_user (class_exam_id, user_id, status, attempt_id),
 ADD KEY idx_attempt_expiry (status, end_time),
 ADD CONSTRAINT fk_attempt_version FOREIGN KEY (exam_id, version_id) REFERENCES exam_versions(exam_id, version_id) ON DELETE RESTRICT,
 ADD CONSTRAINT fk_attempt_assignment FOREIGN KEY (class_exam_id, version_id) REFERENCES class_exams(class_exam_id, version_id) ON DELETE RESTRICT;

-- An accidental question/option delete must not erase saved student answers.
ALTER TABLE student_answers
 DROP FOREIGN KEY student_answers_ibfk_2,
 DROP FOREIGN KEY student_answers_ibfk_3,
 ADD CONSTRAINT fk_answer_question_history FOREIGN KEY (question_id) REFERENCES questions(question_id) ON DELETE RESTRICT,
 ADD CONSTRAINT fk_answer_option_history FOREIGN KEY (option_id) REFERENCES question_options(option_id) ON DELETE RESTRICT;

-- 0002's data step must finish first. Legacy attempt attribution remains nullable.
ALTER TABLE class_exams
 MODIFY version_id INT UNSIGNED NOT NULL,
 MODIFY room_code VARCHAR(20) NOT NULL;
ALTER TABLE exam_attempts MODIFY version_id INT UNSIGNED NOT NULL;
