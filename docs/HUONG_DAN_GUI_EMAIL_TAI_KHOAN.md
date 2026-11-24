# VéNè: Tự động tạo tài khoản và gửi thông tin đăng nhập qua email

## Chức năng

Tại **Quản trị viên → Tài khoản → Thêm tài khoản**, nhập vai trò và email người nhận.
- Nếu chọn Ban tổ chức: nhập thêm tên ban tổ chức và số điện thoại (không bắt buộc).
- Nếu chọn Quản trị viên: nhập email nhận thông tin đăng nhập.
- Hệ thống sinh tên đăng nhập dạng \`btc_<mã>\` hoặc \`qtv_<mã>\` và mật khẩu tạm thời ngẫu nhiên.
- Mật khẩu chỉ được lưu trong MySQL dưới dạng hash.
- Máy chủ SMTP gửi email gồm tên đăng nhập và mật khẩu tạm thời đến email được nhập.
- Nếu **SMTP bị lỗi / chưa cấu hình**, thao tác tạo tài khoản bị hủy (rollback) và hiển thị thông báo lỗi; hệ thống **không** báo tạo thành công.
- Nếu SMTP chấp nhận email, tài khoản được lưu. Việc SMTP chấp nhận email không đảm bảo email đã vào hộp thư đến (kiểm tra cả Spam/Thư rác).

**Lưu ý:** Tài khoản Quản trị viên trong schema hiện tại chưa có cột Email. Với vai trò Quản trị viên, email nhập khi tạo chỉ dùng để gửi thông tin đăng nhập, không được lưu trong bảng \`quantrivien\`.

## Cấu hình gửi email trên XAMPP

Mở file riêng tư \`app/config/local.php\` trong thư mục VéNè và thêm cấu hình \`smtp\` vào mảng \`return [...]\` hiện có (không xóa cấu hình kết nối MySQL hoặc SePay):

\`\`\`php
'smtp' => [
    'host' => 'smtp.gmail.com',
    'port' => 587,
    'encryption' => 'tls',
    'username' => 'email-gui-cua-ban@gmail.com',
    'password' => 'MAT_KHAU_UNG_DUNG_GMAIL',
    'from_email' => 'email-gui-cua-ban@gmail.com',
],
\`\`\`

Với Gmail, dùng **Mật khẩu ứng dụng (App Password)** trên tài khoản đã bật xác minh hai bước, không dùng mật khẩu đăng nhập Gmail thông thường. Một số loại tài khoản Google không hỗ trợ App Password; khi đó cần một nhà cung cấp SMTP khác.

Ngoài Gmail có thể dùng máy chủ SMTP riêng:
- Cổng 587: \`encryption='tls'\` (STARTTLS).
- Cổng 465: \`encryption='ssl'\`.
- \`from_email\` thường phải trùng địa chỉ người dùng SMTP hoặc được nhà cung cấp xác minh.

### Quy trình kiểm tra

1. Cập nhật code: \`git pull origin qtv-auth-tich-hop\`.
2. Cập nhật \`app/config/local.php\` trên máy cá nhân, không đưa file này lên GitHub.
3. Vào **Quản trị viên → Tài khoản**.
4. Tạo thử một tài khoản Ban tổ chức với **địa chỉ email thử nghiệm bạn kiểm soát**.
5. Nếu báo "Máy chủ email đã tiếp nhận ..." thì kiểm tra Inbox và Spam của địa chỉ người nhận.
6. Đăng nhập bằng tên đăng nhập và mật khẩu được gửi qua email; đổi mật khẩu trong **Tài khoản → Đổi mật khẩu** ngay sau khi đăng nhập.

### Nếu gặp lỗi

- **"Chưa cấu hình SMTP"**: kiểm tra lại phần \`smtp\` trong \`app/config/local.php\` và dấu phẩy.
- **"Máy chủ SMTP từ chối thao tác (mã 535)"**: sai tên đăng nhập hoặc App Password, hoặc nhà cung cấp không cho xác thực.
- **"Không kết nối được máy chủ SMTP"**: kiểm tra Internet, cổng 587/465, tường lửa và kết nối OpenSSL của PHP XAMPP.
- **"Không thiết lập được kết nối SMTP bảo mật TLS"**: kiểm tra chứng chỉ CA/OpenSSL của PHP.
- **Đã tiếp nhận nhưng chưa thấy thư**: xem Spam, trạng thái/tần suất giới hạn gửi của nhà cung cấp.

**Bảo mật:** Không dán App Password vào chat, ảnh chụp màn hình hoặc commit lên GitHub. Nên dùng email chỉ chứa liên kết thiết lập mật khẩu một lần thay vì gửi mật khẩu tạm qua email khi triển khai hệ thống thực tế.
