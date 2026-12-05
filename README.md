# Vizo — Hệ thống Khảo thí & Đánh giá Năng lực Trực tuyến
![VIZO](./vizo-banner.gif)

Nền tảng khảo thí trực tuyến theo mô hình B2B SaaS giúp các trung tâm đào tạo, trường học và bộ phận tuyển dụng (HR) tổ chức thi trắc nghiệm quy mô lớn, tự động hóa khâu nhập đề từ file Word, giám sát chống gian lận theo thời gian thực và phân tích phổ điểm tự động.

### Tóm tắt

**Vizo** là hệ thống web khảo thí và đánh giá năng lực trực tuyến được xây dựng trên nền tảng **PHP 8.2+ (PDO), MySQL 8.0+ hoặc MariaDB 10.4+ (InnoDB), JavaScript** kết hợp cùng các tiến trình tự động hóa bằng **Python 3.12**. Hệ thống giải quyết trọn vẹn quy trình khảo thí từ khâu bóc tách ngân hàng câu hỏi tự động, trộn đề ngẫu nhiên, lưu bài làm tức thì (Auto-save) cho đến xuất báo cáo thống kê và chứng chỉ.

### Mục tiêu

Các trung tâm ngoại ngữ, giảng viên tự do và doanh nghiệp vừa và nhỏ thường tốn nhiều thời gian nhập tay từng câu hỏi lên web, đồng thời gặp rủi ro sập hệ thống khi hàng trăm thí sinh nộp bài cùng lúc hoặc gian lận chuyển tab tra cứu tài liệu. Dự án này ra đời nhằm cung cấp một giải pháp Micro-SaaS gọn nhẹ, chi phí hạ tầng thấp nhưng đảm bảo khả năng chịu tải đồng thời và kiểm soát gian lận chặt chẽ.

## Những người tham gia
| MSSV | Họ và Tên | Vai trò |
| :--- | :--- | :--- |
| N25DTCN203 | Bùi Ngọc Thái | Backend |
| N25DTCN194 | Trang Thanh Phong | Frontend |

## Draft 0.2 — nền tảng dữ liệu và TSK-04–07

Website dùng PHP MVC/PDO với database thật. Giao diện TSK-04–07 gồm sảnh học sinh/giáo viên, đăng nhập/đăng ký, phòng chờ, phòng thi hai cột và Chart.js/DataTables. Hai mốc nền tảng **M1/M2** bổ sung OpenAPI thực thi được, migration giữ dữ liệu, lần giao có mã phòng riêng và phiên bản đề cố định. Các mục tiêu rộng hơn trong phần giới thiệu là định hướng, không phải toàn bộ tính năng đã có.

Đọc [lộ trình và tiêu chí nghiệm thu](docs/ROADMAP.md) trước khi đánh dấu nhiệm vụ hoàn thành. [Kiến trúc dữ liệu](docs/INTEGRATION.md), [hợp đồng HTTP](contracts/openapi.json), [hướng dẫn API](docs/API.md) và [kết quả kiểm tra](docs/REVIEW.md) cùng mô tả bản này.

### Cài mới trên XAMPP/PHP CLI

Yêu cầu PHP 8.2+ với pdo_mysql; MariaDB 10.4+ hoặc MySQL 8.0+; Python 3.12. Node chỉ cần cho kiểm thử/cập nhật vendor. Font và thư viện giao diện đã được lưu trong public/assets, không cần CDN.

1. Bật database. Sao chép .env.example thành .env và chỉnh DB_HOST/PORT/USER/PASS/NAME. APP_ENV=local chỉ dùng ở máy phát triển.
2. Trên một DB mới, rỗng, cài dependencies và tạo dữ liệu mẫu rõ ràng:

   ```bash
   python -m pip install -r database/requirements.txt
   python database/setup_db.py --seed
   python database/setup_db.py --status
   ```

   Nếu không cần dữ liệu mẫu, bỏ --seed. Lệnh mặc định chỉ nâng cấp, không DROP bảng và không reset dữ liệu. Seed bị từ chối trên DB đã nâng cấp hoặc có dữ liệu. Không nạp riêng seed.sql vào cấu trúc mới vì bước chuyển đổi phiên bản cần chạy qua Python.
3. Chạy PHP từ thư mục gốc:

   ```bash
   php -S 127.0.0.1:8080 -t public public/router.php
   ```

   Mở http://127.0.0.1:8080/. Windows có thể thay php bằng C:\xampp\php\php.exe.

Với Apache, trỏ DocumentRoot vào Vizo/public, bật mod_rewrite/AllowOverride và cho PHP ghi storage/. Nếu chạy dưới http://localhost/Vizo/public/, đặt APP_BASE_PATH=/Vizo/public. Không công khai thư mục gốc chứa cấu hình. Chưa xác nhận trực tiếp XAMPP Windows; xem lộ trình M5.

