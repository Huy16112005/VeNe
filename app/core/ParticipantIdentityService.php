<?php
declare(strict_types=1);

/**
 * Kiểm tra dữ liệu định danh của NTG trước khi tạo/sửa tài khoản.
 * Họ tên và ngày sinh không phải định danh duy nhất: nhiều người có thể trùng.
 * DB có UNIQUE cho TenDangNhap, Email, và migration 006 cho SoDienThoai
 * để chống trùng ngay cả khi nhiều yêu cầu được gửi cùng lúc.
 */
function ntgAssertIdentityAvailable(PDO $pdo, string $username, string $email, ?string $phone, int $excludeAccountId = 0): void
{
    $stmt = $pdo->prepare('SELECT 1 FROM taikhoandangnhap WHERE TenDangNhap = ? AND MaTaiKhoan <> ? LIMIT 1');
    $stmt->execute([$username, $excludeAccountId]);
    if ($stmt->fetchColumn() !== false) {
        throw new DomainException('Tên đăng nhập đã tồn tại. Vui lòng chọn tên khác.');
    }

    $stmt = $pdo->prepare('SELECT 1 FROM nguoithamgia WHERE Email = ? AND MaTaiKhoan <> ? LIMIT 1');
    $stmt->execute([$email, $excludeAccountId]);
    if ($stmt->fetchColumn() !== false) {
        throw new DomainException('Email đã được sử dụng bởi người tham gia khác.');
    }

    if ($phone !== null && $phone !== '') {
        // Dữ liệu cũ đôi khi có dấu cách, chấm, +...; so sánh dạng số
        // để số mới không thể trùng dù cách viết khác nhau.
        $stmt = $pdo->prepare(
            "SELECT 1 FROM nguoithamgia
             WHERE REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(SoDienThoai,
                ' ', ''), '.', ''), '-', ''), '+', ''), '(', ''), ')', '') = ?
               AND MaTaiKhoan <> ? LIMIT 1"
        );
        $stmt->execute([$phone, $excludeAccountId]);
        if ($stmt->fetchColumn() !== false) {
            throw new DomainException('Số điện thoại đã được sử dụng bởi người tham gia khác.');
        }
    }
}
