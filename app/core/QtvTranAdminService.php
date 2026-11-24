<?php
declare(strict_types=1);
require_once __DIR__ . '/VeneMailer.php';

/** Nghiệp vụ của quản trị viên: tài khoản, loại sự kiện, thống kê. */
final class AdminService
{
    public function __construct(private PDO $db, private int $adminAccountId = 0) {}

    public static function eventStatusLabel(int $status): string
    {
        return [0 => 'Sắp diễn ra', 1 => 'Đang diễn ra', 2 => 'Đã kết thúc'][$status] ?? 'Không rõ';
    }

    // ================= Loại sự kiện =================

    public function eventTypes(): array
    {
        return $this->db->query(
            'SELECT l.MaLoaiSuKien, l.TenLoaiSuKien, l.MoTa, COUNT(s.MaSuKien) AS SoSuKien
             FROM loaisukien l LEFT JOIN sukien s ON s.MaLoaiSuKien = l.MaLoaiSuKien
             GROUP BY l.MaLoaiSuKien, l.TenLoaiSuKien, l.MoTa
             ORDER BY l.TenLoaiSuKien'
        )->fetchAll();
    }

    /** $id = 0: thêm mới; $id > 0: cập nhật. */
    public function saveEventType(int $id, string $name, string $description): void
    {
        $name = trim((string)preg_replace('/\s+/u', ' ', $name));
        $description = trim($description);
        if ($name === '') throw new DomainException('Vui lòng nhập tên loại sự kiện.');
        if (mb_strlen($name) > 150) throw new DomainException('Tên loại sự kiện tối đa 150 ký tự.');
        if (mb_strlen($description) > 1000) throw new DomainException('Mô tả tối đa 1000 ký tự.');

        $stmt = $this->db->prepare('SELECT COUNT(*) FROM loaisukien WHERE TenLoaiSuKien = ? AND MaLoaiSuKien <> ?');
        $stmt->execute([$name, $id]);
        if ((int)$stmt->fetchColumn() > 0) throw new DomainException('Loại sự kiện “' . $name . '” đã tồn tại.');

        if ($id > 0) {
            $stmt = $this->db->prepare('SELECT COUNT(*) FROM loaisukien WHERE MaLoaiSuKien = ?');
            $stmt->execute([$id]);
            if (!(int)$stmt->fetchColumn()) throw new DomainException('Không tìm thấy loại sự kiện.');
            $this->db->prepare('UPDATE loaisukien SET TenLoaiSuKien = ?, MoTa = ? WHERE MaLoaiSuKien = ?')
                ->execute([$name, $description ?: null, $id]);
        } else {
            $this->db->prepare('INSERT INTO loaisukien (TenLoaiSuKien, MoTa) VALUES (?, ?)')
                ->execute([$name, $description ?: null]);
        }
    }

