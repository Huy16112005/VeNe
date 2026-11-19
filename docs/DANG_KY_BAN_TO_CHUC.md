# VéNè – Đăng ký trở thành Ban tổ chức qua footer

## Cập nhật

1. Chạy trong thư mục dự án: git pull origin qtv-auth-tich-hop
2. Mở phpMyAdmin, chọn cơ sở dữ liệu `ql-su-kien` đang dùng.
3. Vào **Import**, chọn `database/migrations/007-organizer-requests.sql` rồi bấm **Go** (nếu trước đó chưa nhập).
4. Vào **Import** và chạy tiếp `database/migrations/008-organizer-request-notifications.sql` (sau khi đã có bảng `thongbao_ntg` từ migration 005 và bảng `yeucau_btc` từ migration 007).
5. Kiểm tra tab Structure đã có bảng `yeucau_btc`; bảng `thongbao_ntg` có thêm loại thông báo `YEU_CAU_BTC`.
6. Nhấn Cmd + Shift + R trên Safari.

Bảng mới chỉ dùng để lưu đề nghị BTC, không tác động các tài khoản, hóa đơn, vé hoặc sự kiện cũ.

## Quy trình

1. Người muốn đăng sự kiện (khách hoặc Người tham gia đã đăng nhập) cuộn xuống footer của giao diện NTG, chọn **Liên hệ đăng ký Ban tổ chức**.
2. Điền **tên đơn vị**, **người liên hệ**, **email**, **số điện thoại**, **website/fanpage nếu có** và **giới thiệu hoạt động, sự kiện dự kiến**. Đồng ý cho QTV sử dụng thông tin để liên hệ và xác minh.
3. Hệ thống ghi nhận yêu cầu ở trạng thái **Chờ xác minh**. Chưa tạo tài khoản BTC; không cho người gửi đăng sự kiện lúc này.
4. Nếu đang đăng nhập NTG, sau khi gửi biểu mẫu thành công, **chuông thông báo** hiển thị “Đã gửi yêu cầu cấp tài khoản BTC” với trạng thái **Chờ xác minh**. Bấm thông báo để mở trang xem trạng thái yêu cầu. Khách chưa đăng nhập vẫn gửi được biểu mẫu nhưng không có chuông cá nhân.
5. Đăng nhập QTV → menu **Yêu cầu BTC**. QTV xem các thông tin và **liên hệ qua email/điện thoại** để xác minh người gửi thực sự đại diện đơn vị tổ chức.
6. Sau khi đã xác minh, QTV tích ô **Đã liên hệ và xác minh đơn vị**, bấm **Cấp tài khoản BTC** và xác nhận.
7. VéNè sử dụng chức năng cấp tài khoản đã có: **tự sinh tên đăng nhập và mật khẩu tạm**, gửi qua SMTP đến đúng email đăng ký. Tài khoản BTC chỉ được lưu khi máy chủ SMTP xác nhận nhận mail.
8. Người tổ chức đăng nhập vào khu vực BTC, đổi mật khẩu rồi có thể tạo và đăng sự kiện.

QTV có thể **Từ chối** yêu cầu không phù hợp. Các yêu cầu đang chờ duyệt dùng cùng email sẽ được chặn để tránh gửi lặp. Việc gửi biểu mẫu không phải xác thực tự động hoặc cam kết phê duyệt.

## Kiểm thử

- Mở footer trang NTG và nhấn **Liên hệ đăng ký Ban tổ chức**. Không cần đăng nhập để gửi yêu cầu.
- Thử gửi yêu cầu với email thật và số điện thoại 10 chữ số bắt đầu bằng 0.
- Vào QTV → **Yêu cầu BTC**: thấy yêu cầu và thông tin đã nhập.
- Thử bấm cấp tài khoản mà **chưa** xác nhận đã xác minh: hệ thống phải chặn.
- Sau khi thực hiện xác minh thủ công, tích xác nhận và cấp: tài khoản được tạo, email chứa thông tin đăng nhập được SMTP tiếp nhận.
- Đăng nhập với tài khoản BTC mới và thử tạo sự kiện.
- Nếu SMTP không hoạt động, hệ thống không được tự cấp tài khoản khi chưa gửi được thông tin đăng nhập.

**Lưu ý an toàn:** QTV cần xác minh thật qua kênh tin cậy của đơn vị, không chỉ tin vào họ tên và đường dẫn trong form. Không đăng địa chỉ email/mật khẩu SMTP của hệ thống lên footer.
