# Tạo URL HTTPS tạm thời cho SePay Live Webhook (Mac + XAMPP)

> Áp dụng khi VéNè chạy tại `/Applications/XAMPP/xamppfiles/htdocs/VeNe`.
> Chỉ để kiểm thử kết nối SePay Live trên máy cá nhân. **Không nhận thanh
> toán của khách hàng trên Quick Tunnel**: URL thay đổi khi khởi động lại,
> máy Mac ngủ/tắt sẽ mất Webhook; yêu cầu an toàn và xử lý sự cố sản xuất
> chưa được đáp ứng.

## 1. Chuẩn bị

- Mở XAMPP và khởi động **MySQL** (và Apache để thử trang mua vé).
- Mở **Terminal số 1**, chạy:
```bash
cd /Applications/XAMPP/xamppfiles/htdocs/VeNe
git pull origin qtv-auth-tich-hop
/Applications/XAMPP/xamppfiles/bin/php -S 127.0.0.1:8787 -t public scripts/sepay-live-https-router.php
```
Giữ cửa sổ này mở. PHP dùng cổng **8787 chỉ trên loopback**, không dùng
cổng 80 của Apache. File router chặn mọi URL ngoại trừ Webhook Live.
Test ở Terminal khác:
```bash
curl -i http://127.0.0.1:8787/
```
Phải nhận HTTP **404**. Test Webhook bằng GET:
```bash
curl -i http://127.0.0.1:8787/api/sepay-qr-live-webhook.php
```
Phải nhận HTTP **405** (endpoint chỉ nhận POST). Điều này kiểm tra được
đường dẫn nhưng **không có nghĩa thanh toán thực tế đã hoạt động**.

## 2. Cài Cloudflare Tunnel

**Terminal số 2**:
```bash
brew install cloudflared
cloudflared tunnel --url http://127.0.0.1:8787
```
Nếu đã cài, bỏ qua lệnh `brew install`. Nếu thiếu `brew`, xem hướng dẫn
cài hoặc tải binary trực tiếp tại
https://developers.cloudflare.com/tunnel/downloads/ .

Chờ terminal in URL dạng `https://random-name.trycloudflare.com`.
Ví dụ **minh họa, không phải URL được cấp cho bạn**:
```
https://quiet-river-example.trycloudflare.com
```

**URL điền vào SePay → Thêm Webhook → URL nhận webhook** là URL có
thêm đường dẫn:
```
https://quiet-river-example.trycloudflare.com/api/sepay-qr-live-webhook.php
```
Thay phần hostname bằng hostname thật Cloudflare in ra terminal.
**Không** thêm `/VeNe/public`, vì máy chủ PHP ở cổng 8787 đã đặt
thư mục `public` làm web root.

Thử lại bằng lệnh:
```bash
curl -i https://YOUR-SUBDOMAIN.trycloudflare.com/
curl -i https://YOUR-SUBDOMAIN.trycloudflare.com/api/sepay-qr-live-webhook.php
```
Kết quả mong đợi: **404** cho dấu `/`, **405** cho đường dẫn Webhook.
Nếu URL có cảnh báo/tạo trang HTML thay vì mã này, tunnel hoặc router
chưa đúng; không tạo webhook thu tiền thật.

## 3. Trở lại form SePay

Bước 1 (**Cơ bản**) đang mở:
- Tên: `VeNe - Thanh toan Live`.
- URL: URL HTTPS vừa tạo, kết thúc bằng `/api/sepay-qr-live-webhook.php`.
- **Tiền vào**, **JSON**, **bật gửi lại khi server trả lỗi**.
- Bấm **Tiếp theo**, chọn đúng tài khoản **MBBank đã liên kết** ở bước 2.
- Bước 3 (**Bảo mật**): **API Key**, tạo chuỗi ngẫu nhiên tối thiểu 32
  ký tự và lưu riêng.
- Bước 4 (**Cảnh báo**): chọn cách nhận cảnh báo webhook lỗi.

## 4. Cập nhật cấu hình VéNè

Trong `app/config/local.php`, **không commit lên GitHub**:
```php
'sepay_qr_test' => [
    'enabled' => false,
],
'sepay_qr_live' => [
    'enabled' => false, // chưa bật khi đang tạo tunnel
    'bank' => 'MB',
    'account_number' => 'SO_TAI_KHOAN_MB_CUA_BAN',
    'account_name' => 'TEN_CHU_TAI_KHOAN_MB',
    'webhook_url' => 'https://YOUR-SUBDOMAIN.trycloudflare.com/api/sepay-qr-live-webhook.php',
    'webhook_api_key' => 'API_KEY_DA_TAO_TRONG_SEPAY',
],
```
Nếu `sepay_qr_test` đã có trong file, **sửa lại giá trị enabled
ở mục cũ**, không chèn thêm cùng tên. Chỉ bật `sepay_qr_live.enabled=true`
khi đã cài migration 009 và đã kiểm tra nội dung cấu hình + tài khoản
nhận tiền. Sau đó mới thực hiện giao dịch thử nhỏ và đối soát thật.

**Không gửi API Key/OTP/mật khẩu hoặc CCCD, số tài khoản lên cuộc trò chuyện.**

## 5. Giới hạn cần nhớ

- Phải giữ **cả hai cửa sổ Terminal** mở và máy Mac không ngủ trong lúc
  chờ Webhook. Dừng `cloudflared` bằng Ctrl+C thì URL hết hoạt động.
- Mỗi lần tạo Quick Tunnel, URL có thể đổi; phải cập nhật URL ở **cả
  SePay và `app/config/local.php`**.
- `--allowed-mail` **không dùng được cho Webhook SePay** vì Webhook là
  dịch vụ tự động, không thể đăng nhập qua email tương tác.
- Không dùng `cloudflared tunnel --url http://localhost:80` trong máy
  XAMPP này: cách đó có thể làm toàn bộ website, phpMyAdmin và các
  ứng dụng localhost bị lộ ra Internet.
- Trước khi vận hành với khách thật, cần **tên miền HTTPS cố định**,
  máy chủ hoạt động liên tục, xử lý thanh toán trễ/hoàn tiền, giám sát
  Webhook lỗi, và kiểm thử đầy đủ quy trình.

Nguồn Cloudflare:
- https://developers.cloudflare.com/tunnel/get-started/quick-tunnels/
- https://developers.cloudflare.com/tunnel/downloads/
