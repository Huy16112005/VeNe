# VéNè – trạng thái tích hợp trước kiểm thử tổng thể

## Phạm vi

**Nhánh tích hợp:** `qtv-auth-tich-hop`. Không gộp `main` trước khi hoàn thành kiểm thử thực tế trên XAMPP.

- **NTG:** xem sự kiện, đặt vé, theo dõi lịch sử và đơn đã hủy, thanh toán Sandbox, QR vé đã thanh toán.
- **BTC:** quản lý sự kiện và loại vé, danh sách đăng ký, xuất CSV, quét QR check-in, báo cáo.
- **QTV:** tài khoản, loại sự kiện, tổng quan và thống kê.
- **Auth:** đăng nhập/đăng xuất chung theo vai trò.
- **Thanh toán:** SePay Sandbox, chỉ IPN xác thực mới đánh dấu thanh toán.
- **Giữ vé:** 15 phút từ `hoadon.NgayLap`; hủy cần xác nhận an toàn trước khi trả vé.

## Kiểm tra phiên bản tích hợp

1. Sao lưu cơ sở dữ liệu `ql-su-kien` bằng phpMyAdmin → Export.
2. Cập nhật nhánh tích hợp, không đổi nhánh sang `main`:
   ```bash
   cd /Applications/XAMPP/xamppfiles/htdocs/VeNe
   git switch qtv-auth-tich-hop
   git pull origin qtv-auth-tich-hop
   ```
3. Trong phpMyAdmin, chọn `ql-su-kien` và chạy **một lần** migration `database/migrations/002-order-reservation-expiry.sql`. Chỉ thao tác sau khi đã sao lưu.
4. Chạy kiểm tra **chỉ đọc** (không sửa/xóa dữ liệu):
   ```bash
   /Applications/XAMPP/xamppfiles/bin/php scripts/kiem-tra-tich-hop.php
   ```
   Mỗi mục `[OK]` có nghĩa là chưa tìm thấy bất nhất thuộc loại đó; `[CAN KIEM TRA]` là có dữ liệu cần xem xét, không nên tự động xóa hoặc thay đổi.
5. Để chạy xử lý đơn giữ vé quá hạn **ngay cả khi không ai mở website**, thiết lập job mỗi phút:
   ```bash
   /Applications/XAMPP/xamppfiles/bin/php scripts/expire-reservations.php
   ```
   Chỉ chạy định kỳ nếu đã cấu hình IPN/SePay Sandbox và xác nhận luồng hủy hoạt động với Sandbox.

## Giới hạn đã biết

- GitHub Actions kiểm tra cú pháp PHP và logic smoke tests, **không kết nối CSDL MacBook** hoặc thay thế kiểm thử SePay thật.
- IPN SePay Sandbox muốn gọi localhost cần tunnel đang hoạt động; callback trên trình duyệt không phải chứng từ thanh toán.
- API hủy từ SePay phải được kiểm thử trên môi trường Sandbox trước khi xem tính năng trả vé quá hạn là đã nghiệm thu.
- Schema `database/ql-su-kien.sql` là dữ liệu gốc; migration 002 áp dụng bổ sung cho cơ sở dữ liệu đang chạy.
- Dữ liệu cũ có thể tồn tại đơn chưa thanh toán trước khi triển khai quy tắc 15 phút. Không tự xóa lịch sử hóa đơn và vé.

## Sau khi kiểm thử thực tế

Soạn tài liệu hướng dẫn NTG/BTC/QTV, quy tắc nghiệp vụ và checklist kiểm thử tổng thể. Chỉ gộp `qtv-auth-tich-hop` vào `main` khi đã kiểm thử và có phương án sao lưu/triển khai CSDL.
