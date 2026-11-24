-- VéNè: trạng thái gửi vé điện tử qua email, 1 dòng / 1 hóa đơn.
-- Chạy MỘT LẦN trong phpMyAdmin của CSDL VéNè trước khi sử dụng chức năng gửi vé.
-- Không chỉnh sửa các hóa đơn, vé hay trạng thái thanh toán hiện có.
CREATE TABLE IF NOT EXISTS email_ve (
  MaHoaDon INT(11) NOT NULL,
  TrangThai ENUM('CHUA_GUI','DANG_GUI','DA_GUI','LOI') NOT NULL DEFAULT 'CHUA_GUI',
  SoLanThu INT UNSIGNED NOT NULL DEFAULT 0,
  KhoaGui CHAR(32) DEFAULT NULL,
  BatDauGuiLuc DATETIME DEFAULT NULL,
  DaGuiLuc DATETIME DEFAULT NULL,
  LoiCuoi VARCHAR(500) DEFAULT NULL,
  PRIMARY KEY (MaHoaDon),
  CONSTRAINT fk_email_ve_hoadon FOREIGN KEY (MaHoaDon)
    REFERENCES hoadon (MaHoaDon) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
