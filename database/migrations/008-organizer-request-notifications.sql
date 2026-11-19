-- VeNe: notification to signed-in attendees after an organizer request is submitted.
-- Run ONCE in phpMyAdmin after migrations 005 (thongbao_ntg) and 007 (yeucau_btc).
-- Does not remove old notifications, tickets or applications.
ALTER TABLE thongbao_ntg
  MODIFY COLUMN Loai ENUM('VE_EMAIL', 'SU_KIEN_CAP_NHAT', 'YEU_CAU_BTC') NOT NULL,
  ADD COLUMN MaYeuCau INT UNSIGNED DEFAULT NULL AFTER MaHoaDon,
  ADD UNIQUE KEY uq_thongbao_ntg_yeucau (MaNguoiThamGia, Loai, MaYeuCau),
  ADD CONSTRAINT fk_thongbao_ntg_yeucau
    FOREIGN KEY (MaYeuCau) REFERENCES yeucau_btc (MaYeuCau)
    ON DELETE SET NULL ON UPDATE CASCADE;
