-- VéNè: thông báo cho Người tham gia (email vé, cập nhật sự kiện).
-- Chạy một lần sau 004-ticket-email-outbox.sql, trên database ql-su-kien.
-- Không sửa hay xóa dữ liệu đăng ký, vé hoặc hóa đơn.
CREATE TABLE IF NOT EXISTS thongbao_ntg (
  MaThongBao BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  MaNguoiThamGia INT(11) NOT NULL,
  MaSuKien INT(11) DEFAULT NULL,
  MaHoaDon INT(11) DEFAULT NULL,
  Loai VARCHAR(32) NOT NULL, -- Dùng chung cho tất cả loại thông báo, không phải ALTER mỗi lần thêm loại
  TieuDe VARCHAR(255) NOT NULL,
  NoiDung TEXT NOT NULL,
  DaDoc TINYINT(1) NOT NULL DEFAULT 0,
  TaoLuc DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  DocLuc DATETIME DEFAULT NULL,
  PRIMARY KEY (MaThongBao),
  KEY idx_thongbao_ntg_moi (MaNguoiThamGia, DaDoc, TaoLuc),
  KEY idx_thongbao_ntg_sukien (MaSuKien),
  UNIQUE KEY uniq_thongbao_email (MaNguoiThamGia, Loai, MaHoaDon),
  CONSTRAINT fk_thongbao_ntg_nguoi FOREIGN KEY (MaNguoiThamGia)
    REFERENCES nguoithamgia (MaNguoiThamGia) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_thongbao_ntg_sukien FOREIGN KEY (MaSuKien)
    REFERENCES sukien (MaSuKien) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT fk_thongbao_ntg_hoadon FOREIGN KEY (MaHoaDon)
    REFERENCES hoadon (MaHoaDon) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
