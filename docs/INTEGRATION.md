# Kiến trúc và tích hợp dữ liệu — Draft 0.2.0

Stack giữ nguyên PHP MVC/PDO + MySQL/MariaDB, SQL và Python, HTML5/Bootstrap/Vanilla JS. Nền tảng hiện gồm hai mốc M1/M2 của `ROADMAP.md`. TSK-04–07 giữ giao diện đã duyệt; hợp đồng TSK-03 có bản thực thi để nhóm review, chưa coi việc tạo file đặc tả là phê duyệt nghiệp vụ của nhóm.

## Nguồn chuẩn và trách nhiệm

| Nội dung | Nguồn chuẩn |
| --- | --- |
| Dữ liệu vận hành | DB của môi trường đang chạy |
| Cấu trúc DB | `database/migrations/*.sql`, phiên bản/checksum trong `schema_migrations` |
| SQL tham khảo cho DB mới | `database/schema.sql`, sinh bằng `migrate.py --write-snapshot`; không chỉnh độc lập |
| Hợp đồng HTTP | `contracts/openapi.json`; cùng mô tả route, vai trò và schema đầu vào |
| Phiên bản đề và chấm điểm | `ExamVersions` và `Assessment`; API và CLI hết hạn gọi cùng dịch vụ |
| Chỉ số tổng quan | `Reporting`; SQL đếm từ lượt đã lưu, giao diện chỉ trình bày |
| Nhận diện | Giữ nguyên DESIGN.md và bộ token hiện có; không tạo một bảng màu riêng |

Python chạy migration ở bước cài đặt/nâng cấp, không chạy DDL khi mở website. Worker import/export là mốc M4; chưa có worker tự ghi vào bảng nghiệp vụ. PHP giữ quyết định về quyền sở hữu, credit, thời gian và chấm điểm. Node chỉ phục vụ kiểm thử/vendor, không phải runtime bắt buộc của website.

## Quan hệ dữ liệu mới

- `exams` giữ định danh đề và nguồn soạn thảo trong `questions`/`question_options`.
- `exam_versions` lưu một snapshot JSON có phiên bản, tiêu đề, thời lượng, câu hỏi, phương án, trọng số và khóa đáp án. Hash kiểm tra tính toàn vẹn sau khi giải mã và serialize theo thứ tự cố định của snapshot schema 1; không hash chuỗi JSON thô do DB trả về. Cùng nội dung dùng lại phiên bản. API không có thao tác sửa snapshot đã xuất bản.
- `exam_version_items` bảo vệ định danh câu hỏi/phương án bằng FK, kể cả trước khi có đáp án học sinh. Thay đổi nội dung nguồn không đổi snapshot; xóa định danh đã dùng bị chặn.
- `class_exams` ghim một `version_id`, có mã `room_code` riêng. Đã bỏ unique `(class_id,exam_id)` để một đề có thể được giao lại. Lần giao cũ không tự chuyển sang phiên bản mới.
- Lượt mới có `class_exam_id`, `version_id`, `attribution_status=linked`. FK ghép ngăn gán một lượt sang phiên bản không thuộc lần giao. Tiếp tục lượt được tìm theo học sinh + lần giao, không theo đề chung.
- Không cung cấp API xóa cứng đề/lớp. FK mới chặn xóa lịch sử đang được tham chiếu; UI quản lý lưu trữ sẽ được thiết kế ở mốc sau.

## Chuyển đổi lịch sử v1

Runner xác minh bảng, kiểu cột, khóa unique, quan hệ FK và mặc định credit của baseline trước khi tiếp nhận DB không có lịch sử migration. Không khẳng định bộ kiểm tra này nhận diện được mọi thay đổi cấu hình thủ công; các schema khác cần được review riêng.

