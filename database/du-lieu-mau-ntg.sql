-- VéNè: DỮ LIỆU MẪU CHỈ DÙNG TRÊN CSDL TEST (MySQL/MariaDB)
-- Trước khi import hãy backup database ql-su-kien.
-- Yêu cầu đã có tài khoản BTC 'btc_test' và dòng tương ứng trong bantochuc.
-- NTG thử: ntg_demo / 123456. Không dùng trên server thật!
-- Dùng ID lớn cố định; INSERT IGNORE cho phép chạy lại mà không nhân đôi.
-- Ảnh minh họa lấy từ thiết kế Figma, có trong repo assets/images/ntg.
SET NAMES utf8mb4;
START TRANSACTION;

SET @btc_id := (
 SELECT b.MaBanToChuc FROM bantochuc b
 JOIN taikhoandangnhap a ON a.MaTaiKhoan=b.MaTaiKhoan
 WHERE a.TenDangNhap='btc_test' AND a.VaiTro='BAN_TO_CHUC' LIMIT 1
);

INSERT IGNORE INTO loaisukien (MaLoaiSuKien,TenLoaiSuKien,MoTa) VALUES
 (91001,'Âm nhạc','Chương trình biểu diễn âm nhạc'),
 (91002,'Nghệ thuật','Triển lãm nghệ thuật và sáng tạo'),
 (91003,'Hội thảo','Diễn đàn và hội thảo');

INSERT IGNORE INTO sukien
 (MaSuKien,TenSuKien,NoiDungMoTa,ThoiGianBatDau,ThoiGianKetThuc,SoVeToiDa,CoMienPhi,
 AnhSuKien,AnhSoDoChonNgoi,DiaDiemToChuc,TrangThaiSuKien,DaDang,MaLoaiSuKien,MaBanToChuc)
VALUES
 (91001,'Đêm nhạc Chạm Mây','Đêm nhạc với những giai điệu cảm xúc, quy tụ các nghệ sĩ trẻ. Có hai loại vé: VIP và Tiêu chuẩn.',
  DATE_ADD(NOW(),INTERVAL 24 DAY),DATE_ADD(NOW(),INTERVAL 24 DAY)+INTERVAL 3 HOUR,
  170,0,'assets/images/ntg/the-su-kien-1.jpg',NULL,'TP. Hồ Chí Minh',0,1,91001,@btc_id),
 (91002,'Triển lãm Sắc Màu','Triển lãm trưng bày các tác phẩm nghệ thuật của các họa sĩ trẻ. Miễn phí đăng ký.',
  DATE_ADD(NOW(),INTERVAL 32 DAY),DATE_ADD(NOW(),INTERVAL 32 DAY)+INTERVAL 8 HOUR,
  100,1,'assets/images/ntg/the-su-kien-2.jpg',NULL,'Hà Nội',0,1,91002,@btc_id),
 (91003,'Diễn đàn Sáng Tạo','Không gian kết nối ý tưởng và chia sẻ kinh nghiệm cùng diễn giả.',
  DATE_ADD(NOW(),INTERVAL 43 DAY),DATE_ADD(NOW(),INTERVAL 43 DAY)+INTERVAL 7 HOUR,
  90,0,'assets/images/ntg/the-su-kien-3.jpg',NULL,'Đà Nẵng',0,1,91003,@btc_id),
 (91004,'Sự kiện nháp chỉ BTC thấy','Mẫu sự kiện chưa công khai; NTG không được hiển thị.',
  DATE_ADD(NOW(),INTERVAL 51 DAY),DATE_ADD(NOW(),INTERVAL 51 DAY)+INTERVAL 2 HOUR,
  50,1,NULL,NULL,'Cần Thơ',0,0,91002,@btc_id);

