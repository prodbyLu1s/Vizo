-- =====================================================================
-- DỰ ÁN VIZO - DỮ LIỆU MẪU KIỂM THỬ (SEED DATA)
-- Task: TSK-03
-- Mật khẩu mặc định của toàn bộ tài khoản mẫu: password
-- =====================================================================

USE `vizo_saas`;
SET NAMES utf8mb4;

-- ---------------------------------------------------------------------
-- 0. DỌN DỮ LIỆU CŨ (Xóa bảng con trước, bảng cha sau - không cần tắt FK)
-- ---------------------------------------------------------------------
DELETE FROM `student_answers`;
DELETE FROM `exam_attempts`;
DELETE FROM `class_exams`;
DELETE FROM `class_members`;
DELETE FROM `classes`;
DELETE FROM `question_options`;
DELETE FROM `questions`;
DELETE FROM `exams`;
DELETE FROM `users`;

ALTER TABLE `student_answers` AUTO_INCREMENT = 1;
ALTER TABLE `exam_attempts` AUTO_INCREMENT = 1;
ALTER TABLE `class_exams` AUTO_INCREMENT = 1;
ALTER TABLE `class_members` AUTO_INCREMENT = 1;
ALTER TABLE `classes` AUTO_INCREMENT = 1;
ALTER TABLE `question_options` AUTO_INCREMENT = 1;
ALTER TABLE `questions` AUTO_INCREMENT = 1;
ALTER TABLE `exams` AUTO_INCREMENT = 1;
ALTER TABLE `users` AUTO_INCREMENT = 1;

