<?php
require_once __DIR__ . '/../../app/core/bootstrap.php';
if (!empty($_SESSION['account_id'])) { organizer(); redirect('btc/tong-quan.php'); }
$error='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    try {
        verify_csrf();
        // Per-session throttle; deploy behind a rate-limiting reverse proxy for public hosting.
        $attempts=$_SESSION['login_attempts']??[];$attempts=array_values(array_filter($attempts,fn($t)=>$t>time()-300));
        if(count($attempts)>=10) throw new DomainException('Bạn đã thử quá nhiều lần. Vui lòng đợi 5 phút.');
        $attempts[]=time();$_SESSION['login_attempts']=$attempts;
        $stmt=db()->prepare('SELECT t.* FROM taikhoandangnhap t JOIN bantochuc b ON b.MaTaiKhoan=t.MaTaiKhoan WHERE t.TenDangNhap=? AND t.VaiTro=?');
        $stmt->execute([trim((string)($_POST['username']??'')),'BAN_TO_CHUC']);$account=$stmt->fetch();
        if(!$account || !password_verify((string)($_POST['password']??''),$account['MatKhau'])) throw new DomainException('Tên đăng nhập hoặc mật khẩu không đúng.');
        session_regenerate_id(true);$_SESSION=['account_id'=>(int)$account['MaTaiKhoan'],'csrf'=>bin2hex(random_bytes(32))];redirect('btc/tong-quan.php');
    } catch(DomainException $ex){$error=$ex->getMessage();}
}
?><!doctype html><html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Đăng nhập ban tổ chức · VéNè</title><link rel="stylesheet" href="<?= e(url('assets/css/btc/quan-ly-su-kien.css')) ?>"></head><body><main class="login-shell"><section class="login-card"><a class="brand" href="<?= e(url('index.php')) ?>"><span class="brand-mark">V</span> VéNè</a><h1>Chào mừng ban tổ chức</h1><p class="hint">Đăng nhập để quản lý sự kiện của bạn.</p><?php if($error): ?><p class="notice error" role="alert"><?= e($error) ?></p><?php endif; ?><form method="post"><?= csrf_field() ?><label>Tên đăng nhập<input name="username" autocomplete="username" required maxlength="100" value="<?= e($_POST['username']??'') ?>"></label><label>Mật khẩu<input type="password" name="password" autocomplete="current-password" required></label><button>Đăng nhập</button></form><p class="hint">Liên hệ quản trị viên để được cấp tài khoản ban tổ chức.</p></section></main></body></html>
