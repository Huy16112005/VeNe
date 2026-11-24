-- VéNè: bổ sung danh mục sự kiện, giữ nguyên mã và dữ liệu hiện có.
-- Chọn CSDL ql-su-kien trước khi chạy. Có thể chạy lại tuần tự an toàn.
SET NAMES utf8mb4;
START TRANSACTION;
INSERT INTO loaisukien (TenLoaiSuKien, MoTa)
SELECT 'Âm nhạc', 'Chương trình biểu diễn âm nhạc'
WHERE NOT EXISTS (SELECT 1 FROM loaisukien WHERE TRIM(TenLoaiSuKien) = 'Âm nhạc');

INSERT INTO loaisukien (TenLoaiSuKien, MoTa)
SELECT 'Hội thảo', 'Diễn đàn và hội thảo'
WHERE NOT EXISTS (SELECT 1 FROM loaisukien WHERE TRIM(TenLoaiSuKien) = 'Hội thảo');

INSERT INTO loaisukien (TenLoaiSuKien, MoTa)
SELECT 'Nghệ thuật', 'Hoạt động nghệ thuật và sáng tạo'
WHERE NOT EXISTS (SELECT 1 FROM loaisukien WHERE TRIM(TenLoaiSuKien) = 'Nghệ thuật');

INSERT INTO loaisukien (TenLoaiSuKien, MoTa)
SELECT 'Thể thao', 'Giải đấu và hoạt động thể thao'
WHERE NOT EXISTS (SELECT 1 FROM loaisukien WHERE TRIM(TenLoaiSuKien) = 'Thể thao');

INSERT INTO loaisukien (TenLoaiSuKien, MoTa)
SELECT 'Ẩm thực', 'Ngày hội và trải nghiệm ẩm thực'
WHERE NOT EXISTS (SELECT 1 FROM loaisukien WHERE TRIM(TenLoaiSuKien) = 'Ẩm thực');

INSERT INTO loaisukien (TenLoaiSuKien, MoTa)
SELECT 'Workshop', 'Hoạt động thực hành và trải nghiệm'
WHERE NOT EXISTS (SELECT 1 FROM loaisukien WHERE TRIM(TenLoaiSuKien) = 'Workshop');

INSERT INTO loaisukien (TenLoaiSuKien, MoTa)
SELECT 'Lễ hội', 'Lễ hội văn hóa và cộng đồng'
WHERE NOT EXISTS (SELECT 1 FROM loaisukien WHERE TRIM(TenLoaiSuKien) = 'Lễ hội');

INSERT INTO loaisukien (TenLoaiSuKien, MoTa)
SELECT 'Triển lãm', 'Trưng bày và triển lãm'
WHERE NOT EXISTS (SELECT 1 FROM loaisukien WHERE TRIM(TenLoaiSuKien) = 'Triển lãm');

INSERT INTO loaisukien (TenLoaiSuKien, MoTa)
SELECT 'Giáo dục', 'Chương trình học tập và hướng nghiệp'
WHERE NOT EXISTS (SELECT 1 FROM loaisukien WHERE TRIM(TenLoaiSuKien) = 'Giáo dục');

INSERT INTO loaisukien (TenLoaiSuKien, MoTa)
SELECT 'Giải trí', 'Chương trình vui chơi và giải trí'
WHERE NOT EXISTS (SELECT 1 FROM loaisukien WHERE TRIM(TenLoaiSuKien) = 'Giải trí');
COMMIT;
