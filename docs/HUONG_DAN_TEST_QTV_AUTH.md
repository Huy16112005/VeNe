# VéNè — Kiểm thử QTV + Auth chung

## Thay đổi trong nhánh `qtv-auth-tich-hop`
Nhánh này được tạo từ `ntg-01-kham-pha` (đã chứa code NTG và BTC); không thay đổi bảng SQL gốc.

- `public/auth/dang-nhap.php`: đăng nhập chung, dựa vào `taikhoandangnhap.VaiTro`.
- `public/auth/dang-xuat.php`: đăng xuất chung, POST + CSRF.
- `public/auth/dang-ky.php`: dẫn về trang đăng ký NTG hiện tại.
- `app/core/AuthService.php`: phân quyền/phiên đăng nhập cho 3 vai trò.
- `app/core/AdminService.php`: nghiệp vụ quản trị tài khoản, loại sự kiện và thống kê.
- `public/qtv/tong-quan.php`: dashboard theo Figma QTV-01.
- `public/qtv/quan-ly-tai-khoan.php`: xem, tìm, tạo tài khoản + profile, đổi mật khẩu, xóa khi không vướng FK.
- `public/qtv/quan-ly-loai-su-kien.php`: thêm/sửa/xóa danh mục, không xóa khi có sự kiện sử dụng.
- `public/qtv/thong-ke.php`: báo cáo theo ngày, BTC, danh mục.
- `database/tao-quan-tri-vien.php`: script CLI tạo QTV lần đầu. **Không có mật khẩu hardcode**.

## Chạy trên XAMPP Mac

1. Backup database `ql-su-kien` bằng phpMyAdmin → Export.
2. Mở terminal tại `/Applications/XAMPP/xamppfiles/htdocs/VeNe`:
   ```sh
   git status
   git fetch origin
   git switch -c qtv-auth-tich-hop --track origin/qtv-auth-tich-hop
   ```
   Nếu bạn đã đứng trên nhánh này, chỉ chạy `git pull origin qtv-auth-tich-hop`.
3. Kiểm tra cú pháp:
   ```sh
   find app public database -type f -name '*.php' -exec /Applications/XAMPP/xamppfiles/bin/php -l {} \;
   ```
   Chỉ tiếp tục nếu không có lỗi cú pháp.
4. **Chạy script tạo QTV lần đầu** (không cần import SQL mới):
   ```sh
   /Applications/XAMPP/xamppfiles/bin/php database/tao-quan-tri-vien.php
   ```
   Điền tên đăng nhập QTV (ví dụ `qtv_admin`) và mật khẩu riêng mạnh, tối thiểu 8 ký tự. Đừng gửi mật khẩu cho ChatGPT.
5. Truy cập:
   - Đăng nhập chung: `http://localhost/VeNe/public/auth/dang-nhap.php`
   - QTV tổng quan: `http://localhost/VeNe/public/qtv/tong-quan.php`
   - Quản lý tài khoản: `http://localhost/VeNe/public/qtv/quan-ly-tai-khoan.php`
   - Quản lý loại sự kiện: `http://localhost/VeNe/public/qtv/quan-ly-loai-su-kien.php`
   - Thống kê: `http://localhost/VeNe/public/qtv/thong-ke.php`

## Kịch bản kiểm thử cốt lõi

- Đăng nhập BTC test bằng tài khoản `btc_test`: phải chuyển tới `btc/tong-quan.php`; check-in vẫn hoạt động.
- Đăng nhập NTG test bằng `ntg_demo`: phải chuyển tới `ntg/kham-pha-su-kien.php`; xem vé và đặt vé miễn phí vẫn hoạt động.
- Đăng nhập QTV vừa tạo: phải chuyển tới `qtv/tong-quan.php`.
- QTV tạo tài khoản BTC mới và 1 NTG mới, kiểm tra tạo cả hồ sơ tương ứng.
- QTV thêm loại sự kiện và kiểm tra danh mục có thể được BTC chọn.
- QTV thử xóa loại sự kiện đã được sử dụng: phải từ chối.
- QTV thử xóa người tham gia đã đặt vé: phải từ chối.
- NTG/BTC không được xem trực tiếp các URL `qtv/*.php`: phải trả 403.
- Đăng xuất phải kết thúc phiên, không cho xem lại trang QTV khi tải mới.

## Lưu ý
- **Không nhập lại `ql-su-kien.sql`**: bảng và dữ liệu hiện có dùng được, không cần migration.
- Đặt mật khẩu QTV mạnh và bảo vệ quyền truy cập máy.
- Trình quản trị hiện chưa có trạng thái khóa/mở khóa tài khoản vì bảng `taikhoandangnhap` không có cột trạng thái. Không tự ý đổi schema gốc.
- Biểu đồ tổng quan theo QTV-01 trong Figma; màn quản lý tài khoản/danh mục và thống kê dùng cùng phong cách sidebar vì Figma chỉ có frame QTV-01.
- **VNPay vẫn chờ thông tin Sandbox**, không bị sửa trong nhánh này.
- Trước khi merge `qtv-auth-tich-hop` vào `main`, phải hợp nhất BTC/NTG theo thứ tự và kiểm tra thực tế trên XAMPP.
