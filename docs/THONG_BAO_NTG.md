# VéNè – Thông báo Người tham gia (chuông)

## Cập nhật

1. Trên MacBook, mở Terminal ở thư mục dự án VéNè: chạy lệnh git pull origin qtv-auth-tich-hop.
2. Trong phpMyAdmin, chọn cơ sở dữ liệu ql-su-kien đang dùng.
3. Vào tab Import → chọn file database/migrations/005-participant-notifications.sql.
4. Bấm Go / Import, sau đó ở tab Structure xác nhận đã có bảng thongbao_ntg.
5. Nhấn Cmd + Shift + R trên Safari để tải CSS mới.

Đây là migration bổ sung bảng, không xóa hóa đơn, tài khoản, vé hay bảng email_ve. Migration 004 tạo bảng email_ve vẫn phải có để gửi vé qua email tự động.

## Chuông thông báo

- Đăng nhập vai trò Người tham gia: có icon chuông cạnh biểu tượng tài khoản.
- Chấm số trên chuông hiển thị tổng thông báo chưa đọc.
- Bấm chuông để xem 5 thông báo mới nhất; bấm Xem tất cả để mở trang ntg/thong-bao.php.
- Bấm vào một thông báo để đánh dấu đã đọc và xem đúng vé hoặc sự kiện liên quan.
- Có nút Đánh dấu tất cả đã đọc.
- Khách chưa đăng nhập không thấy chuông.

## Tạo thông báo

### Vé đã gửi qua email

Sau khi vé miễn phí được xác nhận hoặc SePay xác thực thanh toán, VéNè tự gửi email chứa ảnh QR riêng của từng vé. Chỉ khi SMTP tiếp nhận mail thành công, ứng dụng mới tạo thông báo “Vé điện tử đã được gửi qua email”, có mã đơn và tên sự kiện. Một đơn chỉ tạo một thông báo loại này, không lặp khi webhook được gửi lại.

### BTC cập nhật sự kiện

- Chỉ khi BTC lưu thay đổi thực sự đối với sự kiện đã công khai.
- Chỉ NTG đã có vé đã thanh toán/xác nhận của sự kiện đó mới nhận thông báo.
- Một NTG nhận một thông báo cho mỗi lần cập nhật bất kể mua bao nhiêu vé.
- Thông báo ghi rõ trường nào thay đổi và giá trị cũ → mới: tên, loại, thời gian bắt đầu/kết thúc, địa điểm, sức chứa, hình thức vé, mô tả. Poster hoặc sơ đồ vé đổi sẽ được nêu rõ. Nội dung mô tả dài sẽ giới hạn phần xem trước.
- Bấm Lưu nhưng không thay đổi thì không sinh thông báo.
- Thông báo được lưu trong cùng giao dịch chỉnh sửa sự kiện.

Ví dụ:

Sự kiện “Đêm nhạc Chạm Mây” đã cập nhật

Thời gian bắt đầu: 09/12/2026 19:00 → 09/12/2026 20:00

Địa điểm tổ chức: Nhà hát A → Nhà hát B

## Kiểm thử

1. Import migration 005, pull code mới rồi tải lại.
2. Đăng nhập NTG có email thật, đặt vé miễn phí hoặc thanh toán qua SePay Test QR, kiểm tra chuông sau khi gửi email thành công.
3. Vào BTC, chọn sự kiện đã công khai có NTG đã có vé thành công. Chỉnh sửa địa điểm, mô tả hay giờ bắt đầu rồi bấm Lưu thay đổi.
4. Trở lại NTG có vé của sự kiện, tải lại trang và mở chuông; nội dung hiện cụ thể phần vừa thay đổi.
5. Bấm vào thông báo và xác nhận số chưa đọc giảm. Thử bấm Lưu phía BTC mà không thay nội dung để kiểm tra không sinh thông báo.

Lưu ý: Chuông hiện cập nhật số thông báo khi tải lại trang, chưa có WebSocket/push tức thời. Thông báo BTC sửa sự kiện chỉ hiển thị bên trong VéNè, không gửi thêm email.