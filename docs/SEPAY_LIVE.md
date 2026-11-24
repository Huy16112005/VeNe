# VéNè — SePay Live: chuyển khoản ngân hàng bằng tiền thật

> **CẢNH BÁO: Tiền thật.** Tính năng Live chỉ là tùy chọn. Code mặc định **không bật Live**.
> Bạn phải kiểm thử Webhook và nghiệp vụ bằng chính tài khoản ngân hàng thật
> trước khi nhận thanh toán của người khác. Không đăng API Key hay số tài khoản cá nhân lên GitHub.

> Nếu VéNè đang chạy trên Mac/XAMPP, xem hướng dẫn tạo HTTPS chỉ dành cho Webhook: [HTTPS_SEPAY_LIVE_MAC.md](HTTPS_SEPAY_LIVE_MAC.md). Quick Tunnel chỉ phục vụ kiểm thử và **không thích hợp thu tiền thật từ người dùng** vì URL tạm và dễ gián đoạn.

## 1. Cách hoạt động

NTG mở thanh toán → VéNè giữ vé 15 phút, ghi nhận kênh SEPAY_QR_LIVE
và hiển thị VietQR (tài khoản nhận, số tiền, mã `VENE000123`) →
NTG quét QR bằng ứng dụng ngân hàng → ngân hàng ghi có tiền thật →
SePay Live gửi Webhook giao dịch đến `/public/api/sepay-qr-live-webhook.php` →
VéNè xác thực API Key, tài khoản nhận, mã hóa đơn, số tiền,
thời gian giao dịch, trạng thái giữ vé và mã giao dịch chưa dùng →
cập nhật hóa đơn và gửi vé QR qua email.

**Người mua không thể tự xác nhận đã trả tiền.** Cập nhật thanh toán chỉ
được thực hiện bởi Webhook hợp lệ. Dữ liệu Live không dùng tài khoản
ngân hàng, webhook hay token của Test Mode.

## 2. Chuẩn bị trên máy chủ

1. Sao lưu database `ql-su-kien` và `app/config/local.php`. Chạy:
   `git pull origin qtv-auth-tich-hop`.
2. Trong phpMyAdmin → Import, chạy `database/migrations/009-sepay-live-bank-transfer.sql`
   **một lần trước khi bật Live**. File chỉ thêm cột `KenhThanhToan`
   và chỉ mục UNIQUE của `MaGiaoDich` vào `hoadon`, **không tạo bảng mới**.
   Nếu đã từng lưu cùng mã giao dịch trên nhiều hóa đơn, phải đối soát
   và sửa dữ liệu trùng hợp lệ trước khi nhập chỉ mục.
3. Chuẩn bị địa chỉ công khai **HTTPS** chuyển vào đúng ứng dụng PHP,
   ví dụ `https://YOUR-DOMAIN/VeNe/public/api/sepay-qr-live-webhook.php`.
   Webhook phải truy cập được từ SePay. Máy chạy `localhost` đơn thuần
   **không thể nhận Webhook Live**. Nếu đang dùng XAMPP thì phải có
   HTTPS tunnel hoạt động ổn định và chuyển tiếp đúng endpoint.
4. Trong **my.sepay.vn**, **tắt Test Mode** rồi kết nối tài khoản ngân
   hàng thật mà bạn có quyền quản lý. Kiểm tra tài khoản đang nhận biến
   động số dư thật trong SePay Live. Cần quyết định tài khoản nhận
   là tài khoản chung VéNè (phiên bản code này) hay từng BTC; hiện
   **chỉ hỗ trợ một tài khoản nhận chung, không tự chia tiền cho BTC**.
5. Trong SePay Live → **Webhooks** → Thêm webhook:
   - Sự kiện **Có tiền vào (In only)**, định dạng **JSON**.
   - URL: `https://YOUR-DOMAIN/VeNe/public/api/sepay-qr-live-webhook.php`.
   - Phương thức xác thực **API Key**, không chọn "không xác thực".
   - Tạo API Key mạnh, tối thiểu 32 ký tự ngẫu nhiên, dùng cùng một giá
     trị trong cấu hình riêng của VéNè.
   - Chọn đúng tài khoản ngân hàng thật và bật báo lỗi/retry khi HTTP
     không phải 2xx. Có thể chọn lọc tiền tố mã `VENE` để giảm nhiễu,
     nhưng cần bảo đảm nội dung chuyển khoản chứa chính xác mã `VENE000123`.
6. Bổ sung vào **app/config/local.php**, không commit lên GitHub:

