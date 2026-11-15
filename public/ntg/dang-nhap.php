<?php
declare(strict_types=1);
require_once __DIR__.'/../../app/core/ParticipantService.php';
if(ntgPerson()) redirect('ntg/kham-pha-su-kien.php');
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
    try{
        verify_csrf();
        $tries=array_filter($_SESSION['ntg_attempts']??[],fn($t)=>$t>time()-300);
        if(count($tries)>=10)throw new DomainException('Bạn đã thử quá nhiều lần. Vui lòng đợi 5 phút.');
        $tries[]=time();$_SESSION['ntg_attempts']=$tries;
        $q=db()->prepare("SELECT a.* FROM taikhoandangnhap a
          JOIN nguoithamgia n ON n.MaTaiKhoan=a.MaTaiKhoan
          WHERE a.TenDangNhap=? AND a.VaiTro='NGUOI_THAM_GIA'");
        $q->execute([trim((string)($_POST['username']??''))]);$a=$q->fetch();
        if(!$a || !password_verify((string)($_POST['password']??''),(string)$a['MatKhau']))throw new DomainException('Tên đăng nhập hoặc mật khẩu không đúng.');
        session_regenerate_id(true);$_SESSION['ntg_account_id']=(int)$a['MaTaiKhoan'];
        $_SESSION['csrf']=bin2hex(random_bytes(32));unset($_SESSION['ntg_attempts']);
        redirect(!empty($_SESSION['ntg_draft'])?'ntg/xac-nhan-dat-ve.php':'ntg/kham-pha-su-kien.php');
    }catch(DomainException $ex){$error=$ex->getMessage();}
}
$ntgTitle='Đăng nhập người tham gia';
require __DIR__.'/../../app/views/partials/ntg/header.php';
?>
<section class="ntg-subpage ntg-auth">
<div class="ntg-panel"><h1>Đăng nhập người tham gia</h1>
<p>Đăng nhập để đặt vé và xem vé điện tử của bạn.</p>
<?php if($error):?><p class="ntg-alert" role="alert"><?=e($error)?></p><?php endif;?>
<form method="post" class="ntg-form"><?=csrf_field()?>
<label>Tên đăng nhập<input name="username" autocomplete="username" required maxlength="100" value="<?=e($_POST['username']??'')?>"></label>
<label>Mật khẩu<input type="password" name="password" autocomplete="current-password" required></label>
<button class="ntg-primary-button" type="submit">Đăng nhập</button></form>
<p>Chưa có tài khoản? <a class="ntg-purple" href="<?=e(url('ntg/dang-ky.php'))?>">Đăng ký tại đây</a>.</p>
</div></section>
<?php require __DIR__.'/../../app/views/partials/ntg/footer.php'; ?>