Mọi cột và hàng nghiệp vụ gốc được giữ nguyên khi migration. Nội dung đề hiện tại được chụp làm phiên bản tại thời điểm nâng cấp. **Không có bằng chứng rằng đó chính là nội dung lúc một lượt cũ được làm**. Vì vậy, mọi lượt v1 đều giữ `class_exam_id=NULL`, có cờ `legacy_unattributed`, giữ điểm đã lưu và không hiện phần xem lại đáp án như lịch sử đã xác minh. Không tự gán lớp kể cả hiện chỉ có một lần giao.

Phòng v1 chỉ có một lần giao cho một đề giữ được mã đề cũ làm mã phòng. Nếu đề có nhiều lần giao, các phòng được cấp mã riêng; giáo viên cần chia sẻ lại mã. Không còn chọn tùy tiện lần giao đầu tiên khi nhập mã chung.

Lượt v1 còn `in_progress` giữ nguyên trạng thái/đáp án/deadline trong migration; sau nâng cấp, chấm theo nội dung được chụp lúc nâng cấp và vẫn gắn cảnh báo lịch sử chưa xác minh. Do đó cần nâng cấp trong cửa sổ bảo trì, không triển khai giữa một kỳ thi đang diễn ra. Điểm `submitted` cũ không được tự chấm lại.

## Hợp đồng và thống kê

HTTP datetime dùng ISO UTC có `Z`; giao diện dùng giờ Việt Nam. Thời điểm kiểm tra quyền làm bài/deadline lấy từ DB UTC. `server_now` phục vụ hiển thị lấy từ đồng hồ PHP; cần đồng bộ thời gian host/DB khi triển khai. Browser clock không quyết định nhận đáp án.

`score` là number hoặc null. ID/count là integer. Thành công/lỗi đều có `contract_version=0.2.0`. Runtime kiểm tra một tập con schema request được ghi rõ trong Contract.php; toàn bộ schema response được kiểm bằng JSON Schema trong integration tests. Đây không phải một bộ thực thi JSON Schema đầy đủ trong PHP.

Phổ điểm tính tất cả lượt `submitted` có điểm, mỗi lượt một lần. Lượt nộp chưa có điểm được đếm và cảnh báo riêng, không biến null thành 0. Các khoảng `[0,2)`, `[2,4)`, `[4,6)`, `[6,8)`, `[8,10]`. Lịch sử chưa rõ lớp vẫn góp vào tổng/phổ điểm và có nhãn riêng. Tiến trình của một lần giao đếm thành viên hiện tại có ít nhất một lượt nộp **đúng lần giao đó**; không kéo lượt cũ hoặc lượt của lớp khác vào.

Lượt thi dùng snapshot, không chạy một truy vấn phương án cho mỗi câu. Nguồn xuất bản lấy câu hỏi/phương án theo lô. Lưu đáp án dùng một upsert theo lô. Tổng quan không còn query số thứ tự cho từng dòng; dùng window function, bản Draft đặt tối thiểu MariaDB 10.4+ hoặc MySQL 8.0+. Kết quả hiện vẫn tải toàn bộ lịch sử cho DataTables; phân trang server và đo tải là M4, chưa khẳng định tối ưu cho dữ liệu lớn.

## Phạm vi còn lại

M3 chưa có revision, operation_id, IndexedDB hoặc giải quyết xung đột nhiều tab/thiết bị. Hàng đợi localStorage hiện có giữ nguyên phạm vi: cùng tab, theo tài khoản/lượt, lưu trạng thái thật, nhận đáp án trước deadline. M4 còn import/export và nhật ký; M5 còn kiểm chứng Windows, tải, phục hồi và Figma. Xem `ROADMAP.md` để không nhầm nền tảng đã triển khai với tính năng chưa xây dựng.

MySQL có thể chuẩn hóa khoảng trắng và sắp lại key của object JSON; tham khảo [tài liệu JSON chính thức](https://dev.mysql.com/doc/refman/8.0/en/json.html#json-normalization). Codec schema 1 giữ thứ tự key gốc của PHP/Python, thứ tự phần tử mảng và mọi thuộc tính để không bỏ qua dữ liệu khi xác minh. Không sửa checksum/backfill đã áp dụng để xử lý khác biệt định dạng.
