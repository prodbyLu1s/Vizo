# Phạm vi và tích hợp TSK-04–07

Đối chiếu bảng phân công công khai ngày 05/12/2026; bản TSV đọc được lưu tại `docs/task-allocation.tsv`. TSK-03 (hợp đồng API) vẫn đang thực hiện. Website dùng đúng PHP 8 MVC + PDO + MySQL/MariaDB, HTML5/Bootstrap 5, Vanilla JS, SweetAlert2, Chart.js và DataTables; không đưa Prisma hoặc Passport vào dự án.

## Nguồn dữ liệu

`schema.sql`/`seed.sql` là nguồn chuẩn. Python thực thi hai file này, chấp nhận `DB_NAME`, đặt timezone UTC và trả mã thoát khác 0 khi thất bại. Không có migration thay thế, không sửa hai file SQL. Cả PHP và Python dùng `DB_PASS`; `DB_PASSWORD` vẫn được đọc để tương thích cấu hình cũ.

| Giao diện/API view model | Cột SQL thật |
| --- | --- |
| user.id, mật khẩu | users.user_id, users.password |
| class.id/name/code | classes.class_id/class_name/class_code |
| assignment.id, opens_at/closes_at | class_exams.class_exam_id, open_time/close_time |
| room_code | exams.exam_code |
| question.id/content/points | questions.question_id/content/points |
| option.id/content | question_options.option_id/option_content |
| attempt.id, started_at/deadline_at | exam_attempts.attempt_id, start_time/end_time |
| answers | student_answers, khóa duy nhất (attempt_id, question_id) |

API chuyển datetime sang ISO 8601 UTC với `Z`. Trình duyệt hiển thị giờ Việt Nam; trường giao bài được diễn giải GMT+7. Deadline lấy thời gian bắt đầu cộng thời lượng, chặn ở giờ đóng phòng nếu có. Việc chấm tự động xảy ra khi lượt hết hạn được truy cập/đọc tổng quan; chưa có tác vụ nền riêng.

## Các quyết định đã chốt

- Học sinh và giáo viên tự đăng ký theo vai trò. Không được tự tạo admin hoặc tự gán credit qua JSON. Phiên mới thay phiên trước qua `active_session_id` của SQL hiện có.
- Phổ điểm lấy **tất cả lượt có `status=submitted`**, mỗi lượt một lần. Các khoảng là `[0,2)`, `[2,4)`, `[4,6)`, `[6,8)`, `[8,10]`; không tính lượt đang làm/khóa.
- Số “Đã nộp” của lớp = thành viên hiện tại có ít nhất một lượt nộp cho đề / tổng thành viên hiện tại. Một học sinh nhiều lượt vẫn chỉ được tính một lần ở chỉ số tiến trình lớp.
- Điểm có trọng số `questions.points`, quy về thang 10. Câu bỏ trống được 0; đề mới trong trình soạn hiện dùng trọng số 1/câu. Sau khi nộp, điểm và đáp án đúng được xem lại.
- Lần đầu vào dùng sáng; lựa chọn sáng/tối/theo thiết bị, tăng cỡ chữ và giảm chuyển động lưu ở trình duyệt và áp dụng mọi route. Footer/copyright dùng chung.

## Những giới hạn cần giữ rõ khi tích hợp

Schema chưa có `exam_attempts.class_exam_id`, nên kết quả thống kê **theo đề**, không khẳng định gắn duy nhất một lần giao cho lớp. Một người ở nhiều lớp dùng cùng đề vẫn dùng lịch sử lượt của đề đó. Mã phòng cũng là mã đề; nhập mã chọn lần giao đầu tiên mà người dùng được phép truy cập. Với nhiều lịch giao khác nhau cho cùng đề, dùng liên kết phòng chờ từ sảnh để chọn chính xác lớp.

Schema chưa có snapshot câu hỏi/đáp án, revision, giới hạn số lượt, môn học riêng hoặc chính sách công bố. Giao diện không đưa ra các cấu hình này. Đề mới được xuất bản, sau đó giao cho lớp; chưa có sửa/xóa đề, trình duyệt ngân hàng câu hỏi, quản lý thành viên bị chờ/loại, import Word, giám sát chống gian lận, thanh toán hoặc khôi phục mật khẩu.

Lưu tạm dùng localStorage theo tài khoản/lượt. Cùng tab tuần tự hóa các batch; mất mạng giữ đáp án chờ đồng bộ. Nếu lưu cục bộ thất bại thì báo rõ. Chỉ dữ liệu đến máy chủ **trước deadline** được nhận. Chưa có xử lý xung đột nhiều tab/thiết bị hay hàng đợi offline đầy đủ của TSK-13; dùng một tab mỗi lượt. Không có mã hóa cache theo người dùng: với thiết bị dùng chung, cần quy trình xóa dữ liệu sau khi đã đồng bộ.

Đây là bản tích hợp để duyệt bốn nhiệm vụ giao diện cùng API tối thiểu. Chưa chứng minh khả năng chịu tải lớn, chấm đồng thời hàng trăm lượt hoặc vận hành production. Nhóm backend cần thống nhất hợp đồng API TSK-03 và các tính năng ngoài phạm vi trước khi mở rộng. Figma không được sửa hoặc xác nhận đồng bộ trong nhánh mã này.
