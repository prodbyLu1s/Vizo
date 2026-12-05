# Vizo — Hệ thống Khảo thí & Đánh giá Năng lực Trực tuyến
![VIZO](./vizo-banner.gif)

Nền tảng khảo thí trực tuyến theo mô hình B2B SaaS giúp các trung tâm đào tạo, trường học và bộ phận tuyển dụng (HR) tổ chức thi trắc nghiệm quy mô lớn, tự động hóa khâu nhập đề từ file Word, giám sát chống gian lận theo thời gian thực và phân tích phổ điểm tự động.

### Tóm tắt

**Vizo** là hệ thống web khảo thí và đánh giá năng lực trực tuyến được xây dựng trên nền tảng **PHP 8.2.12 (PDO), MySQL 15.1 (InnoDB), JavaScript** kết hợp cùng các tiến trình tự động hóa bằng **Python 3.12**. Hệ thống giải quyết trọn vẹn quy trình khảo thí từ khâu bóc tách ngân hàng câu hỏi tự động, trộn đề ngẫu nhiên, lưu bài làm tức thì (Auto-save) cho đến xuất báo cáo thống kê và chứng chỉ.

### Mục tiêu

Các trung tâm ngoại ngữ, giảng viên tự do và doanh nghiệp vừa và nhỏ thường tốn nhiều thời gian nhập tay từng câu hỏi lên web, đồng thời gặp rủi ro sập hệ thống khi hàng trăm thí sinh nộp bài cùng lúc hoặc gian lận chuyển tab tra cứu tài liệu. Dự án này ra đời nhằm cung cấp một giải pháp Micro-SaaS gọn nhẹ, chi phí hạ tầng thấp nhưng đảm bảo khả năng chịu tải đồng thời và kiểm soát gian lận chặt chẽ.

## Những người tham gia
| MSSV | Họ và Tên | Vai trò |
| :--- | :--- | :--- |
| N25DTCN203 | Bùi Ngọc Thái | Backend |
| N25DTCN194 | Trang Thanh Phong | Frontend |

## Bản triển khai TSK-04–TSK-07

Nhánh này bổ sung website PHP MVC/PDO chạy trên **schema SQL hiện có**. `database/schema.sql` và `database/seed.sql` được giữ nguyên; Python tiếp tục khởi tạo bảng và dữ liệu mẫu. Các mục tiêu trong phần giới thiệu ở trên là định hướng toàn dự án, không phải toàn bộ tính năng đã có trong bản này.

| Nhiệm vụ | Phần thực hiện |
| --- | --- |
| TSK-04 | HTML5, Bootstrap 5, header/footer chung, giao diện sáng/tối, responsive, phím Tab và giảm chuyển động |
| TSK-05 | Thi hai cột, câu hỏi một lựa chọn, điều hướng tiến trình, đồng hồ máy chủ, SweetAlert2 xác nhận nộp |
| TSK-06 | Đăng nhập, tự đăng ký học sinh/giáo viên, sảnh học sinh, mã phòng và phòng chờ |
| TSK-07 | Sảnh giáo viên, tạo lớp/đề/giao bài, Chart.js phổ điểm, DataTables tìm kiếm/sắp xếp/phân trang kết quả |

Các API PHP tối thiểu phục vụ bốn màn hình này được bổ sung vì kho mã gốc chưa có PHP/API. Phạm vi, hợp đồng JSON và các điểm cần thống nhất với nhóm backend nằm trong [docs/INTEGRATION.md](docs/INTEGRATION.md) và [docs/API.md](docs/API.md).

### Chạy với XAMPP hoặc PHP CLI

Yêu cầu: PHP **8.2+** với `pdo_mysql`, MySQL/MariaDB với InnoDB, Python và hai thư viện cho bộ khởi tạo: `mysql-connector-python`, `python-dotenv`. Các thư viện giao diện và font đã nằm trong `public/assets`, không cần CDN hoặc Node để chạy website.

