# Kiểm tra Draft 0.2 — M1/M2

Bản mở rộng dựa trên commit 553d6240c4b1fa9972dfe8e5f022ffea463564ed của PR #6. Kết quả thực thi mới nhất nằm trong test-results.json; không lấy số kiểm tra của bản TSK-04–07 cũ làm kết quả của bản này.

## Phạm vi đã kiểm tra tự động

- API: định tuyến/quyền từ contract, đăng nhập/đăng ký, CSRF, phân quyền, dữ liệu seed, mã phòng, một credit cho cùng lượt, đáp án, deadline và phiên đăng nhập.
- M1/M2: encoding snapshot chung Python/PHP; giữ điểm legacy, không đoán lớp; xuất bản nội dung thay đổi thành version mới; xuất bản lại cùng nội dung dùng lại version; thay nguồn không đổi lượt cũ; chấm khóa đáp án/trọng số đã ghim; giao lại đề với phòng/lượt riêng; FK chặn xóa định danh và đổi version của lần giao đã dùng; thống kê theo đúng lần giao.
- Mọi response HTTP được ghi trong lượt API test đều được đối chiếu OpenAPI/JSON Schema, không chỉ kiểm cú pháp file đặc tả. Transcript chỉ truyền qua stdin và không lưu vào repository vì có thể chứa CSRF.
- Migration: cài rỗng, seed tường minh, tiếp nhận v1, giữ nguyên mọi cột/hàng gốc, chạy lại không đổi dữ liệu, nhiều lần giao không đoán nguồn, từ chối schema lạ, seed không ghi đè, reset production bị chặn, checksum drift, DDL lỗi bị ghi failed/chặn replay, FK bảo vệ dữ liệu; status không tạo DB hoặc tiếp nhận baseline ngầm.
- Tác vụ hết hạn được gọi qua CLI và cùng dịch vụ chấm điểm với API; không cần truy cập lượt từ trình duyệt.
- Hàng đợi localStorage cũ vẫn có 5 kiểm tra đã đạt trong phạm vi cùng tab; không suy ra rằng M3 đa tab đã hoàn thành.

**Kết quả:** 42 kiểm tra API, 65 response thực tế khớp OpenAPI, 13 kiểm tra migration và 5 kiểm tra hàng đợi cùng tab đều đạt.

Runtime tại môi trường phát triển: PHP 8.4/MariaDB 11.8. Cấu hình CI bổ sung PHP 8.2 với MariaDB 10.4/MySQL 8.0; chỉ trạng thái run thực tế trong GitHub mới xác nhận kết quả của matrix này. Chưa xác nhận XAMPP Windows, tải lớn hoặc production.

CI đầu tiên đã phát hiện việc kiểm tra hash trên chuỗi JSON thô không tương thích với MySQL. Đã sửa bằng thứ tự serialization cố định của snapshot schema 1, giữ nguyên các hash và migration đã phát hành; khác biệt whitespace/thứ tự object không làm lỗi đề, nhưng thay đổi nội dung vẫn bị từ chối trước khi tạo lượt hoặc trừ credit. Hai trường hợp hồi quy được thêm vào kiểm tra API. Xem trạng thái CI của commit mới nhất trên PR để xác nhận lại cả hai engine.

## Phạm vi giao diện

Giữ palette, font, layout và họa tiết đã được duyệt. Các thay đổi giao diện chỉ phục vụ dữ liệu: version trong phòng chờ/lượt thi; tiến trình và đường dẫn kết quả theo lần giao; số liệu phổ điểm từ PHP; nhãn/cảnh báo lịch sử chưa xác minh và ẩn review không có bằng chứng. Kiểm tra trình duyệt với PHP/PDO thật: sảnh học sinh không đếm lượt legacy vào lần giao; phòng chờ/lượt mới hiển thị phiên bản; chọn một đáp án, đồng bộ và nộp được 2/10; kết quả lịch sử giữ 8/10, có cảnh báo và không dựng lại đáp án; dashboard đếm 1/2 thành viên cho lần giao, phổ điểm tính cả 5 lượt đã nộp và ghi rõ 4 lượt legacy; liên kết kết quả của lần giao chỉ trả một lượt đúng nguồn. Đã xem desktop sáng/tối và iframe 390px; ảnh mobile là vùng kiểm thử 390px nằm bên trái canvas rộng, không phải ảnh thiết bị thật. Một câu mô tả cách chấm trong kết quả legacy đã được sửa sau kiểm tra để không khẳng định lại lịch sử chưa xác minh.

![Dashboard với tiến trình theo lần giao và phổ điểm chung](review/m1m2-dashboard.jpg)

Ảnh chụp từ bản PHP/PDO cục bộ với dữ liệu seed minh họa, không phải dữ liệu học sinh thật. Ảnh là viewport desktop, không khẳng định đã chụp toàn trang.

Đánh giá giao diện độc lập trả `ship` trong phạm vi bốn ảnh cung cấp và mã nguồn được lấy mẫu. Bản chụp cho thấy bố cục sáng/tối, nội dung trong khung 390px và giới hạn lịch sử; không suy ra mọi route/trạng thái đều đã được chụp. Vai trò rà soát được chạy trong ngữ cảnh riêng theo hợp đồng đánh giá do môi trường không có bộ chọn agent chuyên biệt. Bộ phát hiện thiết kế tự động không chạy vì bootstrap đã bị cơ chế phê duyệt tự động từ chối; đánh giá này dựa trên ảnh và mã nguồn.

Đối chiếu tài liệu thiết kế sau cùng không phát hiện sai lệch cần sửa trong phần mở rộng này. DESIGN.md và .impeccable/design.json được giữ nguyên; màu, font, quy tắc theme/focus và cách báo lưu bài tiếp tục theo hệ thống đã duyệt.

## Giới hạn còn lại

M3 chưa có IndexedDB/revision/idempotency/xử lý xung đột. M4 chưa có import/export, audit log hoặc server-side pagination. M5 chưa xác nhận Figma/tải/Windows/backup vận hành. Trình sửa nguồn đề trên UI và API quản lý lưu trữ chưa được bổ sung. Xem ROADMAP.md thay vì coi dữ liệu nền đã đủ là toàn bộ tính năng đã hoàn thành.
