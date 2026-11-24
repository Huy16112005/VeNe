<?php
declare(strict_types=1);
require_once __DIR__ . '/../../app/core/AuthService.php';
$account=authCurrent();
if($account) redirect(authHome($account['VaiTro']));
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
    try {
        verify_csrf();
        $attempts=array_values(array_filter($_SESSION['login_attempts']??[],static fn($t)=>$t>time()-300));
        if(count($attempts)>=10)throw new DomainException('Đã thử đăng nhập quá nhiều lần. Vui lòng thử lại sau 5 phút.');
        $attempts[]=time();$_SESSION['login_attempts']=$attempts;
        $account=authLogin((string)($_POST['username']??''),(string)($_POST['password']??''));
        unset($_SESSION['login_attempts']);
        if($account['VaiTro']==='NGUOI_THAM_GIA' && !empty($_SESSION['ntg_draft'])){
            redirect('ntg/xac-nhan-dat-ve.php');
        }
        redirect(authHome($account['VaiTro']));
    } catch(DomainException $ex){$error=$ex->getMessage();}
}
?><!doctype html>
<html lang="vi">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Đăng nhập · VéNè</title>
<link rel="icon" type="image/png" href="<?= e(url('assets/images/logo-vene.png')) ?>">

<link rel="stylesheet" href="<?=e(url('assets/css/auth/dang-nhap.css'))?>"></head>
<body><main class="login-shell">
<section class="login-card">
 <a class="brand" href="<?=e(url('index.php'))?>"><span class="brand-mark" style="background:transparent;position:relative;flex-shrink:0;overflow:hidden" aria-hidden="true"><img src="<?= e(url('assets/images/logo-vene.png')) ?>" alt="" style="position:absolute;top:50%;left:50%;width:160%;height:160%;max-width:none;object-fit:contain;transform:translate(-50%,-50%)"></span> VéNè</a>
 <h1>Chào mừng đến VéNè</h1>
 <p class="hint">Đăng nhập để truy cập khu vực dành cho bạn.</p>
 <?php if($error):?><div class="notice error" role="alert"><?=e($error)?></div><?php endif;?>
 <form method="post">
 <?=csrf_field()?>
 <label>Tên đăng nhập<input type="text" name="username" autocomplete="username" maxlength="100" required value="<?=e($_POST['username']??'')?>"></label>
 <label>Mật khẩu<input type="password" name="password" autocomplete="current-password" required></label>
 <button type="submit">Đăng nhập</button>
 </form>
 <p class="hint">Bạn chưa có tài khoản người tham gia? <a href="<?=e(url('ntg/dang-ky.php'))?>">Đăng ký tại đây</a>.</p>
</section></main></body></html>
