# Kết quả kiểm tra bản TSK-04–07

Ngày kiểm tra: 05/12/2026. Nền tảng thực thi: PHP 8.4.28, MariaDB 11.8.9; mã hướng tới PHP 8.2+ với PDO. Schema và seed được Python nạp vào cơ sở dữ liệu thử riêng. Không chạy bộ khởi tạo trên DB của người dùng.

## Kiểm tra tự động

- **23 kiểm tra API đạt**: đăng ký giáo viên với 20 credit mặc định, cấm tạo admin, CSRF, phân quyền học sinh/giáo viên/chủ đề, phòng chờ theo schema thật, ẩn khóa đáp án khi đang thi, tiếp tục chỉ trừ một credit, kiểm tra phương án thuộc câu hỏi, upsert duy nhất, chấm trọng số thang 10, nộp lại cùng kết quả, khóa sửa sau nộp, chặn đáp án sau hạn, tổng quan từ dữ liệu đã lưu, PDO xử lý dấu SQL như dữ liệu, giới hạn tên lớp, lớp/đề/giao bài/mã phòng liên kết, giáo viên không ghi đáp án thay học sinh, và vô hiệu phiên đăng nhập trước. Danh sách và thời gian thực thi: `test-results.json`.
- **5 kiểm tra hàng đợi đáp án đạt**: phục hồi đúng tài khoản/lượt, thay đổi trong khi một batch đang gửi, thử lại sau lỗi mạng, thông báo khi thiết bị không lưu được, và từ chối đáp án đến muộn.
- Toàn bộ file PHP ứng dụng qua `php -l`; JavaScript ứng dụng và hàng đợi qua `node --check`. `git diff --check` được dùng khi chuẩn bị commit.

## Kiểm tra trình duyệt

Website thật đã chạy từ PHP/PDO với dữ liệu seed trong DB cô lập. Kiểm tra trang chọn vai trò, đăng ký có cả hai vai trò, sảnh học sinh, phòng chờ, bắt đầu thi, chọn đáp án, tải lại vẫn giữ đáp án, xác nhận nộp và xem kết quả 2/10 từ một đáp án đúng trong 5 câu. Dashboard sau đó hiển thị hai lượt đã nộp trong hai khoảng điểm; bảng DataTables có dữ liệu, lọc/tìm kiếm, phân trang và nhãn tiếng Việt. Chế độ tối chuyển tiếp giữa các route.

Ảnh đánh giá gồm home, màn hình thi desktop và 390px, dashboard sáng/tối và dashboard 390px. Điện thoại được kiểm tra trong iframe 390px thực, bên trong viewport trình duyệt rộng hơn. Đã sửa tràn tên phương án dài và xác nhận ảnh sau sửa. Giới hạn nhập mã phòng được tăng lên 20 để phù hợp schema và mã máy chủ sinh dài 13 ký tự.

Đánh giá độc lập trả **disposition: ship** cho hợp đồng mở rộng giao diện và các ảnh được cung cấp. Nó không phải chứng nhận toàn bộ sản phẩm: màn hình đăng ký, phòng chờ, DataTables và overlay được đọc mã trong lượt đánh giá độc lập; luồng hoạt động của chúng được người triển khai kiểm tra qua trình duyệt. Không có approved comp/QUALITY BAR card riêng trong phạm vi mở rộng đã chỉ định. Đánh giá dùng hợp đồng thay thế vì môi trường không có bộ chọn reviewer đóng gói. Bộ phát hiện thiết kế tự động không chạy được do bootstrap bị từ chối; không có kết quả detector được khẳng định.

Tài liệu thiết kế đã đối chiếu lại palette, typography, bố cục, trạng thái lưu và quy tắc xuống dòng với mã. Giữ hệ thống hình ảnh Vizo đã được duyệt, không thay nhận diện và không xác nhận đồng bộ Figma trong nhánh này.

## Chưa được kiểm chứng

Chưa chạy trực tiếp Apache/XAMPP Windows, reverse proxy production, email/khôi phục mật khẩu, kiểm thử tải lớn hoặc xung đột nhiều tab/thiết bị. TSK-13/15 và các nhiệm vụ khác không được đánh dấu hoàn thành bởi bản này. Xem `INTEGRATION.md` trước khi mở rộng dữ liệu hoặc triển khai thật.

Bản HTML duyệt riêng cho phép đổi 9 màn hình, sáng/tối và độ rộng mobile. Nó chỉ hiển thị dữ liệu kiểm thử đã chụp, không gửi biểu mẫu hoặc kết nối DB; ứng dụng PHP trong mã nguồn mới thực hiện lưu dữ liệu thật.
