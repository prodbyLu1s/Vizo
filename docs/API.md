# API phục vụ TSK-04–07

Đường dẫn dưới đây tương đối với `APP_BASE_PATH` (mặc định rỗng). Cookie phiên cùng nguồn, HttpOnly, SameSite=Lax; Secure khi production. Mọi POST nhận `Content-Type: application/json` và `X-CSRF-Token` từ GET `/api/session`. Token thay sau login/register. Client không được tự chọn user_id để thay người đang đăng nhập.

Thành công: `{"data": ..., "server_now":"2026-12-05T08:00:00Z"}`. Lỗi: `{"error":{"code":"...","message":"..."},"server_now":"..."}`. Thời gian ví dụ là minh họa, không phải hạn thi cố định.

| Method/path | Quyền | JSON đầu vào / kết quả chính |
| --- | --- | --- |
| GET /api/session | Mọi người | `{user, csrf}`; user=null khi chưa đăng nhập |
| POST /api/register | Mọi người | `{full_name,email,password,role}`; role student/teacher; trả user và csrf mới |
| POST /api/login | Mọi người | `{email,password}`; trả user và csrf mới |
| POST /api/logout | Có CSRF | `{}`; hủy phiên |
| GET /api/overview | Đăng nhập | `{classes,assignments,attempts,exams,members}`, lọc quyền phía máy chủ |
| POST /api/classes | Giáo viên | `{name,description?}`; tạo lớp với mã máy chủ sinh |
| POST /api/classes/join | Học sinh | `{code}`; chỉ tham gia lớp đang hoạt động |
| POST /api/exams | Giáo viên | `{title,duration_minutes,questions:[{content,options:["A...","B...","C...","D..."],correct:0}]}`; correct là chỉ số 0–3; xuất bản đề |
| POST /api/assignments | Giáo viên | `{class_id,exam_id,opens_at?,closes_at?}`; ISO UTC hoặc null; phải sở hữu cả lớp và đề |
| GET /api/room?code=... | Thành viên/chủ đề | Phòng chờ từ mã đề; không đưa đáp án đúng |
| GET /api/assignments/{id} | Thành viên/chủ đề | Phòng chờ cho một lần giao cụ thể |
| POST /api/attempts | Học sinh | `{class_exam_id}`; tạo hoặc tiếp tục cùng lượt, trả attempt; 201 |
| GET /api/attempts/{id} | Học sinh sở hữu/chủ đề | Đọc lượt thi; lượt quá hạn được hoàn tất khi đọc |
| POST /api/attempts/{id}/answers | Học sinh sở hữu | `{answers:[{question_id,option_id}]}`; upsert rồi trả attempt mới nhất |
| POST /api/attempts/{id}/submit | Học sinh sở hữu | `{}`; chấm điểm trên máy chủ, gọi lại cùng kết quả |

Ví dụ response của attempt:

```json
{
  "data": {
    "id": 3,
    "user_id": 4,
    "exam_id": 1,
    "status": "in_progress",
    "started_at": "2026-12-05T08:00:00Z",
    "deadline_at": "2026-12-05T08:15:00Z",
    "submitted_at": null,
    "score": null,
    "attempt_number": 2,
    "exam": {
      "title": "Đề minh họa",
      "class_name": "Đề 1",
      "questions": [{"id": 1, "content": "1 + 1 = ?", "points": 1, "options": [{"id": 2, "content": "2", "option_label": "B"}]}]
    },
    "answers": [{"question_id": 1, "option_id": 2}]
  },
  "server_now": "2026-12-05T08:00:03Z"
}
```

Ví dụ rút gọn chỉ một phương án để mô tả DTO. `exam.class_name` trong DTO lượt là nhãn đề vì schema không lưu lần giao vào lượt. `is_correct` chỉ xuất hiện sau khi `status=submitted`, kể cả giáo viên đọc lượt đang làm cũng không nhận khóa đáp án từ endpoint này.

Các mã cần xử lý: 401 AUTH_REQUIRED, 403 FORBIDDEN, 419 CSRF, 422 VALIDATION/INVALID_ANSWER, 409 NOT_OPEN/CLOSED/NO_CREDITS/ALREADY_ASSIGNED/ATTEMPT_CLOSED, 429 RATE_LIMIT. `ATTEMPT_CLOSED` kèm `error.attempt` để client chuyển kết quả; không ghi đáp án đến muộn. Không có revision hay hợp đồng giải quyết xung đột nhiều tab ở phiên bản này.
