-- VéNè: bổ sung giới thiệu cho hồ sơ Ban tổ chức.
-- Chạy một lần trong CSDL ql-su-kien, sau khi sao lưu.
ALTER TABLE bantochuc
  ADD COLUMN GioiThieu TEXT NULL AFTER SoDienThoai;
