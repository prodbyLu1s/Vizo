-- 0002's data step must finish first. Legacy attempt attribution remains nullable.
ALTER TABLE class_exams
 MODIFY version_id INT UNSIGNED NOT NULL,
 MODIFY room_code VARCHAR(20) NOT NULL;
ALTER TABLE exam_attempts MODIFY version_id INT UNSIGNED NOT NULL;
