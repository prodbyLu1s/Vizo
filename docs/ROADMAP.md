# Lộ trình dữ liệu Vizo — bản Draft

Ngày cập nhật: 05/12/2026. Đây là lộ trình theo phụ thuộc và điều kiện nghiệm thu, không phải cam kết ngày hoàn thành. PR #6 tiếp tục ở Draft để duyệt nền tảng trước khi mở rộng tính năng.

| Mốc | Trạng thái trong Draft | Sản phẩm cụ thể | Điều kiện qua mốc |
| --- | --- | --- | --- |
| M1 — Một hợp đồng, một lịch sử cấu trúc | Đã triển khai, chờ duyệt | OpenAPI 0.2.0 điều khiển route/quyền/schema request; migration SQL + checksum + Python runner; snapshot SQL sinh tự động | Đặc tả hợp lệ; response HTTP khớp contract; nâng cấp v1 giữ mọi cột dữ liệu gốc; chạy lại không thay đổi dữ liệu |
| M2 — Đúng lần giao, đúng phiên bản đề | Đã triển khai, chờ duyệt | Mã phòng riêng; giao lại cùng đề; lượt mới gắn lần giao; phiên bản đề cố định; FK bảo vệ lịch sử; thống kê SQL chung | Hai lần giao không dùng chung lượt; sửa nguồn không đổi đề/đáp án/điểm của phiên bản cũ; lịch sử chưa xác minh không bị tự gán lớp |
| M3 — Đồng bộ ngoại tuyến và xung đột | Chưa triển khai | Revision máy chủ, operation_id/idempotency, hàng đợi IndexedDB, điều phối tab và màn hình giải quyết xung đột | Timeout sau khi server đã ghi không tạo tác dụng lặp; hai tab không ghi đè âm thầm; reload giữ thao tác chờ; hết hạn không nhận đáp án muộn |
| M4 — Worker và dữ liệu lớn | Đã có thống kê SQL chung và CLI hết hạn; phần mở rộng chưa triển khai | Import JSON tạm → kiểm tra PHP → giáo viên duyệt; export dùng cùng bộ lọc; phân trang server cho kết quả; nhật ký nghiệp vụ | Import chạy lại không nhân đôi; lỗi import không làm đề xuất bản dở; dashboard và báo cáo khớp; đo truy vấn và tải trên dữ liệu đại diện |
| M5 — Tương thích, thiết kế và phát hành | Đã cấu hình CI; phần xác nhận vận hành còn chờ | CI PHP 8.2 + MariaDB/MySQL, kiểm tra XAMPP Windows, tải, phục hồi backup; đối chiếu token/Figma | CI đạt; Windows được xác nhận; thử phục hồi thành công; tài nguyên/nhãn/trạng thái Figma khớp bản chạy; đáp ứng mục tiêu tải đã thống nhất |

## Duyệt M1 và M2 ngay trong bản này

1. Trên bản sao DB v1, ghi lại số hàng, điểm và mã định danh; sao lưu và thử khôi phục. Chạy `python database/setup_db.py` **không có `--seed`**. Kiểm tra `--status`, dữ liệu gốc và cờ `legacy_unattributed`.
2. Đăng nhập giáo viên mẫu, tạo đề và giao hai lần cho cùng lớp. Hai phòng có mã khác nhau. Học sinh thấy hai lần giao, có hai lịch sử riêng. Tiếp tục một lượt vẫn không bị trừ thêm credit.
3. Với dữ liệu kiểm thử, thay đổi nguồn câu hỏi rồi gọi API xuất bản phiên bản mới. Phòng/lượt cũ giữ phiên bản cũ; lần giao mới dùng phiên bản mới. Trình biên tập sửa đề trên UI chưa có trong mốc này.
4. Kiểm tra trang Kết quả chung: điểm cũ vẫn còn, lớp lịch sử không được đoán, phần xem lại đáp án lịch sử chưa xác minh bị ẩn. Mở kết quả từ một lần giao: chỉ hiện lượt thuộc lần giao đó.
5. Đối chiếu tổng lượt đã nộp và 5 khoảng phổ điểm. Mỗi lượt được tính một lần; số học sinh hoàn thành được tính duy nhất theo từng lần giao. Lượt cũ không rõ lớp vẫn nằm trong tổng lịch sử, có ghi chú rõ.

## Những quyết định cần chốt trước M3/M4

- Khi xung đột, nên chỉ cho một tab ghi bài và yêu cầu người dùng chủ động tiếp quản, thay vì tự ưu tiên bản đến sau. Đây là hướng đề xuất, chưa phải hành vi hiện tại.
- Tiếp tục giữ chính sách hiện có: học sinh được làm ngoại tuyến, nhưng chỉ đáp án máy chủ nhận trước deadline được tính. Thời gian thiết bị không dùng để chứng minh một đáp án đến muộn đã được chọn trước hạn.
- Xác định quy tắc học sinh gia nhập/rời lớp sau khi giao bài. Hiện mẫu số tiến trình là thành viên đang hoạt động; nếu cần báo cáo theo danh sách lúc giao, thêm danh sách người nhận có lịch sử ở mốc M4.
- Thống nhất số thí sinh đồng thời, độ dài đề, thời gian lưu bài chấp nhận được và cấu hình máy chủ mục tiêu trước khi đặt tiêu chí tải. Chưa có số liệu tải để khẳng định khả năng chịu tải.

## Quy tắc phát hành

Mỗi mốc có mã, contract, migration, kiểm thử và tài liệu đi cùng một thay đổi. Không gộp M3/M4/M5 vào trạng thái “hoàn thành” chỉ vì đã có bảng dữ liệu hoặc một bản demo. CI cấu hình không tự chứng minh XAMPP Windows, production hoặc đồng bộ Figma. Không dùng demo/seed làm dữ liệu vận hành.
