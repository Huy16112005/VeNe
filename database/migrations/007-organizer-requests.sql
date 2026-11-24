-- VéNè: yêu cầu trở thành Ban tổ chức gửi từ footer trang NTG.
-- Chạy một lần trên CSDL ql-su-kien bằng phpMyAdmin > Import.
-- Chỉ thêm bảng; KHÔNG tự cấp tài khoản hoặc thay đổi dữ liệu cũ.
CREATE TABLE IF NOT EXISTS yeucau_btc (
  MaYeuCau INT UNSIGNED NOT NULL AUTO_INCREMENT,
  TenBanToChuc VARCHAR(150) NOT NULL,
  NguoiLienHe VARCHAR(150) NOT NULL,
  Email VARCHAR(150) NOT NULL,
  SoDienThoai VARCHAR(10) NOT NULL,
  KenhXacMinh VARCHAR(255) DEFAULT NULL,
  GioiThieu VARCHAR(1000) NOT NULL,
  TrangThai ENUM('CHO_DUYET','DANG_XU_LY','DA_CAP','TU_CHOI') NOT NULL DEFAULT 'CHO_DUYET',
  MaTaiKhoanDuocCap INT(11) DEFAULT NULL,
  TaoLuc DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  XuLyLuc DATETIME DEFAULT NULL,
  PRIMARY KEY (MaYeuCau),
  KEY idx_yeucau_btc_trangthai (TrangThai, TaoLuc),
  KEY idx_yeucau_btc_email (Email),
  CONSTRAINT fk_yeucau_btc_taikhoan FOREIGN KEY (MaTaiKhoanDuocCap)
    REFERENCES taikhoandangnhap (MaTaiKhoan) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
