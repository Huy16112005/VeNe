# VéNè – Quy tắc giữ vé 15 phút (SePay Sandbox)

## Bắt đầu và kết thúc
- Khi NTG bấm **Tiếp tục thanh toán** ở trang xác nhận, VéNè tạo `hoadon.NgayLap` và các vé giữ chỗ. Hạn giữ vé chính xác là **NgayLap + 15 phút**.
- Trong thời gian này, đơn `CHO_THANH_TOAN` giữ sức chứa.
- Thanh toán thành công được xác nhận bởi **SePay IPN hợp lệ** và chuyển sang `DA_THANH_TOAN`.
- Sau 15 phút, VéNè không phát hành form thanh toán mới. Trình duyệt hiển thị thời gian còn lại, hết giờ sẽ tải lại trang để kiểm tra phía máy chủ.

## Hủy và giải phóng vé
- Nếu chưa từng phát hành form SePay (`ThanhToanBatDauLuc IS NULL`): khi hết hạn, hệ thống hủy đơn tại CSDL.
- Nếu form SePay đã được phát hành: gửi `POST https://pgapi-sandbox.sepay.vn/v1/order/cancel` với HTTP Basic Auth và mã hóa đơn; **chỉ khi SePay trả HTTP 200 với phản hồi hủy hợp lệ** thì chuyển đơn sang `DA_HUY`.
- Nếu SePay không kết nối được, trả lỗi/404, đã nhận thanh toán, hoặc trả kết quả không xác định: giữ trạng thái `CHO_THANH_TOAN` để đối soát, **chưa giải phóng vé**; checkout hết hạn bị khóa. Việc này bảo vệ khách khỏi tình trạng đã trả tiền nhưng bị bán mất vé.
- Hóa đơn, đăng ký và mã vé lịch sử **không bị xóa**. Vé thuộc hóa đơn `DA_HUY` không được tính vào tồn kho đang giữ, đăng ký/báo cáo hiện hành hay được check-in.

## Một lần triển khai CSDL (bắt buộc)
**Sao lưu CSDL `ql-su-kien` trước khi thao tác.** Trong phpMyAdmin, chọn `ql-su-kien` → SQL → chạy **một lần**:
`database/migrations/002-order-reservation-expiry.sql`

Migration tạo enum `DA_HUY`, cột `ThanhToanBatDauLuc`, chỉ mục thống kê. Đơn cũ được đánh dấu đã từng mở checkout vì phiên bản trước không ghi nhận trường này; bảo đảm không hủy nhầm giao dịch trước khi triển khai.

Triển khai code và migration phải phối hợp: **chạy migration trước khi sử dụng phiên bản code mới**. Nếu chưa có migration, tính năng hết hạn không thể hoạt động.

## Cách chạy tự động
Các trang chi tiết sự kiện, xác nhận đặt vé, lịch sử đơn và trang thanh toán tự kiểm tra một số đơn quá hạn khi được truy cập. Để chủ động xử lý kể cả khi không ai truy cập, chạy mỗi phút từ Terminal/cron/launchd (ở thư mục dự án):

```bash
/Applications/XAMPP/xamppfiles/bin/php scripts/expire-reservations.php
```

Ví dụ cron trong môi trường phù hợp: `* * * * * cd /Applications/XAMPP/xamppfiles/htdocs/VeNe && /Applications/XAMPP/xamppfiles/bin/php scripts/expire-reservations.php`

Nếu chưa cấu hình lịch chạy, hủy đơn vẫn diễn ra khi có truy cập liên quan; **không thể cam kết hủy đúng giây thứ 900 khi không có tiến trình nào chạy**.

## Giới hạn
- Chỉ áp dụng **SePay Sandbox**. Chưa xử lý hoàn tiền, dispute, hoặc production.
- Sandbox API có thể trả kết quả chưa chắc chắn; các đơn này sẽ cần đối soát thủ công.
- Không đẩy Merchant Secret hoặc IPN Secret lên GitHub.
- Kiểm tra cú pháp và unit smoke tests không thay thế kiểm thử IPN/cancel API thực tế.