-- ---------------------------------------------------------------------
-- 1. BẢNG USERS
-- ---------------------------------------------------------------------
INSERT INTO `users` (`user_id`, `full_name`, `email`, `password`, `role`, `plan_type`, `credits`) VALUES
(1, 'Quản trị viên Vizo',   'admin@vizo.vn',    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin',   'pro',  999),
(2, 'Thầy Nguyễn Văn An',   'gv.an@vizo.vn',    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'teacher', 'pro',  50),
(3, 'Cô Trần Thị Bình',     'gv.binh@vizo.vn',  '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'teacher', 'free', 0),
(4, 'Lê Minh Cường',        'sv.cuong@vizo.vn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 'free', 0),
(5, 'Phạm Hoàng Dũng',      'sv.dung@vizo.vn',  '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 'free', 0);

-- ---------------------------------------------------------------------
-- 2. BẢNG EXAMS
-- ---------------------------------------------------------------------
INSERT INTO `exams` (`exam_id`, `user_id`, `exam_code`, `title`, `duration_minutes`, `max_violations`, `is_published`) VALUES
(1, 2, 'VIZO-PHP01',    'Kiểm tra Kiến thức PHP 8 OOP & MySQL InnoDB', 15, 3, 1),
(2, 2, 'VIZO-DRAFT01',  'Đề thi Nháp - Chưa mở cho thí sinh',          30, 3, 0),
(3, 3, 'VIZO-NOCREDIT', 'Đề thi Test chặn vào phòng khi hết Credit',   15, 3, 1);

-- ---------------------------------------------------------------------
-- 3. BẢNG QUESTIONS
-- ---------------------------------------------------------------------
INSERT INTO `questions` (`question_id`, `exam_id`, `content`, `points`) VALUES
(1, 1, 'Cấu hình PDO nào bắt buộc tắt để ngăn chặn triệt để SQL Injection ở tầng Driver MySQL?', 2.00),
(2, 1, 'Storage Engine nào trong MySQL hỗ trợ Transaction (ACID) và ràng buộc Khóa ngoại (Foreign Key)?', 2.00),
(3, 1, 'Khi trả danh sách câu hỏi về trình duyệt bằng JSON API, cột nào tuyệt đối phải ẩn để chống lộ đáp án?', 2.00),
(4, 1, 'Ràng buộc nào trên bảng student_answers giúp cơ chế Auto-save ghi đè đáp án cũ thay vì tạo dòng trùng?', 2.00),
(5, 1, 'Hàm chuẩn nào trong PHP 8 dùng để kiểm tra mật khẩu người dùng nhập vào khớp với chuỗi Bcrypt trong CSDL?', 2.00);

-- ---------------------------------------------------------------------
-- 4. BẢNG QUESTION_OPTIONS
-- ---------------------------------------------------------------------
INSERT INTO `question_options` (`option_id`, `question_id`, `option_label`, `option_content`, `is_correct`) VALUES
(1,  1, 'A', 'PDO::ATTR_ERRMODE', 0),
(2,  1, 'B', 'PDO::ATTR_EMULATE_PREPARES', 1),
(3,  1, 'C', 'PDO::ATTR_DEFAULT_FETCH_MODE', 0),
(4,  1, 'D', 'PDO::ATTR_PERSISTENT', 0),
(5,  2, 'A', 'InnoDB', 1),
(6,  2, 'B', 'MyISAM', 0),
(7,  2, 'C', 'MEMORY', 0),
(8,  2, 'D', 'CSV', 0),
(9,  3, 'A', 'option_label', 0),
(10, 3, 'B', 'option_id', 0),
(11, 3, 'C', 'is_correct', 1),
(12, 3, 'D', 'points', 0),
(13, 4, 'A', 'DEFAULT NULL', 0),
(14, 4, 'B', 'ON DELETE CASCADE', 0),
(15, 4, 'C', 'AUTO_INCREMENT', 0),
(16, 4, 'D', 'UNIQUE KEY (attempt_id, question_id)', 1),
(17, 5, 'A', 'md5_verify()', 0),
(18, 5, 'B', 'password_verify()', 1),
(19, 5, 'C', 'password_hash()', 0),
(20, 5, 'D', 'hash_equals()', 0);

-- ---------------------------------------------------------------------
-- 5. BẢNG EXAM_ATTEMPTS
-- ---------------------------------------------------------------------
INSERT INTO `exam_attempts` (`attempt_id`, `exam_id`, `user_id`, `start_time`, `end_time`, `submitted_at`, `violation_count`, `status`, `score`) VALUES
(1, 1, 4, DATE_SUB(NOW(), INTERVAL 1 HOUR), DATE_SUB(NOW(), INTERVAL 45 MINUTE), DATE_SUB(NOW(), INTERVAL 48 MINUTE), 0, 'submitted',   8.00),
(2, 1, 5, NOW(),                            DATE_ADD(NOW(), INTERVAL 15 MINUTE), NULL,                                1, 'in_progress', NULL);

-- ---------------------------------------------------------------------
-- 6. BẢNG STUDENT_ANSWERS
-- ---------------------------------------------------------------------
INSERT INTO `student_answers` (`attempt_id`, `question_id`, `option_id`) VALUES
(1, 1, 2),
(1, 2, 5),
(1, 3, 11),
(1, 4, 16),
(1, 5, 17),
(2, 1, 2),
(2, 2, 6);

-- ---------------------------------------------------------------------
-- 7. BẢNG CLASSES (Lớp học do Thầy An tạo)
-- ---------------------------------------------------------------------
INSERT INTO `classes` (`class_id`, `user_id`, `class_name`, `class_code`, `description`, `is_active`) VALUES
(1, 2, 'Lập trình Web PHP & MySQL - K24', 'CLS-PHP24', 'Lớp học thực hành xây dựng hệ thống Backend với PHP 8 và InnoDB.', 1),
(2, 2, 'Cấu trúc Dữ liệu & Giải thuật',   'CLS-DSA24', 'Lớp lưu trữ (đã đóng) dùng để test trạng thái is_active = 0.',      0);

-- ---------------------------------------------------------------------
-- 8. BẢNG CLASS_MEMBERS (SV Cường & SV Dũng tham gia lớp 1)
-- ---------------------------------------------------------------------
INSERT INTO `class_members` (`class_member_id`, `class_id`, `user_id`, `status`) VALUES
(1, 1, 4, 'active'),
(2, 1, 5, 'active');

-- ---------------------------------------------------------------------
-- 9. BẢNG CLASS_EXAMS (Giao đề thi số 1 cho lớp số 1)
-- ---------------------------------------------------------------------
INSERT INTO `class_exams` (`class_exam_id`, `class_id`, `exam_id`, `open_time`, `close_time`) VALUES
(1, 1, 1, DATE_SUB(NOW(), INTERVAL 2 HOUR), DATE_ADD(NOW(), INTERVAL 2 DAY));