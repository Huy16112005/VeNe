# Hướng dẫn kiểm thử phân hệ NTG VéNè

> Nhánh thử nghiệm: `ntg-01-kham-pha`. Đây là bản tích hợp phát triển, không phải bản thanh toán production.

## 1. Lấy code mới từ GitHub
Đang đứng tại `/Applications/XAMPP/xamppfiles/htdocs/VeNe` và đúng nhánh:
```bash
git status
git branch --show-current
git pull origin ntg-01-kham-pha
```
Đừng merge vào main khi chưa kiểm thử.

## 2. Import bộ dữ liệu mẫu
**SAO LƯU CSDL `ql-su-kien` trước khi import**.

- MySQL/XAMPP + phpMyAdmin → chọn CSDL `ql-su-kien`.
- Bảo đảm đã có BTC test `btc_test` và bảng `bantochuc` có thông tin BTC đó.
- Chọn Import → tệp `database/du-lieu-mau-ntg.sql` → Go.
- SQL này **thêm** bản ghi có ID lớn (91001+), không `DROP` hoặc xóa bảng. Không import vào CSDL thật có dữ liệu quan trọng.
- Có thể chạy lại; bản ghi mẫu được thêm bằng `INSERT IGNORE`, tài khoản NTG chỉ tạo nếu chưa có.

**Tài khoản NTG demo:** `ntg_demo` / `123456` — chỉ dùng local. Nếu test đăng ký tài khoản mới, mật khẩu phải từ 8 ký tự.

**Tài khoản BTC demo:** `btc_test` / mật khẩu bạn đã tạo trước đó.

## 3. Trang cần mở

- Khám phá: `http://localhost/VeNe/public/ntg/kham-pha-su-kien.php`
- Chi tiết sự kiện có phí: `http://localhost/VeNe/public/ntg/chi-tiet-su-kien.php?id=91001`
- Chi tiết sự kiện miễn phí: `http://localhost/VeNe/public/ntg/chi-tiet-su-kien.php?id=91002`
- Đăng nhập NTG: `http://localhost/VeNe/public/ntg/dang-nhap.php`
- Vé của tôi: `http://localhost/VeNe/public/ntg/ve-cua-toi.php`
- Lịch sử: `http://localhost/VeNe/public/ntg/lich-su-dat-ve.php`

## 4. Thử từng chức năng

1. Trang khám phá có 3 sự kiện công khai; sự kiện nháp 91004 không xuất hiện.
2. Tìm kiếm "Chạm Mây", lọc loại "Âm nhạc".
3. Mở sự kiện 91002, chọn 1–2 vé miễn phí, tiếp tục → xác nhận → vé hiện trong lịch sử và mục Vé của tôi.
4. Đăng nhập `ntg_demo` có sẵn đơn mẫu 93001 đã xác nhận (2 mã QR), đơn 93002 miễn phí (1 QR), đơn 93003 đang chờ thanh toán (không có QR hợp lệ).
5. Dùng tài khoản `btc_test` đăng nhập BTC → kiểm tra vé của sự kiện 91001 và quét QR `VENE-VE-94001` hoặc `VENE-VE-94002`. Quét lặp phải được báo đã check-in.
6. Đặt vé có phí: đơn được tạo ở trạng thái `CHO_THANH_TOAN`. Muốn chuyển sang VNPay Sandbox phải cấu hình merchant như bên dưới; **không có thao tác giả mạo thanh toán thành công**.
7. Kiểm tra giới hạn số lượng và việc không hiển thị sự kiện chưa công khai.

## 5. Cấu hình VNPay Sandbox (nếu có tài khoản merchant)
**Không commit secret vào GitHub**. Trong file local `app/config/local.php` (đang bị .gitignore loại trừ) thêm khóa sau vào **mảng return hiện tại**, không xóa các thông số DSN/username/password:
```php
'vnpay' => [
  'tmn_code' => 'MA_TMN_CUA_BAN',
  'hash_secret' => 'SECRET_CUA_BAN',
  'pay_url' => 'https://sandbox.vnpayment.vn/paymentv2/vpcpay.html',
  'return_url' => 'http://localhost/VeNe/public/ntg/ket-qua-thanh-toan.php',
],
```
VNPay yêu cầu merchant sandbox và Return URL khớp cấu hình được cho phép. Với localhost, trình duyệt có thể nhận redirect nhưng máy chủ VNPay không gọi IPN vào localhost; **chưa có IPN và kiểm tra thanh toán production**.

Trong code, chỉ khi response có HMAC-SHA512 hợp lệ, đúng TMNCode, mã giao dịch, số tiền và trạng thái `00` mới ghi `DA_THANH_TOAN`.

## 6. Lưu ý trước khi tích hợp QTV + Auth
- Code NTG dùng ba file `public/ntg/dang-nhap.php`, `dang-ky.php`, `dang-xuat.php` độc lập, **không** thay thế file `public/auth/` hiện tại của Hân.
- Sau này người làm Auth cần thống nhất login/session và đổi link đăng nhập trên header NTG.
- QR tạo bởi thư viện QRCode.js được kèm giấy phép MIT tại `public/assets/vendor/qrcode.LICENSE`.
- Dữ liệu trả về từ VNPay chỉ được xử lý theo **Return URL**; **chưa hỗ trợ IPN từ server, refund, reconciliation, timeout/cancel và xác nhận giao dịch chủ động**. Không sử dụng bản này để thu tiền thật.
- Quy trình đặt chỗ phát hành vé pending ngay khi tạo đơn; triển khai thật cần thêm cơ chế hết hạn/giải phóng vé chưa thanh toán và giới hạn chống spam.
- Ảnh sơ đồ ghế là ảnh tham khảo, **không có chọn ghế**. Người dùng chỉ chọn loại vé và số lượng.