1. Bật MySQL trong XAMPP. Sao chép `.env.example` thành `.env`, chỉnh `DB_HOST`, `DB_PORT`, `DB_USER`, `DB_PASS`, `DB_NAME` theo máy của bạn.
2. Chỉ trên **cơ sở dữ liệu phát triển có thể xóa**, chạy:

   ```bash
   python -m pip install mysql-connector-python python-dotenv
   python database/setup_db.py
   ```

   Bộ SQL hiện có **DROP bảng và đặt lại dữ liệu mẫu** mỗi lần chạy. Đây là lệnh khởi tạo/reset, không phải migration an toàn cho dữ liệu đang sử dụng. Đặt `DB_NAME` riêng nếu máy đã có dữ liệu cần giữ.
3. Từ thư mục gốc dự án, chạy:

   ```bash
   php -S 127.0.0.1:8080 -t public public/router.php
   ```

   Trên Windows có thể dùng `C:\xampp\php\php.exe` thay cho `php`. Mở `http://127.0.0.1:8080/`.

Với Apache, nên trỏ DocumentRoot vào `Vizo/public` và bật `mod_rewrite`/`AllowOverride`. Nếu dùng `http://localhost/Vizo/public/`, đặt `APP_BASE_PATH=/Vizo/public`; đường dẫn asset, API và cookie sẽ cùng tiền tố. Không trỏ máy chủ công khai vào thư mục gốc chứa cấu hình và SQL. `storage/` cần được PHP tạo/ghi bên ngoài thư mục public.

### Dữ liệu thử nghiệm

Các tài khoản sau đến từ `seed.sql`, chỉ dùng ở máy phát triển; mật khẩu chung là `password`:

| Vai trò | Email | Luồng thử |
| --- | --- | --- |
| Giáo viên | gv.an@vizo.vn | Xem lớp PHP K24, tiến trình, phổ điểm; tạo lớp/đề và giao bài |
| Học sinh | sv.cuong@vizo.vn | Phòng `VIZO-PHP01`, xem phòng chờ, bắt đầu lượt mới và nộp bài |
| Học sinh | sv.dung@vizo.vn | Tiếp tục lượt đang làm trong seed |

Mã lớp mẫu: `CLS-PHP24`. Mã lớp dùng tham gia lớp; mã phòng dùng mở đề đã giao. Cả giáo viên và học sinh đều được tự đăng ký. Tài khoản mới dùng mặc định SQL (gói Free, 20 credit); mỗi lượt thi mới trừ 1 credit của chủ đề, tiếp tục cùng lượt không trừ thêm. Giao diện quản trị admin chưa thuộc vòng này.

### Kiểm tra

```bash
node --test tests/answers.test.cjs
```

Để chạy `tests/api.mjs`, cấu hình PHP và script kiểm tra cùng trỏ vào **`DB_NAME=vizo_ui_test`**, khởi tạo schema/seed sạch trong DB đó, rồi chạy `node tests/api.mjs` với `TEST_BASE_URL` trỏ đến PHP server. Script cố ý từ chối tên DB khác; nó tạo dữ liệu thử và thay đổi deadline trong DB thử. `PHP_BINARY` cho phép chọn PHP của XAMPP. Không chạy kiểm thử API trên DB đang dùng.

Kết quả thực tế của vòng này: [docs/test-results.json](docs/test-results.json). Môi trường kiểm tra là PHP 8.4/MariaDB 11.8; chưa kiểm tra trực tiếp Apache/XAMPP Windows hay tải đồng thời lớn. [docs/REVIEW.md](docs/REVIEW.md) ghi các kiểm tra trình duyệt và giới hạn còn lại.

Khi cập nhật vendor: `npm ci` rồi `npm run vendor`. Khi đưa lên môi trường thật, dùng `APP_ENV=production`, HTTPS được cấu hình tại web server, tài khoản DB riêng và bỏ dữ liệu/tài khoản seed. Các API hiện tại là hợp đồng tích hợp đề xuất cho TSK-03, chưa thay thế quyết định của nhóm backend.
