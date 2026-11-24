-- VéNè: chuẩn bị thanh toán chuyển khoản THẬT qua SePay Live.
-- Không tạo bảng mới và không tự bật nhận tiền thật.
-- Nhập sau migration 002 (ThanhToanBatDauLuc).
-- Chạy lại an toàn khi đã có các cột/chỉ mục mang tên bên dưới.

SET @vene_live_column := (
 SELECT COUNT(*) FROM information_schema.COLUMNS
 WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='hoadon' AND COLUMN_NAME='KenhThanhToan'
);
SET @vene_live_sql := IF(
 @vene_live_column=0,
 'ALTER TABLE hoadon ADD COLUMN KenhThanhToan VARCHAR(32) NULL DEFAULT NULL AFTER ThanhToanBatDauLuc',
 'SELECT 1'
);
PREPARE vene_live_stmt FROM @vene_live_sql;
EXECUTE vene_live_stmt;
DEALLOCATE PREPARE vene_live_stmt;

-- Unique transaction reference prevents reusing one bank transaction for
-- two different invoices even if two webhook requests race simultaneously.
-- Existing NULL references remain valid for unpaid orders.
-- If old data contains duplicate non-NULL references, clean up safely first.
SET @vene_live_index := (
 SELECT COUNT(*) FROM information_schema.STATISTICS
 WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='hoadon'
   AND INDEX_NAME='uniq_hoadon_ma_giao_dich'
);
SET @vene_live_sql := IF(
 @vene_live_index=0,
 'ALTER TABLE hoadon ADD UNIQUE KEY uniq_hoadon_ma_giao_dich (MaGiaoDich)',
 'SELECT 1'
);
PREPARE vene_live_stmt FROM @vene_live_sql;
EXECUTE vene_live_stmt;
DEALLOCATE PREPARE vene_live_stmt;