INSERT IGNORE INTO loaive (MaLoaiVe,TenLoaiVe,MoTa,GiaVe,SoLuongVe,MaSuKien) VALUES
 (92001,'Vé VIP','Khu vực gần sân khấu, có quà tặng',599000,50,91001),
 (92002,'Vé Tiêu chuẩn','Khu vực tiêu chuẩn',299000,120,91001),
 (92003,'Vé tham quan miễn phí','Vé tham dự triển lãm',0,100,91002),
 (92004,'Vé diễn đàn','Vé tham gia diễn đàn',150000,90,91003),
 (92005,'Vé nháp','Chưa được công khai',0,50,91004);

-- Mật khẩu thử nghiệm 123456 đã được băm bằng PHP password_hash().
INSERT INTO taikhoandangnhap (TenDangNhap,MatKhau,VaiTro)
SELECT 'ntg_demo','$2y$10$UPLzCPj13mWhtKr4mT1PI.C/KcXQLUIQd8NXMe..Ho5GKKNXsm1la','NGUOI_THAM_GIA'
WHERE NOT EXISTS(SELECT 1 FROM taikhoandangnhap WHERE TenDangNhap='ntg_demo');

SET @account_id := (SELECT MaTaiKhoan FROM taikhoandangnhap WHERE TenDangNhap='ntg_demo' AND VaiTro='NGUOI_THAM_GIA' LIMIT 1);

INSERT INTO nguoithamgia (TenNguoiThamGia,Email,SoDienThoai,MaTaiKhoan)
SELECT 'Nguyễn Văn An','ntg-demo@vene.test','0900000001',@account_id
WHERE @account_id IS NOT NULL AND NOT EXISTS(
 SELECT 1 FROM nguoithamgia WHERE MaTaiKhoan=@account_id
);
SET @person_id := (SELECT MaNguoiThamGia FROM nguoithamgia WHERE MaTaiKhoan=@account_id LIMIT 1);

-- Đơn có phí được XÁC NHẬN GIẢ LẬP để xem UI/QR; KHÔNG phải giao dịch VNPay thật.
INSERT IGNORE INTO hoadon (MaHoaDon,TongTien,TrangThaiThanhToan,NgayLap,MaGiaoDich,ThoiGianThanhToan) VALUES
 (93001,598000,'DA_THANH_TOAN',NOW(),'DEMO-PAID-93001',NOW()),
 (93002,0,'DA_THANH_TOAN',NOW(),'DEMO-FREE-93002',NOW()),
 (93003,299000,'CHO_THANH_TOAN',NOW(),NULL,NULL);

INSERT IGNORE INTO ve (MaVe,TenVe,MaLoaiVe,MaSuKien,MaQR,TrangThaiCheckin) VALUES
 (94001,'Vé Tiêu chuẩn',92002,91001,'VENE-VE-94001',0),
 (94002,'Vé Tiêu chuẩn',92002,91001,'VENE-VE-94002',0),
 (94003,'Vé tham quan miễn phí',92003,91002,'VENE-VE-94003',0),
 (94004,'Vé Tiêu chuẩn',92002,91001,'VENE-VE-94004',0);

INSERT IGNORE INTO dangky (MaDangKy,MaNguoiThamGia,MaSuKien,MaVe,MaHoaDon)
SELECT 95001,@person_id,91001,94001,93001 WHERE @person_id IS NOT NULL;
INSERT IGNORE INTO dangky (MaDangKy,MaNguoiThamGia,MaSuKien,MaVe,MaHoaDon)
SELECT 95002,@person_id,91001,94002,93001 WHERE @person_id IS NOT NULL;
INSERT IGNORE INTO dangky (MaDangKy,MaNguoiThamGia,MaSuKien,MaVe,MaHoaDon)
SELECT 95003,@person_id,91002,94003,93002 WHERE @person_id IS NOT NULL;
INSERT IGNORE INTO dangky (MaDangKy,MaNguoiThamGia,MaSuKien,MaVe,MaHoaDon)
SELECT 95004,@person_id,91001,94004,93003 WHERE @person_id IS NOT NULL;

COMMIT;

-- Kết quả kỳ vọng: 3 sự kiện công khai, 1 chưa công khai.
-- ntg_demo xem 2 đơn đã thanh toán với 3 QR, 1 đơn đang chờ thanh toán.
