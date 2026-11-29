-- VeNe: Chuan hoa co so du lieu tu 13 bang thanh 12 bang.
-- Yeu cau: Da chay cac migration truoc do.
-- Sao luu CSDL va dung cac tien trinh ghi du lieu truoc khi chay.
-- Chi chay mot lan.

-- 1. Bo sung thuoc tinh quan ly email ve vao hoa don.

ALTER TABLE `hoadon`
    ADD COLUMN `TrangThaiGuiEmail`
        ENUM('CHUA_GUI','DANG_GUI','DA_GUI','LOI')
        NOT NULL DEFAULT 'CHUA_GUI',
    ADD COLUMN `SoLanThuGuiEmail`
        INT UNSIGNED NOT NULL DEFAULT 0,
    ADD COLUMN `KhoaGuiEmail`
        CHAR(32) DEFAULT NULL,
    ADD COLUMN `ThoiGianBatDauGuiEmail`
        DATETIME DEFAULT NULL,
    ADD COLUMN `ThoiGianGuiEmail`
        DATETIME DEFAULT NULL,
    ADD COLUMN `LoiGuiEmail`
        VARCHAR(500) DEFAULT NULL;

-- 2. Chuyen du lieu email cu sang hoa don.

UPDATE `hoadon` AS h
INNER JOIN `email_ve` AS e
    ON h.MaHoaDon = e.MaHoaDon
SET
    h.TrangThaiGuiEmail = e.TrangThai,
    h.SoLanThuGuiEmail = e.SoLanThu,
    h.KhoaGuiEmail = e.KhoaGui,
    h.ThoiGianBatDauGuiEmail = e.BatDauGuiLuc,
    h.ThoiGianGuiEmail = e.DaGuiLuc,
    h.LoiGuiEmail = e.LoiCuoi;

-- 3. Chuan hoa ten hai bang.

RENAME TABLE
    `yeucau_btc` TO `hosodangkybantochuc`,
    `thongbao_ntg` TO `thongbao`;

-- 4. Xoa bang email cu sau khi da chuyen
-- va kiem tra day du du lieu.
-- Tam thoi chua kich hoat lenh nay.

-- DROP TABLE `email_ve`;

