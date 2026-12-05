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
