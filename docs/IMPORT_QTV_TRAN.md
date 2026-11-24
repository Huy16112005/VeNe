# Tích hợp QTV của thành viên Trân vào VéNè

## Nguyên tắc
Phần QTV (4 trang quản trị, service, header/sidebar, CSS/JS) lấy từ bản gốc `VeNeTran.zip` của thành viên phụ trách. Không sao chép đè `app/core/bootstrap.php`, `app/core/database.php`, `app/core/AuthService.php`, `app/config/local.php` hoặc các trang NTG/BTC. File `auth.php` của thành viên được nạp riêng trong QTV dưới tên `QtvTranAuth.php`.

Các trang QTV được đổi chỗ require sang `QtvTranBridge.php` để sử dụng phiên đăng nhập chung `$_SESSION['account_id']`. Thống kê đơn/vé đã hủy (`DA_HUY`) được loại khỏi các chỉ số đăng ký/tồn vé, nhưng hóa đơn và lịch sử vẫn được giữ.

## Tích hợp từ ZIP gốc
Ở thư mục dự án, khi đang ở nhánh `qtv-auth-tich-hop`:
```bash
python3 scripts/import-qtv-tran.py /duong/dan/VeNeTran.zip
find app/core public/qtv app/views/partials/qtv -name '*.php' -print0 | xargs -0 -n1 php -l
```
Lưu ý: công cụ nhập chỉ tạo hoặc thay thế các file QTV đã liệt kê; không tự thực hiện `git commit`/`git push` và không chỉnh sửa dữ liệu MySQL.

## Trước khi chạy trên XAMPP
- Sao lưu database `ql-su-kien`.
- Chạy một lần `database/migrations/002-order-reservation-expiry.sql` nếu chưa chạy.
- Kiểm tra giao diện các trang QTV, tạo/đổi mật khẩu tài khoản BTC/QTV, đăng nhập/đăng xuất chuyển vai trò, loại sự kiện, bảng thống kê.
- Chạy `scripts/kiem-tra-tich-hop.php` để kiểm tra CSDL chỉ đọc.

Không dùng nội dung `app/config/local.php` có trong ZIP vì có thể mang thông tin riêng của máy bạn khác.
