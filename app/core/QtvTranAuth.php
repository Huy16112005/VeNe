<?php
declare(strict_types=1);

/**
 * Xác thực + phân quyền (Trân - QTV + Auth).
 * Session dùng chung với các phần khác: $_SESSION['account_id'].
 * Các trang của người khác chỉ cần gọi: require_login(ROLE_ORGANIZER) / require_login(ROLE_ATTENDEE).
 */

const ROLE_ADMIN = 'QUAN_TRI_VIEN';
const ROLE_ORGANIZER = 'BAN_TO_CHUC';
const ROLE_ATTENDEE = 'NGUOI_THAM_GIA';

function role_label(string $role): string
{
    return [ROLE_ADMIN => 'Quản trị viên', ROLE_ORGANIZER => 'Ban tổ chức', ROLE_ATTENDEE => 'Người tham gia'][$role] ?? $role;
}

/** Trang mặc định sau khi đăng nhập theo vai trò. */
function role_home(string $role): string
{
    return match ($role) {
        ROLE_ADMIN => 'qtv/tong-quan.php',
        ROLE_ORGANIZER => 'btc/tong-quan.php',
        default => 'ntg/kham-pha-su-kien.php',
    };
}

/** Tài khoản đang đăng nhập (null nếu chưa đăng nhập). */
function current_account(): ?array
{
    static $cache = false;
    $id = (int)($_SESSION['account_id'] ?? 0);
    if (!$id) return null;
    if (is_array($cache) && (int)$cache['MaTaiKhoan'] === $id) return $cache;
    $stmt = db()->prepare(
        'SELECT t.MaTaiKhoan, t.TenDangNhap, t.VaiTro,
                COALESCE(b.TenBanToChuc, n.TenNguoiThamGia, t.TenDangNhap) AS TenHienThi
         FROM taikhoandangnhap t
         LEFT JOIN bantochuc b ON b.MaTaiKhoan = t.MaTaiKhoan
         LEFT JOIN nguoithamgia n ON n.MaTaiKhoan = t.MaTaiKhoan
         WHERE t.MaTaiKhoan = ?'
    );
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if (!$row) { unset($_SESSION['account_id']); return null; }
    return $cache = $row;
}

/** Bắt buộc đăng nhập; nếu truyền vai trò thì chỉ các vai trò đó được vào. */
function require_login(string ...$roles): array
{
    $account = current_account();
    if (!$account) {
        flash('Vui lòng đăng nhập để tiếp tục.', 'info');
        redirect('auth/dang-nhap.php');
    }
    if ($roles && !in_array($account['VaiTro'], $roles, true)) forbidden($account);
    return $account;
}

function forbidden(array $account): never
{
    http_response_code(403);
    echo '<!doctype html><html lang="vi"><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title>Không có quyền · VéNè</title>'
        . '<body style="font-family:system-ui;background:#f6f7fb;color:#16213e;padding:40px"><h1>403 · Không có quyền truy cập</h1>'
        . '<p>Tài khoản <strong>' . e($account['TenDangNhap']) . '</strong> (' . e(role_label($account['VaiTro'])) . ') không được phép vào trang này.</p>'
        . '<a href="' . e(url(role_home($account['VaiTro']))) . '">Về trang của bạn</a></body></html>';
    exit;
}

function login_account(array $account): void
{
    session_regenerate_id(true);
    $_SESSION = ['account_id' => (int)$account['MaTaiKhoan'], 'csrf' => bin2hex(random_bytes(32))];
}

function logout_account(): void
{
    $_SESSION = [];
    session_destroy();
}

/** Giới hạn 10 lần thử / 5 phút trên mỗi phiên (nên đặt thêm rate-limit ở máy chủ khi triển khai thật). */
function login_throttle_guard(): void
{
    $attempts = array_values(array_filter($_SESSION['login_attempts'] ?? [], fn($t) => $t > time() - 300));
    if (count($attempts) >= 10) throw new DomainException('Bạn đã thử quá nhiều lần. Vui lòng đợi 5 phút.');
    $attempts[] = time();
    $_SESSION['login_attempts'] = $attempts;
}

// ---------- Kiểm tra dữ liệu đầu vào (trả về thông báo lỗi hoặc null) ----------

function validate_username(string $v): ?string
{
    if (!preg_match('/^[A-Za-z0-9_.-]{4,50}$/', $v)) return 'Tên đăng nhập 4–50 ký tự, chỉ gồm chữ không dấu, số, dấu . _ -';
    return null;
}

