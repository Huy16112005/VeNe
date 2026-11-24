# VéNè – QR thanh toán ngay trong trang (SePay Test Mode)

## Hai môi trường khác nhau

- **Payment Gateway Sandbox** (đã có): Merchant ID `SP-TEST-...`, form POST sang `pay-sandbox.sepay.vn`, xác nhận qua `public/api/sepay-ipn.php`. QR do trang SePay tạo; không thể sao chép QR đó để nhúng vào website từ mã Merchant hiện tại.
- **SePay Test Mode / Webhooks** (bổ sung): Tài khoản ngân hàng **giả lập** trên my.sepay.vn → Test Mode; ảnh VietQR tạo bằng `vietqr.app/img`; webhook giao dịch riêng `public/api/sepay-qr-test-webhook.php` dùng HMAC. Hai chế độ không dùng chung token, thông tin ngân hàng hoặc callback.

Không dùng tài khoản ngân hàng Live trong cấu hình `sepay_qr_test`. QR Test Mode **không dùng để chuyển tiền thật** và app ngân hàng thật sẽ không nhận diện tài khoản giả.

## Bật trên máy thử nghiệm

1. Tại **my.sepay.vn → Test Mode**, tạo (hoặc sao chép vào Test Mode) một tài khoản ngân hàng thử nghiệm. Nếu ngân hàng yêu cầu VA, tạo VA trong Test Mode. Xác định mã ngân hàng theo danh sách VietQR và đúng số tài khoản/VA trong QR.
2. Tạo webhook trong **Test Mode → Tích hợp Webhook → Thêm webhook**: chỉ nhận **Tiền vào**, định dạng **JSON**, bật gửi lại khi lỗi, chọn tài khoản trên, phương thức xác thực **HMAC-SHA256**.
3. URL webhook phải tới được máy chạy XAMPP. Ví dụ khi dùng HTTPS tunnel:
   `https://YOUR-HTTPS-TUNNEL/VeNe/public/api/sepay-qr-test-webhook.php`
   Hoặc sử dụng SePay CLI cho webhook Test Mode và forward tới URL của ứng dụng. Không điền `localhost` làm URL cloud webhook.
4. Sao chép HMAC Secret Key vào **`app/config/local.php`** (tệp không được commit), theo block `sepay_qr_test` trong `app/config/local.example.php`:
   - `enabled => true`
   - `bank`: mã ngân hàng VietQR của tài khoản **Test Mode**
   - `account_number`: số tài khoản/VA đưa vào ảnh QR
   - `receiving_account_number`: số tài khoản mà payload webhook `accountNumber` trả về; bỏ trống key này nếu giống `account_number`
   - `account_name`: tên tài khoản giả lập để hiển thị
   - `webhook_secret`: **secret riêng, tối thiểu 32 ký tự**, đúng với webhook HMAC của Test Mode

Khi chưa cấu hình đủ, trang vẫn dùng **Payment Gateway Sandbox** cũ, không hiện QR giả. Với đơn đã từng mở Gateway, hệ thống tiếp tục luồng Gateway cũ, tránh dùng hai phương thức cho cùng một hóa đơn.

## Luồng mới

1. NTG chọn vé, xác nhận và tạo hóa đơn `CHO_THANH_TOAN`. Hạn giữ vé vẫn là `NgayLap + 15 phút`.
2. Trang thanh toán tạo ảnh QR VietQR dựa trên **số tiền hóa đơn ở DB** và nội dung riêng `VENE093007` (ví dụ cho đơn 93007).
3. Trong SePay Test Mode → **Mô phỏng giao dịch** (hoặc **Mô phỏng tạo mã VietQR**), dùng đúng số tiền, tài khoản và nội dung. Không chuyển khoản thật.
4. SePay gửi webhook HMAC; hệ thống xác thực chữ ký + timestamp, chỉ nhận tiền vào tài khoản cấu hình, khớp đơn và **đúng số tiền**, không nhận đơn đã hủy hoặc đơn từng mở Gateway; mã giao dịch không được sử dụng cho đơn khác.
5. JavaScript hỏi trạng thái từ `ntg/trang-thai-qr.php` mỗi 4 giây. Chỉ khi webhook hợp lệ đã ghi trạng thái `DA_THANH_TOAN`, trang mới chuyển sang **Kết quả thanh toán**. JavaScript không được tự đổi trạng thái.
6. Khi hết 15 phút và chưa có giao dịch: xử lý hủy như quy tắc cũ, giữ lịch sử đơn `DA_HUY`. Trường hợp webhook muộn/sai số tiền không được tự xác nhận; cần kiểm tra log SePay Test Mode.

## Những điều chưa thể chạy chỉ bằng git pull

- Chưa có **tài khoản ngân hàng Test Mode, webhook HMAC, tunnel/CLI** trên máy thì chỉ có thể xem luồng Gateway cũ. Không lưu các thông tin bí mật lên GitHub.
- Webhook Test Mode khác với **Gateway IPN**; không thay đổi `public/api/sepay-ipn.php`.
- Kiểm thử syntax/smoke không xác nhận webhook hoạt động trên localhost. Cần tạo đơn mới, mô phỏng giao dịch trong Test Mode và kiểm tra trang chuyển sang thành công.

## Kiểm thử nhanh

```bash
/Applications/XAMPP/xamppfiles/bin/php -l app/core/SePayQrTestService.php
/Applications/XAMPP/xamppfiles/bin/php -l public/api/sepay-qr-test-webhook.php
/Applications/XAMPP/xamppfiles/bin/php tests/sepay-qr-test-smoke.php
```

Tài liệu chính thức: [SePay VietQR](https://developer.sepay.vn/vi/tien-ich-khac/tao-qr-code), [SePay Test Mode](https://developer.sepay.vn/vi/tien-ich-khac/test-mode), [Webhook HMAC](https://developer.sepay.vn/vi/sepay-webhooks/xac-thuc), [Giao dịch mô phỏng](https://docs.sepay.vn/gia-lap-giao-dich.html).
