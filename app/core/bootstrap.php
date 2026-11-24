<?php
declare(strict_types=1);
date_default_timezone_set('Asia/Ho_Chi_Minh');
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/OrganizerService.php';
if (PHP_SAPI !== 'cli') header('Cache-Control: no-store');

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_name('VENESESSID');
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off', 'path' => '/']);
    session_start();
}
function e($value): string { return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function url(string $path = ''): string {
    static $base;
    if ($base === null) {
        $configPath = dirname(__DIR__) . '/config/local.php';
        $config = is_file($configPath) ? require $configPath : [];
        $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
        // An empty base_url means auto-detect the /public directory, not the domain root.
        // Include qtv so admin pages resolve assets under /VeNe/public/assets/.
        $configuredBase = trim((string)($config['base_url'] ?? ''));
        $detectedBase = preg_replace('~/(?:btc|auth|ntg|qtv|api)/[^/]+$|/index\\.php$~', '', $script);
        $base = rtrim($configuredBase !== '' ? $configuredBase : (string)$detectedBase, '/');
    }
    return $base . '/' . ltrim($path, '/');
}
function redirect(string $path): void { header('Location: ' . url($path), true, 303); exit; }
function csrf(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(32)); }
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . e(csrf()) . '">'; }
function verify_csrf(): void {
    if (!hash_equals(csrf(), (string)($_POST['csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''))) {
        throw new DomainException('Phiên thao tác đã hết hạn. Vui lòng tải lại trang.');
    }
}
function flash(string $message, string $type = 'success'): void { $_SESSION['flash'] = compact('message', 'type'); }
function money($value): string { return number_format((float)$value, 0, ',', '.') . ' đ'; }
function date_vi(?string $value): string { return $value ? date('d/m/Y H:i', strtotime($value)) : '—'; }
function organizer(): array {
    $id = (int)($_SESSION['account_id'] ?? 0);
    if (!$id) redirect('auth/dang-nhap.php');
    $stmt = db()->prepare('SELECT b.*, t.TenDangNhap FROM bantochuc b JOIN taikhoandangnhap t ON t.MaTaiKhoan=b.MaTaiKhoan WHERE t.MaTaiKhoan=? AND t.VaiTro=?');
    $stmt->execute([$id, 'BAN_TO_CHUC']);
    $user = $stmt->fetch();
    if (!$user) { http_response_code(403); exit('Tài khoản không có quyền ban tổ chức.'); }
    return $user;
}
function service(): OrganizerService {
    static $service;
    if (!$service) { $user = organizer(); $service = new OrganizerService(db(), (int)$user['MaBanToChuc']); }
    return $service;
}
function page_start(string $title, string $active): void {
    $user = organizer();
    require dirname(__DIR__) . '/views/partials/btc/header.php';
}
function page_end(): void { echo '</main></div><script src="' . e(url('assets/js/btc/app.js')) . '" defer></script></body></html>'; }
function page_error(Throwable $error): void {
    http_response_code($error instanceof DomainException ? 422 : 500);
    if (!($error instanceof DomainException)) error_log((string)$error);
    $message = $error instanceof DomainException ? $error->getMessage() : 'Không thể kết nối hoặc xử lý dữ liệu. Kiểm tra cấu hình database trong app/config/local.php và hướng dẫn README.';
    echo '<!doctype html><html lang="vi"><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title>VéNè</title><body style="font-family:system-ui;background:#f6f7fb;color:#16213e;padding:40px"><h1>VéNè</h1><p>' . e($message) . '</p><a href="' . e(url('btc/danh-sach-su-kien.php')) . '">Về danh sách sự kiện</a></body></html>';
}
set_exception_handler('page_error');