function validate_password(string $v): ?string
{
    if (strlen($v) < 8) return 'Mật khẩu phải có ít nhất 8 ký tự.';
    if (strlen($v) > 72) return 'Mật khẩu tối đa 72 ký tự.';
    if (!preg_match('/[A-Za-z]/', $v) || !preg_match('/\d/', $v)) return 'Mật khẩu phải gồm cả chữ và số.';
    return null;
}

function validate_email(string $v): ?string
{
    if ($v === '' || mb_strlen($v) > 150 || !filter_var($v, FILTER_VALIDATE_EMAIL)) return 'Email không hợp lệ.';
    return null;
}

function validate_phone(string $v, bool $required = false): ?string
{
    if ($v === '') return $required ? 'Vui lòng nhập số điện thoại.' : null;
    if (!preg_match('/^(?:\+84|0)\d{9}$/', $v)) return 'Số điện thoại không hợp lệ (VD: 0912345678).';
    return null;
}

/**
 * Đăng ký tài khoản người tham gia.
 * Trả về mảng lỗi theo từng trường; mảng rỗng nghĩa là đã tạo thành công.
 */
function register_attendee(array $d, string $password, string $confirm): array
{
    $errors = [];
    $name = trim((string)preg_replace('/\s+/u', ' ', (string)($d['name'] ?? '')));
    $email = trim((string)($d['email'] ?? ''));
    $phone = preg_replace('/[\s.]/', '', (string)($d['phone'] ?? ''));
    $birthday = trim((string)($d['birthday'] ?? ''));
    $username = trim((string)($d['username'] ?? ''));

    if (mb_strlen($name) < 2 || mb_strlen($name) > 150) $errors['name'] = 'Họ và tên phải từ 2 đến 150 ký tự.';
    if ($err = validate_email($email)) $errors['email'] = $err;
    if ($err = validate_phone($phone)) $errors['phone'] = $err;
    if ($birthday !== '') {
        $date = DateTime::createFromFormat('Y-m-d', $birthday);
        if (!$date || $date->format('Y-m-d') !== $birthday || $birthday > date('Y-m-d') || $birthday < '1900-01-01') $errors['birthday'] = 'Ngày sinh không hợp lệ.';
    }
    if ($err = validate_username($username)) $errors['username'] = $err;
    if ($err = validate_password($password)) $errors['password'] = $err;
    elseif ($password !== $confirm) $errors['password_confirm'] = 'Mật khẩu nhập lại không khớp.';
    if ($errors) return $errors;

    $pdo = db();
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM taikhoandangnhap WHERE TenDangNhap = ?');
    $stmt->execute([$username]);
    if ((int)$stmt->fetchColumn() > 0) $errors['username'] = 'Tên đăng nhập đã được sử dụng.';
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM nguoithamgia WHERE Email = ?');
    $stmt->execute([$email]);
    if ((int)$stmt->fetchColumn() > 0) $errors['email'] = 'Email đã được sử dụng.';
    if ($errors) return $errors;

    $pdo->beginTransaction();
    try {
        $pdo->prepare('INSERT INTO taikhoandangnhap (TenDangNhap, MatKhau, VaiTro) VALUES (?, ?, ?)')
            ->execute([$username, password_hash($password, PASSWORD_DEFAULT), ROLE_ATTENDEE]);
        $accountId = (int)$pdo->lastInsertId();
        $pdo->prepare('INSERT INTO nguoithamgia (TenNguoiThamGia, NgaySinh, Email, SoDienThoai, MaTaiKhoan) VALUES (?, ?, ?, ?, ?)')
            ->execute([$name, $birthday ?: null, $email, $phone ?: null, $accountId]);
        $pdo->commit();
    } catch (Throwable $ex) {
        $pdo->rollBack();
        if ($ex instanceof PDOException && (string)$ex->getCode() === '23000') return ['username' => 'Tên đăng nhập hoặc email đã được sử dụng.'];
        throw $ex;
    }
    return [];
}

// ---------- Layout khu vực quản trị viên ----------

/** Mở trang QTV: kiểm tra quyền + in header/sidebar. Trả về tài khoản QTV. */
function qtv_page_start(string $title, string $active, array $styles = []): array
{
    $user = require_login(ROLE_ADMIN);
    require dirname(__DIR__) . '/views/partials/qtv/header.php';
    return $user;
}

function qtv_page_end(): void
{
    echo '</main></div><script src="' . e(url('assets/js/common/app.js')) . '" defer></script></body></html>';
}
