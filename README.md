# VéNè

Hệ thống quản lý sự kiện và đặt vé trực tuyến – đề tài niên luận ngành Hệ thống thông tin.

## Chức năng

- **Người tham gia:** khám phá sự kiện, đặt vé, thanh toán, nhận vé QR qua email và xem thông báo.
- **Ban tổ chức:** quản lý sự kiện, loại vé, đăng ký tham dự, check-in QR và thống kê.
- **Quản trị viên:** quản lý tài khoản, loại sự kiện, xét duyệt hồ sơ ban tổ chức và thống kê.

## Công nghệ

PHP 8.2, MariaDB/MySQL, HTML, CSS, JavaScript, XAMPP, SePay và SMTP.
CSDL phiên bản hoàn chỉnh gồm 12 bảng và 17 khóa ngoại.

## Cài đặt

1. Clone repository và đặt thư mục `VeNe` trong `htdocs` của XAMPP.
2. Khởi động Apache và MySQL. Tạo CSDL `ql-su-kien` (utf8mb4), nhập `database/ql-su-kien.sql` vào CSDL trống.
3. Với CSDL mới từ file gốc, áp dụng các migration trong `database/migrations/` theo thứ tự 001–011, mỗi migration một lần. Trước migration 012, đối chiếu dữ liệu email (xem bên dưới). Với CSDL đang sử dụng, sao lưu, dừng ứng dụng/webhook và chỉ chạy migration còn thiếu; không chạy lại migration đã áp dụng.
4. Sao chép `app/config/local.example.php` thành `app/config/local.php` và cấu hình kết nối DB, base URL, SMTP, SePay theo môi trường. Không commit file cấu hình riêng hoặc bí mật.
5. Truy cập `http://localhost/VeNe/public/auth/dang-nhap.php`. Cần có tài khoản phù hợp; chỉ dùng dữ liệu mẫu trong môi trường thử nghiệm.

### Nâng cấp CSDL từ 13 lên 12 bảng

Sau migration 011, chạy truy vấn sau trong CSDL cần nâng cấp, trước khi chạy 012:

```sql
SELECT COUNT(*) AS SoBanGhiEmailCu,
       COALESCE(SUM(CASE WHEN h.MaHoaDon IS NOT NULL
         AND (BINARY h.TrangThaiGuiEmail <=> BINARY e.TrangThai)
         AND (h.SoLanThuGuiEmail <=> e.SoLanThu)
         AND (BINARY h.KhoaGuiEmail <=> BINARY e.KhoaGui)
         AND (h.ThoiGianBatDauGuiEmail <=> e.BatDauGuiLuc)
         AND (h.ThoiGianGuiEmail <=> e.DaGuiLuc)
         AND (BINARY h.LoiGuiEmail <=> BINARY e.LoiCuoi)
         THEN 0 ELSE 1 END), 0) AS SoBanGhiSaiLech
FROM email_ve e LEFT JOIN hoadon h ON h.MaHoaDon = e.MaHoaDon;
```

Chỉ chạy `012-remove-email-table.sql` khi số bản ghi sai lệch bằng 0 và đã sao lưu. CSDL đã có 12 bảng không cần chạy lại 011/012.

## Cấu trúc

| Thư mục | Nội dung |
| --- | --- |
| `app/` | Cấu hình, nghiệp vụ, thư viện |
| `public/` | Giao diện, tài nguyên, API |
| `database/` | SQL và migration |
| `scripts/` | Công cụ hỗ trợ |
| `tests/` | Kiểm thử |
| `docs/` | Thông tin thư viện bên thứ ba |

## Lưu ý

Thanh toán SePay Live cần tài khoản và webhook HTTPS được cấu hình đúng; Quick Tunnel chỉ dùng để kiểm thử, không dùng để thu tiền khách hàng thực tế. SMTP cần cấu hình riêng để gửi email. Không đưa bản sao CSDL chứa dữ liệu cá nhân lên GitHub.

Tài liệu tích hợp, kiểm thử và hướng dẫn chi tiết trước khi dọn dẹp được lưu tại [phiên bản b079b90](https://github.com/Huy16112005/VeNe/tree/b079b90040b30e04d9c9b1e067de1e87000b1054/docs) (một số nội dung là hướng dẫn lịch sử, không áp dụng nguyên trạng cho CSDL mới). Xem [thư viện và giấy phép](docs/THIRD_PARTY.md).
