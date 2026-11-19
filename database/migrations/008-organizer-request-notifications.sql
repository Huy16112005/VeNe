-- VéNè: tận dụng bảng thongbao_ntg để báo NTG đã gửi yêu cầu BTC.
-- KHÔNG tạo bảng mới; chỉ mở rộng bảng thông báo đã có.
-- Cần có thongbao_ntg (005) và yeucau_btc (007) trước khi chạy.
-- Có thể nhập lại file an toàn nếu trước đó đã chạy phiên bản 008 cũ.
--
-- Dùng VARCHAR thay ENUM để các loại thông báo mới sau này
-- không phải thay đổi cấu trúc cơ sở dữ liệu.
ALTER TABLE thongbao_ntg
  MODIFY COLUMN Loai VARCHAR(32) NOT NULL;

-- Tạo liên kết tới đúng yêu cầu BTC để người gửi xem lại trạng thái.
-- Kiểm tra trước khi thêm để tương thích cả hệ thống đã từng import 008.
SET @vene_col_exists := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'thongbao_ntg'
    AND COLUMN_NAME = 'MaYeuCau'
);
SET @vene_sql := IF(
  @vene_col_exists = 0,
  'ALTER TABLE thongbao_ntg ADD COLUMN MaYeuCau INT UNSIGNED NULL AFTER MaHoaDon',
  'SELECT 1'
);
PREPARE vene_stmt FROM @vene_sql;
EXECUTE vene_stmt;
DEALLOCATE PREPARE vene_stmt;

SET @vene_index_exists := (
  SELECT COUNT(*) FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'thongbao_ntg'
    AND INDEX_NAME = 'uq_thongbao_ntg_yeucau'
);
SET @vene_sql := IF(
  @vene_index_exists = 0,
  'ALTER TABLE thongbao_ntg ADD UNIQUE KEY uq_thongbao_ntg_yeucau (MaNguoiThamGia, Loai, MaYeuCau)',
  'SELECT 1'
);
PREPARE vene_stmt FROM @vene_sql;
EXECUTE vene_stmt;
DEALLOCATE PREPARE vene_stmt;

SET @vene_fk_exists := (
  SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
  WHERE CONSTRAINT_SCHEMA = DATABASE()
    AND TABLE_NAME = 'thongbao_ntg'
    AND CONSTRAINT_NAME = 'fk_thongbao_ntg_yeucau'
    AND CONSTRAINT_TYPE = 'FOREIGN KEY'
);
SET @vene_sql := IF(
  @vene_fk_exists = 0,
  'ALTER TABLE thongbao_ntg ADD CONSTRAINT fk_thongbao_ntg_yeucau FOREIGN KEY (MaYeuCau) REFERENCES yeucau_btc (MaYeuCau) ON DELETE SET NULL ON UPDATE CASCADE',
  'SELECT 1'
);
PREPARE vene_stmt FROM @vene_sql;
EXECUTE vene_stmt;
DEALLOCATE PREPARE vene_stmt;
