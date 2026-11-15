-- Optional performance indexes for the existing MySQL/MariaDB schema; run once.
-- No table/column change is required for the organizer module.
CREATE INDEX idx_sukien_owner_start ON sukien (MaBanToChuc, ThoiGianBatDau);
CREATE INDEX idx_ve_event_qr ON ve (MaSuKien, MaQR);
CREATE INDEX idx_dangky_event_person ON dangky (MaSuKien, MaNguoiThamGia);