```php
'sepay_qr_test' => [
    'enabled' => false,
],
'sepay_qr_live' => [
    'enabled' => false, // đổi true CHỈ KHI mọi bước kiểm tra đã hoàn tất
    'bank' => 'MB', // Mã VietQR của ngân hàng nhận thực tế
    'account_number' => 'SO_TAI_KHOAN_THAT_CUA_BAN',
    // Nếu webhook báo một số tài khoản khác (ví dụ tài khoản ảo), đặt rõ:
    // 'receiving_account_number' => 'SO_TAI_KHOAN_TRONG_PAYLOAD',
    'account_name' => 'CHU_TAI_KHOAN_DUNG_TREN_NGAN_HANG',
    'webhook_url' => 'https://YOUR-DOMAIN/VeNe/public/api/sepay-qr-live-webhook.php',
    'webhook_api_key' => 'CHUOI_NGAU_NHIEN_BAO_MAT_TOI_THIEU_32_KY_TU',
],
```

**Lưu ý:** Nếu file `local.php` đã có cấu hình `sepay_qr_test`,
chỉ sửa `enabled => false`, không khai báo lặp hai key PHP cùng tên.
Nếu đang có Merchant Sandbox `sepay`, không cần xóa; khi bật Live,
VéNè tự ngừng hiển thị Gateway Sandbox. Không dùng Webhook HMAC
của Test Mode cho endpoint API Key Live.

## 3. Kiểm tra trước khi kích hoạt

1. Khi `enabled=false`, xác nhận Test Mode hoạt động như trước.
2. Kiểm tra QR của tài khoản thật bằng ứng dụng ngân hàng:
   **đúng ngân hàng, chủ tài khoản và số tài khoản**, không chuyển nếu
   bất kỳ thông tin nào không đúng.
3. Bật `enabled=true` trong `local.php` khi đã kiểm tra cấu hình.
   Nếu thiếu tên ngân hàng, tài khoản, khóa, hoặc URL HTTPS, VéNè không
   hiển thị QR thanh toán Live.
4. Mở một hóa đơn thử giá thấp còn thời gian, sử dụng **tài khoản ngân
   hàng khác** chuyển đúng số tiền và nội dung `VENE...` trên QR.
   Đây là **giao dịch thật**; theo dõi sao kê ngân hàng, giao dịch SePay,
   nhật ký Webhook, trạng thái hóa đơn và email vé.
5. Gửi lại Webhook cùng ID: đơn vẫn đã thanh toán, không cấp vé trùng.
   Thử gửi HTTP POST sai API Key: phải bị trả 401.
6. Kiểm tra giao dịch sai số tiền, sai mã, sai tài khoản, giao dịch đến
   sau 15 phút: **không tự cấp vé**, phải đối soát thủ công.
7. Sau khi xác minh toàn bộ các trường hợp, mới cho phép người dùng
   thực sự chọn chuyển khoản Live. Đặt cảnh báo vận hành cho Webhook
   thất bại và khoản tiền không đối chiếu được.

## 4. An toàn vận hành: giao dịch đến trễ và tiền chưa khớp

- Hết 15 phút, trang không còn mời thanh toán. Nếu QR Live đã từng
  được hiển thị, hệ thống **giữ đơn để đối soát** thay vì tự giải
  phóng vé: có thể ngân hàng đã nhận tiền nhưng Webhook chưa tới.
- Nếu thời gian phát sinh giao dịch trên ngân hàng nằm trong 15 phút,
  Webhook có thể xác nhận muộn khi đơn vẫn chờ đối soát.
- Nếu người mua chuyển tiền sau hạn, chuyển thiếu/thừa, nhập sai
  mã hoặc SePay báo giao dịch khác tài khoản nhận, hệ thống
  **không tự xác nhận**. Kiểm tra sao kê thật và nhật ký giao dịch
  trong SePay Live, xử lý hoàn tiền/cấp vé thủ công theo quy định.
- Chưa có giao diện tự động hoàn tiền hoặc màn hình QTV chuyên dụng
  để giải phóng các đơn Live đang chờ đối soát. **Không coi đây là
  hệ thống sẵn sàng thu tiền quy mô lớn nếu chưa có quy trình xử lý
  khiếu nại, đối soát và hoàn tiền.**
- Không tắt webhook Live khi vẫn còn đơn Live đang chờ tiền. Mọi thay
  đổi cấu hình nhận tiền cần được vận hành có kế hoạch.

## 5. Tài liệu SePay chính thức

- https://docs.sepay.vn/tich-hop-webhooks.html
- https://docs.sepay.vn/test-mode.html
- https://docs.sepay.vn/them-tai-khoan-ngan-hang.html
- https://docs.sepay.vn/cau-hinh-chung.html
