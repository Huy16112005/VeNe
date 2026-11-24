-- VéNè: không cho hai Người tham gia sử dụng cùng một số điện thoại.
-- Chỉ chạy MỘT LẦN trong phpMyAdmin (database ql-su-kien).
-- Email của NTG và tên đăng nhập toàn hệ thống vốn đã có UNIQUE.
-- NULL được cho phép lặp lại (NTG có thể bỏ trống số điện thoại).
--
-- Kiểm tra các số đã trùng trước khi Import migration:
-- SELECT SoDienThoai, COUNT(*) AS SoNguoi
-- FROM nguoithamgia
-- WHERE SoDienThoai IS NOT NULL AND SoDienThoai <> ''
-- GROUP BY SoDienThoai HAVING COUNT(*) > 1;
--
-- Nếu có dòng trùng, cần sửa dữ liệu của các NTG đó trước.
-- Không xóa hoặc tự đổi dữ liệu của người dùng.
-- Nếu xuất hiện lỗi "Duplicate key name" thì chỉ mục đã tồn tại: không cần chạy lại.

ALTER TABLE nguoithamgia
  ADD UNIQUE KEY uq_ntg_phone (SoDienThoai);
