# VéNè – Tự động gửi vé điện tử đến email Người tham gia

## 1. Cập nhật và chuẩn bị

- Với CSDL cũ: sao lưu toàn bộ dữ liệu.
- Đảm bảo đã áp dụng các migration cần thiết từ 001 đến 010.
- Dừng ứng dụng và các tiến trình webhook trước khi nâng cấp.
- Chạy migration `011-normalize-database.sql`.
- Đối chiếu toàn bộ dữ liệu email cũ với các thuộc tính mới trong `hoadon`.
- Chỉ khi không có sai lệch, chạy migration `012-remove-email-table.sql`.
- Không chạy lại migration 011 và 012 nếu đã nâng cấp.
- CSDL hoàn chỉnh gồm 12 bảng.
- Không chạy lại migration cũ sau khi đã chuẩn hóa CSDL.

Thông tin quản lý gửi email vé được lưu trực tiếp
trong bảng `hoadon`, gồm:

- TrangThaiGuiEmail
- SoLanThuGuiEmail
- KhoaGuiEmail
- ThoiGianBatDauGuiEmail
- ThoiGianGuiEmail
- LoiGuiEmail

Giữ nguyên cấu hình \`smtp\` trong \`app/config/local.php\` đã dùng để gửi thông tin đăng nhập BTC. Không đưa file chứa mật khẩu vào Git.

Yêu cầu môi trường: PHP 8.2+, \`zlib\` (thông thường có sẵn trên XAMPP), MySQL/MariaDB và SMTP hoạt động. Mã QR tạo hoàn toàn trên máy chủ bằng bộ sinh QR PHP theo giấy phép MIT ở \`app/vendor/phpQRCode\` – không cần gửi mã vé qua website bên ngoài, không cần GD hoặc Composer.

## 2. Khi nào tự động gửi?

- **Sự kiện miễn phí**: ngay sau khi hóa đơn, vé và mã QR được tạo và lưu thành công.
- **Sự kiện có phí qua SePay Test QR**: sau khi webhook xác thực giao dịch, đối chiếu đơn, đánh dấu hóa đơn \`DA_THANH_TOAN\` và commit thành công.
- **SePay Payment Gateway**: sau khi IPN xác thực \`ORDER_PAID\`, đơn có trạng thái \`DA_THANH_TOAN\` và commit thành công.
- Đơn chưa thanh toán, hết hạn, đã hủy: **không gửi vé**.

Email gửi đến \`nguoithamgia.Email\` của người đặt vé, gồm thông tin sự kiện, mã đơn, thời gian, địa điểm, **mỗi vé có ảnh QR PNG riêng** được nhúng và đính kèm email, cùng mã vé dưới dạng văn bản.

## 3. Chống gửi lặp và xử lý lỗi

Bảng \`email_ve\` có **một dòng duy nhất cho mỗi MaHoaDon**, cùng các trạng thái:

- \`CHUA_GUI\`: chưa bắt đầu gửi.
- \`DANG_GUI\`: có một tiến trình đang gửi.
- \`DA_GUI\`: máy chủ SMTP đã nhận email (không đảm bảo vào Inbox).
- \`LOI\`: lần gửi trước thất bại.

Hệ thống chỉ đánh dấu thành công sau khi SMTP phản hồi đã nhận email. Nó dùng mã nhận gửi ngẫu nhiên, cập nhật có điều kiện để tránh nhiều webhook cùng gửi lặp thông thường. Tuy nhiên, SMTP không hỗ trợ xác nhận giao hàng exactly-once: nếu tiến trình bị ngắt ngay sau khi SMTP nhận email nhưng trước khi DB ghi nhận, gửi lại có thể tạo email trùng.

**Email lỗi không làm hủy thanh toán hoặc mất vé.** Xem lý do tại bảng \`hoadon.LoiGuiEmail\` hoặc PHP error log.

Không có nút gửi thủ công. Sau khi vé miễn phí được xác nhận hoặc SePay xác nhận thanh toán, hệ thống **tự gửi email**. Nếu lần gửi chưa thành công, trang **Kết quả thanh toán** hoặc **Vé điện tử** tự kiểm tra và thử lại khi NTG truy cập, tối đa 6 lần để tránh gửi lặp không kiểm soát. Khi ghi nhận `DA_GUI`, các lần truy cập tiếp theo không gửi lại.

Nếu nhiều lần gửi lỗi, cần kiểm tra SMTP và có thể dùng phpMyAdmin đặt lại \`SoLanThu\` về 0, \`TrangThai\` về \`LOI\` cho đúng \`MaHoaDon\` sau khi đã sửa nguyên nhân. Chỉ làm khi xác nhận email chưa tới nơi để tránh trùng.

## 4. Kiểm thử nhanh

1. Chọn một **sự kiện miễn phí**, đặt 1–2 vé bằng tài khoản Người tham gia có email thật; kiểm tra Inbox và Spam. Mỗi vé phải có **mã QR riêng** đúng với trang **Vé điện tử**.
2. Đặt một vé sự kiện có phí, mô phỏng thanh toán SePay Test Mode như trước. Không gửi trước thanh toán; khi nhận webhook hợp lệ mới gửi.
3. Mở lại trang thanh toán hoặc webhook lặp: nếu \`hoadon.TrangThaiGuiEmail = 'DA_GUI'\` thì không tự gửi trùng.
4. Tạm cấu hình SMTP sai (không dùng trên hệ thống thực tế), tạo một đơn miễn phí: đơn và vé vẫn tồn tại; vào Vé điện tử để thử gửi lại sau khi sửa SMTP.
5. Với hóa đơn đã thanh toán trước khi triển khai, mở **Vé điện tử** là hệ thống tự kiểm tra và gửi vé nếu trước đó chưa ghi nhận gửi. Không cần bấm nút.

## 5. Xử lý lỗi thường gặp

- Không có bảng \`email_ve\`: import \`004-ticket-email-outbox.sql\`.
- Lỗi SMTP 535: sai hoặc không được phép xác thực tài khoản gửi.
- Không thấy email: kiểm tra Spam và địa chỉ email trong tài khoản Người tham gia.
- Không tạo được PNG QR: đảm bảo PHP bật extension \`zlib\`.
- Không vào được link localhost từ máy khác: **email đã chứa QR PNG độc lập**, không phụ thuộc link localhost.
