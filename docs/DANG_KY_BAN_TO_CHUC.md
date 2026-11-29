# VéNè – Đăng ký trở thành Ban tổ chức qua footer

## Cập nhật cơ sở dữ liệu

- Với CSDL cũ: sao lưu toàn bộ dữ liệu.
- Đảm bảo đã áp dụng các migration cần thiết từ 001 đến 010.
- Dừng ứng dụng và các tiến trình webhook trước khi nâng cấp.
- Chạy migration `011-normalize-database.sql`.
- Đối chiếu toàn bộ dữ liệu email cũ với các thuộc tính mới trong `hoadon`.
- Chỉ khi không có sai lệch, chạy migration `012-remove-email-table.sql`.
- Không chạy lại migration 011 và 012 nếu đã nâng cấp.
- CSDL hoàn chỉnh gồm 12 bảng.
- Không chạy lại migration cũ sau khi đã chuẩn hóa CSDL.

### Cấu trúc cơ sở dữ liệu

- `hoadon`: lưu thông tin hóa đơn, thanh toán và trạng thái gửi vé qua email.
- `thongbao`: lưu các thông báo dành cho người tham gia.
- `hosodangkybantochuc`: lưu hồ sơ đăng ký trở thành ban tổ chức và trạng thái xét duyệt.

Mỗi hồ sơ được quản lý độc lập với tài khoản ban tổ chức.
Tài khoản chỉ được cấp sau khi quản trị viên xác minh và phê duyệt.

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
