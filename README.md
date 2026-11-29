# VéNè

Hệ thống quản lý sự kiện và đặt vé trực tuyến – Bài tập nhóm môn Hệ thống quản lý sản xuất.

## Chức năng chính

- **Người tham gia:** tìm kiếm sự kiện, đặt vé, thanh toán, nhận vé điện tử có mã QR qua email và xem thông báo.
- **Ban tổ chức:** quản lý sự kiện, loại vé, danh sách đăng ký, check-in QR và thống kê.
- **Quản trị viên:** quản lý tài khoản, loại sự kiện, xét duyệt hồ sơ ban tổ chức và thống kê hệ thống.

## Công nghệ sử dụng

- **Frontend:** HTML, CSS, JavaScript.
- **Backend:** PHP 8.2.
- **Cơ sở dữ liệu:** MariaDB – 12 bảng, 17 khóa ngoại.
- **Môi trường:** XAMPP.
- **Tích hợp:** SePay, SMTP và mã QR.

## Cấu trúc dự án

| Thư mục | Nội dung |
| --- | --- |
| `app/` | Cấu hình và xử lý nghiệp vụ |
| `public/` | Giao diện và API |
| `database/` | Cơ sở dữ liệu |
| `scripts/` | Công cụ hỗ trợ |
| `tests/` | Kiểm thử |

[Thông tin thư viện bên thứ ba](docs/THIRD_PARTY.md).
