# Tích hợp BTC từ VeNeHan.zip

Bản này giữ nguyên các file NTG/QTV trống từ dự án gốc và thêm code BTC của Hân.

- CSDL: giữ nguyên `database/ql-su-kien.sql`.
- Cấu hình riêng: sao chép `app/config/local.example.php` thành `app/config/local.php` và chỉnh XAMPP (file `local.php` không commit).
- Đăng nhập BTC hiện dùng tạm `public/auth/dang-nhap.php` do Hân viết. Cần thống nhất với thành viên Auth trước khi tích hợp QTV.
- Không tự chạy `database/du-lieu-kiem-thu.sql` trên dữ liệu chính.
- Bắt đầu tại `/VeNe/public/auth/dang-nhap.php` hoặc `/VeNe/public/btc/danh-sach-su-kien.php`.
- Thành phần jsQR kèm LICENSE; font tùy chỉnh không nằm trong bản bàn giao này, hệ thống dùng font dự phòng.
- Chưa xác nhận kiểm thử DB/HTTP thực tế trên XAMPP; chỉ kiểm tra cú pháp PHP.
