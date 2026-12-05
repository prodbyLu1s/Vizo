# Hợp đồng HTTP 0.2.0

Nguồn máy đọc được: `contracts/openapi.json` (OpenAPI 3.1.1). Tài liệu này giải thích luồng; tên trường, kiểu và giới hạn lấy từ đặc tả. Nhánh Draft cập nhật client/server cùng nhau; không coi đây là nâng cấp tương thích ngược của API 0.1.

## Quy ước

Đường dẫn tương đối với APP_BASE_PATH. Dùng cookie phiên cùng nguồn, HttpOnly/SameSite=Lax và Secure khi production. GET /api/session trả csrf; mọi POST phải gửi Content-Type: application/json và X-CSRF-Token. Token đổi sau login/register. JSON đầu vào phải là object; không chấp nhận array thay cho object rỗng.

Thành công có `{data, server_now, contract_version:"0.2.0"}`; lỗi có `{error:{code,message,...},server_now,contract_version}`. Thời gian là ISO UTC có Z; ID/count là integer, score là number/null. Không gửi user_id/credit để thay tài khoản hiện tại. Trường ngoài schema request bị từ chối.

Contract.php dùng đặc tả để chọn route, vai trò và kiểm tra tập con schema body: local ref, type, object/array, required, additionalProperties, enum, bounds và định dạng được ghi trong mã. Nó không thực thi toàn bộ JSON Schema; kiểm tra ngày lịch, quyền sở hữu và quan hệ nghiệp vụ nằm trong dịch vụ. Integration tests dùng JSON Schema đầy đủ để đối chiếu response thực tế.

## Endpoint

| Method/path | Quyền | Chức năng |
| --- | --- | --- |
| GET /api/session | Mọi người | user hoặc null, csrf |
| POST /api/register | Mọi người + CSRF | full_name/email/password/role; student hoặc teacher |
| POST /api/login | Mọi người + CSRF | email/password; trả phiên mới |
| POST /api/logout | Đăng nhập | Hủy phiên |
| GET /api/overview | Đăng nhập | classes/assignments/attempts/exams/statistics theo quyền |
| POST /api/classes | Giáo viên | name, description tùy chọn |
| POST /api/classes/join | Học sinh | code của lớp đang mở |
| POST /api/exams | Giáo viên | title/duration_minutes/questions; lưu nguồn và xuất bản phiên bản đầu |
| POST /api/exams/{id}/publish | Chủ đề | Body {}; đóng băng nguồn hiện tại thành phiên bản; cùng nội dung dùng lại version |
| POST /api/assignments | Chủ lớp và đề | class_id/exam_id/opens_at/closes_at; ghim phiên bản mới nhất, sinh mã phòng riêng |
| GET /api/room?code=... | Thành viên/chủ đề và lớp | Tìm đúng một lần giao từ mã phòng |
| GET /api/assignments/{id} | Thành viên/chủ đề và lớp | Phòng chờ với version và lịch sử đúng lần giao |
| POST /api/attempts | Học sinh | class_exam_id; tạo/tiếp tục lượt trong đúng lần giao |
| GET /api/attempts/{id} | Học sinh sở hữu/chủ đề | Nội dung phiên bản đã ghim, đáp án đã nhận và trạng thái |
| POST /api/attempts/{id}/answers | Học sinh sở hữu | answers:[{question_id,option_id}], không lặp question_id |
| POST /api/attempts/{id}/submit | Học sinh sở hữu | Body {}; chấm snapshot; nộp lại giữ cùng kết quả |

Đề mới gồm 1–200 câu, mỗi câu bốn options dạng string và correct là chỉ số 0–3. Trình soạn hiện dùng trọng số 1; phiên bản lưu được trọng số SQL của nguồn. Giao lại cùng đề cho cùng lớp được phép và tạo class_exam_id/room_code mới. Mã đề không tự tìm ra phòng mới.

## DTO lượt thi

Ngoài các trường cũ, attempt có class_exam_id (nullable cho v1), version_id, version_number, attribution_status, review_available và history_notice. exam.class_name là lớp thật nếu đã biết; không suy ra bằng danh sách thành viên hiện tại.

Ví dụ rút gọn một lượt mới:

```json
{
  "id": 3,
  "exam_id": 1,
  "class_exam_id": 1,
  "version_id": 1,
  "version_number": 1,
  "attribution_status": "linked",
  "status": "in_progress",
  "score": null,
  "review_available": false,
  "history_notice": null
}
```

Trong lúc thi, mọi phương án đều thiếu is_correct, kể cả giáo viên đọc lượt đang làm. Khi nộp lượt linked, review_available=true và trả khóa đáp án của đúng phiên bản. Với lượt v1, giữ điểm gốc nhưng review_available=false, không trả danh sách câu hỏi như một lịch sử đã được xác minh. Lượt legacy đang làm dùng nội dung chụp khi nâng cấp và có cảnh báo; cần tránh nâng cấp giữa kỳ thi.

## Thống kê

`statistics.histogram` là năm số đếm theo các khoảng `[0,2)`, `[2,4)`, `[4,6)`, `[6,8)`, `[8,10]`. `counting_policy=all_submitted_attempts`. submitted_count đếm mọi lượt nộp; scored_submitted_count/unscored_submitted_count phân biệt có/chưa có điểm. legacy_submitted_count là phần lịch sử chưa xác định lớp. Assignment summary có completed_count/member_count theo thành viên hiện tại và đúng lần giao.

## Lỗi cần xử lý

401 AUTH_REQUIRED; 403 FORBIDDEN; 419 CSRF; 422 VALIDATION/INVALID_ANSWER/INVALID_EXAM; 409 NOT_OPEN/CLOSED/NO_CREDITS/ATTEMPT_CLOSED; 429 RATE_LIMIT; 503 VERSION_MISSING/VERSION_INTEGRITY/VERSION_UNSUPPORTED. ATTEMPT_CLOSED có error.attempt để chuyển kết quả, không nhận đáp án muộn.

Chưa có revision hoặc operation_id. Body thêm những trường này hiện bị từ chối; giao thức M3 sẽ được thay đổi và kiểm thử cùng client, không đưa vào mô tả như đã hoàn thành. Xem ROADMAP.md.