    public function deleteEventType(int $id): void
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM sukien WHERE MaLoaiSuKien = ?');
        $stmt->execute([$id]);
        if ((int)$stmt->fetchColumn() > 0) throw new DomainException('Không thể xóa: đã có sự kiện thuộc loại này.');
        $stmt = $this->db->prepare('DELETE FROM loaisukien WHERE MaLoaiSuKien = ?');
        $stmt->execute([$id]);
        if (!$stmt->rowCount()) throw new DomainException('Không tìm thấy loại sự kiện.');
    }

    // ================= Tài khoản =================

    public function accounts(array $filters = []): array
    {
        $sql = 'SELECT t.MaTaiKhoan, t.TenDangNhap, t.VaiTro,
                       COALESCE(b.TenBanToChuc, n.TenNguoiThamGia) AS HoTen,
                       COALESCE(b.Email, n.Email) AS Email,
                       COALESCE(b.SoDienThoai, n.SoDienThoai) AS SoDienThoai
                FROM taikhoandangnhap t
                LEFT JOIN bantochuc b ON b.MaTaiKhoan = t.MaTaiKhoan
                LEFT JOIN nguoithamgia n ON n.MaTaiKhoan = t.MaTaiKhoan
                WHERE 1 = 1';
        $params = [];
        $role = (string)($filters['role'] ?? '');
        if (in_array($role, [ROLE_ADMIN, ROLE_ORGANIZER, ROLE_ATTENDEE], true)) {
            $sql .= ' AND t.VaiTro = ?';
            $params[] = $role;
        }
        $q = trim((string)($filters['q'] ?? ''));
        if ($q !== '') {
            $like = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $q) . '%';
            $sql .= " AND (t.TenDangNhap LIKE ? ESCAPE '!' OR COALESCE(b.TenBanToChuc, n.TenNguoiThamGia, '') LIKE ? ESCAPE '!' OR COALESCE(b.Email, n.Email, '') LIKE ? ESCAPE '!')";
            array_push($params, $like, $like, $like);
        }
        $stmt = $this->db->prepare($sql . ' ORDER BY t.MaTaiKhoan DESC');
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Generate a unique username and temporary password, then email credentials.
     * The account is committed only after the SMTP server accepts the email.
     * $d: role, email (recipient), and for organizers name, phone.
     * Returns non-sensitive details for the confirmation banner.
     */
    public function createAccount(array $d): array
    {
        $role = (string)($d['role'] ?? '');
        if (!in_array($role, [ROLE_ORGANIZER, ROLE_ADMIN], true)) {
            throw new DomainException('Vai trò không hợp lệ.');
        }

        $name = trim((string)preg_replace('/\s+/u', ' ', (string)($d['name'] ?? '')));
        $email = trim((string)($d['email'] ?? ''));
        $phone = trim((string)($d['phone'] ?? ''));
        if ($err = validate_email($email)) throw new DomainException($err);
        if ($role === ROLE_ORGANIZER) {
            if ($name === '' || mb_strlen($name) > 150) {
                throw new DomainException('Tên ban tổ chức bắt buộc, tối đa 150 ký tự.');
            }
            if ($phone !== '' && !preg_match('/^0[0-9]{9}$/D', $phone)) {
                throw new DomainException('Số điện thoại phải gồm đúng 10 chữ số và bắt đầu bằng 0.');
            }
            $stmt = $this->db->prepare('SELECT COUNT(*) FROM bantochuc WHERE Email = ?');
            $stmt->execute([$email]);
            if ((int)$stmt->fetchColumn() > 0) {
                throw new DomainException('Email này đã được dùng bởi một ban tổ chức khác.');
            }
        }

        // Fail before making DB changes when outgoing mail is not configured.
        new VeneMailer();

        $prefix = $role === ROLE_ORGANIZER ? 'btc_' : 'qtv_';
        $username = '';
        $check = $this->db->prepare('SELECT 1 FROM taikhoandangnhap WHERE TenDangNhap = ?');
        for ($attempt = 0; $attempt < 10; $attempt++) {
            $candidate = $prefix . bin2hex(random_bytes(5));
            $check->execute([$candidate]);
            if (!$check->fetchColumn()) {
                $username = $candidate;
                break;
            }
        }
        if ($username === '') throw new DomainException('Chưa thể tạo tên đăng nhập duy nhất. Vui lòng thử lại.');
        // Strong one-time password; only its hash is stored in the database.
        $password = 'Vn' . bin2hex(random_bytes(10)) . '7!';

        $this->db->beginTransaction();
        try {
            $this->db->prepare('INSERT INTO taikhoandangnhap (TenDangNhap, MatKhau, VaiTro) VALUES (?, ?, ?)')
                ->execute([$username, password_hash($password, PASSWORD_DEFAULT), $role]);
            $id = (int)$this->db->lastInsertId();
            if ($role === ROLE_ORGANIZER) {
                $this->db->prepare('INSERT INTO bantochuc (TenBanToChuc, Email, SoDienThoai, MaTaiKhoan) VALUES (?, ?, ?, ?)')
                    ->execute([$name, $email, $phone ?: null, $id]);
            } else {
                $this->db->prepare('INSERT INTO quantrivien (MaTaiKhoan) VALUES (?)')->execute([$id]);
            }

            // SMTP failures roll back both account and profile, avoiding a user
            // that cannot retrieve their generated credentials.
            veneEmailNewAccount($email, $username, $password, $role, $name);
            $this->db->commit();
            return ['id' => $id, 'username' => $username, 'email' => $email];
        } catch (Throwable $ex) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            if ($ex instanceof PDOException && (string)$ex->getCode() === '23000') {
                throw new DomainException('Tên đăng nhập hoặc email đã tồn tại. Vui lòng thử lại.');
            }
            throw $ex;
        }
    }

    /** Chỉ đổi mật khẩu QTV khi biết mật khẩu hiện tại của chính tài khoản đó. */
    public function resetPassword(int $id, string $currentPassword, string $newPassword): void
    {
        if ($id <= 0) throw new DomainException('Tài khoản không hợp lệ.');
        if ($err = validate_password($newPassword)) throw new DomainException($err);

        $stmt = $this->db->prepare('SELECT VaiTro, MatKhau FROM taikhoandangnhap WHERE MaTaiKhoan = ?');
        $stmt->execute([$id]);
        $account = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$account) throw new DomainException('Không tìm thấy tài khoản.');
        if ($account['VaiTro'] !== ROLE_ADMIN) {
            throw new DomainException('Chỉ được đổi mật khẩu tài khoản Quản trị viên.');
        }
        if (!password_verify($currentPassword, (string)$account['MatKhau'])) {
            throw new DomainException('Mật khẩu hiện tại không đúng.');
        }
        if (password_verify($newPassword, (string)$account['MatKhau'])) {
            throw new DomainException('Mật khẩu mới phải khác mật khẩu hiện tại.');
        }

        // Không ghi đè nếu mật khẩu đã bị thay đổi sau bước kiểm tra.
        $stmt = $this->db->prepare(
            'UPDATE taikhoandangnhap SET MatKhau = ? WHERE MaTaiKhoan = ? AND VaiTro = ? AND MatKhau = ?'
        );
        $stmt->execute([password_hash($newPassword, PASSWORD_DEFAULT), $id, ROLE_ADMIN, $account['MatKhau']]);
        if ($stmt->rowCount() !== 1) {
            throw new DomainException('Mật khẩu đã thay đổi. Vui lòng thử lại.');
        }
    }

    public function deleteAccount(int $id): void
    {
        if ($id === $this->adminAccountId) throw new DomainException('Bạn không thể xóa chính tài khoản đang đăng nhập.');
        $stmt = $this->db->prepare('SELECT VaiTro FROM taikhoandangnhap WHERE MaTaiKhoan = ?');
        $stmt->execute([$id]);
        $role = $stmt->fetchColumn();
        if ($role === false) throw new DomainException('Không tìm thấy tài khoản.');

        if ($role === ROLE_ADMIN) {
            if ((int)$this->db->query("SELECT COUNT(*) FROM taikhoandangnhap WHERE VaiTro = '" . ROLE_ADMIN . "'")->fetchColumn() <= 1) {
                throw new DomainException('Phải còn ít nhất một quản trị viên.');
            }
            $table = 'quantrivien';
        } elseif ($role === ROLE_ORGANIZER) {
            $stmt = $this->db->prepare('SELECT COUNT(*) FROM sukien s JOIN bantochuc b ON b.MaBanToChuc = s.MaBanToChuc WHERE b.MaTaiKhoan = ?');
            $stmt->execute([$id]);
            if ((int)$stmt->fetchColumn() > 0) throw new DomainException('Không thể xóa: ban tổ chức này đã tạo sự kiện.');
            $table = 'bantochuc';
        } else {
            $stmt = $this->db->prepare('SELECT COUNT(*) FROM dangky d JOIN nguoithamgia n ON n.MaNguoiThamGia = d.MaNguoiThamGia WHERE n.MaTaiKhoan = ?');
            $stmt->execute([$id]);
            if ((int)$stmt->fetchColumn() > 0) throw new DomainException('Không thể xóa: người tham gia này đã có đăng ký vé.');
            $table = 'nguoithamgia';
        }

        $this->db->beginTransaction();
        try {
            $this->db->prepare("DELETE FROM {$table} WHERE MaTaiKhoan = ?")->execute([$id]);
            $this->db->prepare('DELETE FROM taikhoandangnhap WHERE MaTaiKhoan = ?')->execute([$id]);
            $this->db->commit();
        } catch (Throwable $ex) {
            $this->db->rollBack();
            throw $ex;
        }
    }

    // ================= Tổng quan & thống kê =================

    private function scalar(string $sql): int|float
    {
        $v = $this->db->query($sql)->fetchColumn();
        return is_numeric($v) ? $v + 0 : 0;
    }

    public function overview(): array
    {
        return [
            'accounts' => $this->scalar('SELECT COUNT(*) FROM taikhoandangnhap'),
            'admins' => $this->scalar("SELECT COUNT(*) FROM taikhoandangnhap WHERE VaiTro = 'QUAN_TRI_VIEN'"),
            'organizers' => $this->scalar("SELECT COUNT(*) FROM taikhoandangnhap WHERE VaiTro = 'BAN_TO_CHUC'"),
            'attendees' => $this->scalar("SELECT COUNT(*) FROM taikhoandangnhap WHERE VaiTro = 'NGUOI_THAM_GIA'"),
            'events' => $this->scalar('SELECT COUNT(*) FROM sukien'),
            'published' => $this->scalar('SELECT COUNT(*) FROM sukien WHERE DaDang = 1'),
            'eventTypes' => $this->scalar('SELECT COUNT(*) FROM loaisukien'),
            'registrations' => $this->scalar("SELECT COUNT(*) FROM dangky d JOIN hoadon h ON h.MaHoaDon=d.MaHoaDon WHERE h.TrangThaiThanhToan<>'DA_HUY'"),
            'revenue' => $this->scalar("SELECT COALESCE(SUM(TongTien), 0) FROM hoadon WHERE TrangThaiThanhToan = 'DA_THANH_TOAN'"),
            'latest' => $this->db->query(
                'SELECT t.MaTaiKhoan, t.TenDangNhap, t.VaiTro, COALESCE(b.TenBanToChuc, n.TenNguoiThamGia) AS HoTen
                 FROM taikhoandangnhap t
                 LEFT JOIN bantochuc b ON b.MaTaiKhoan = t.MaTaiKhoan
                 LEFT JOIN nguoithamgia n ON n.MaTaiKhoan = t.MaTaiKhoan
                 ORDER BY t.MaTaiKhoan DESC LIMIT 5'
            )->fetchAll(),
        ];
    }

    public function statistics(): array
    {
        return [
            'byType' => $this->db->query(
                'SELECT l.TenLoaiSuKien AS Ten, COUNT(s.MaSuKien) AS SoLuong
                 FROM loaisukien l LEFT JOIN sukien s ON s.MaLoaiSuKien = l.MaLoaiSuKien
                 GROUP BY l.MaLoaiSuKien, l.TenLoaiSuKien ORDER BY SoLuong DESC, l.TenLoaiSuKien'
            )->fetchAll(),
            'byStatus' => $this->db->query('SELECT TrangThaiSuKien AS TrangThai, COUNT(*) AS SoLuong FROM sukien GROUP BY TrangThaiSuKien')->fetchAll(PDO::FETCH_KEY_PAIR),
            'topEvents' => $this->db->query(
                'SELECT s.MaSuKien, s.TenSuKien, COUNT(d.MaDangKy) AS SoDangKy
                 FROM sukien s LEFT JOIN dangky d ON d.MaSuKien = s.MaSuKien
                     AND EXISTS (SELECT 1 FROM hoadon h WHERE h.MaHoaDon=d.MaHoaDon AND h.TrangThaiThanhToan<>\'DA_HUY\')
                 GROUP BY s.MaSuKien, s.TenSuKien ORDER BY SoDangKy DESC, s.TenSuKien LIMIT 5'
            )->fetchAll(),
            'checkedIn' => $this->scalar('SELECT COUNT(*) FROM ve WHERE TrangThaiCheckin = 1'),
            'tickets' => $this->scalar("SELECT COUNT(*) FROM ve v JOIN dangky d ON d.MaVe=v.MaVe JOIN hoadon h ON h.MaHoaDon=d.MaHoaDon WHERE h.TrangThaiThanhToan<>'DA_HUY'"),
        ];
    }
}