### Nâng cấp DB v1 đang có dữ liệu

Sao lưu, thử phục hồi và thử nâng cấp trên bản sao trước. Chọn cửa sổ bảo trì, dừng lưu lượng ghi và không nâng cấp giữa một kỳ thi. Sau đó chạy:

```bash
python database/setup_db.py
python database/setup_db.py --status
```

Không dùng --seed khi nâng cấp. Runner xác minh baseline, tiếp nhận lịch sử version 1 và áp dụng các thay đổi còn thiếu. Giữ mọi cột/hàng nghiệp vụ gốc; lượt cũ được đánh dấu legacy_unattributed, giữ điểm, không tự đoán lớp hoặc khẳng định đã biết đề lịch sử. Lượt mới có đầy đủ lần giao và phiên bản đề.

Migration có checksum và khóa chống hai runner chạy đồng thời. DDL của MySQL/MariaDB có thể tự commit; **không có cam kết rollback toàn bộ DDL**. Nếu migration lỗi, runner ghi failed và chặn chạy lại tự động. Người vận hành cần khôi phục bản sao lưu hoặc sửa có kiểm chứng từng bước, không xóa dòng lịch sử rồi thử lại mù quáng. Đổi checksum của migration đã triển khai cũng bị từ chối.

Cấu trúc chuẩn nằm trong database/migrations/. schema.sql là bản SQL tham khảo sinh tự động bằng `python database/migrate.py --write-snapshot`; không chỉnh hoặc dùng nó thay runner. Kiểm tra drift bằng --check-snapshot.

### Dữ liệu thử

Tài khoản seed chỉ dùng ở môi trường phát triển; mật khẩu chung là password:

| Vai trò | Email | Luồng thử |
| --- | --- | --- |
| Giáo viên | gv.an@vizo.vn | Dashboard, tạo lớp/đề, giao lại cùng đề cho lớp |
| Học sinh | sv.cuong@vizo.vn | Mã lớp CLS-PHP24, phòng VIZO-PHP01 trên seed đơn giản |
| Học sinh | sv.dung@vizo.vn | Xem lịch sử chưa xác minh từ seed trước phiên bản mới |

Phòng mới có mã ROOM-… riêng cho lần giao; không lấy mã đề thay mã phòng. Cả học sinh/giáo viên tự đăng ký, admin không tự đăng ký. Tài khoản mới dùng mặc định SQL: Free, 20 credit. Lượt thi mới dùng một credit của giáo viên sở hữu đề; tiếp tục cùng lượt không trừ thêm. Phổ điểm tính mọi lượt đã nộp có điểm, mỗi lượt một lần; điểm null được cảnh báo riêng.

### Kiểm tra và tác vụ nền

```bash
python -m pip install -r tests/requirements.txt
node --test tests/answers.test.cjs
python database/migrate.py --check-snapshot
python tests/validate_contract.py
```

Integration cần DB thử riêng, APP_ENV=local, DB_NAME=vizo_ui_test và DB_USER có quyền tạo/xóa các DB fixture *_test. Chạy:

```bash
node scripts/test-integration.mjs --reset-test-database
```

Lệnh trên chỉ chấp nhận DB thử được chỉ định, dựng seed sạch, kiểm tra nâng cấp trên vizo_upgrade_test, chạy PHP server rồi kiểm API/contract. Nó reset dữ liệu thử; tuyệt đối không dùng cấu hình DB vận hành. PHP_BINARY/PYTHON_BINARY/TEST_PORT cho phép chọn runtime và cổng. CI ở .github/workflows/verify.yml chạy PHP 8.2 với MariaDB 10.4 và MySQL 8.0; trạng thái run thực tế trên PR là bằng chứng, không coi chỉ có file YAML là CI đã đạt.

Để hoàn tất lượt hết hạn khi không có người mở trang, cấu hình cron hoặc Task Scheduler chạy định kỳ:

```bash
php scripts/expire-attempts.php --limit=100
```

CLI dùng cùng dịch vụ chấm điểm với API; không tự cài lịch trên máy người dùng. --limit là số lượt tối đa mỗi lần, cần chọn lịch/tần suất theo tải đã đo.

Khi cập nhật vendor: npm ci rồi npm run vendor. Khi triển khai thật: HTTPS, APP_ENV=production, tài khoản DB có quyền phù hợp, bỏ tài khoản mẫu, cấu hình thời gian host/DB, sao lưu và kiểm thử phục hồi. Các tính năng M3–M5 chưa triển khai được ghi rõ trong ROADMAP.md.
