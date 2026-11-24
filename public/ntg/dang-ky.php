<?php
declare(strict_types=1);
require_once __DIR__.'/../../app/core/ParticipantService.php';
require_once __DIR__.'/../../app/core/AuthService.php';
require_once __DIR__.'/../../app/core/ParticipantIdentityService.php';
if($current=authCurrent())redirect(authHome($current['VaiTro']));
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
    try{
        verify_csrf();
        $name=trim((string)($_POST['name']??''));
        $user=trim((string)($_POST['username']??''));
        $email=trim((string)($_POST['email']??''));
        $phone=trim((string)($_POST['phone']??''));
        $password=(string)($_POST['password']??'');
        if(mb_strlen($name)<2 || mb_strlen($name)>150)throw new DomainException('Tên người tham gia phải từ 2 đến 150 ký tự.');
        if(!preg_match('/^[A-Za-z0-9_.-]{4,50}$/D',$user))throw new DomainException('Tên đăng nhập phải có 4–50 ký tự, chỉ gồm chữ không dấu, số và dấu . _ -.');
        if(!filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($email)>150)throw new DomainException('Email không hợp lệ.');
        if($phone!=='' && !preg_match('/^[0-9]{8,11}$/D',$phone))throw new DomainException('Số điện thoại phải có 8–11 chữ số và không chứa chữ hoặc ký tự khác.');
        if(strlen($password)<8 || strlen($password)>72)throw new DomainException('Mật khẩu cần từ 8 đến 72 ký tự.');
        $pdo=db();
        ntgAssertIdentityAvailable($pdo,$user,$email,$phone?:null);
        $pdo->beginTransaction();
        try{
            $stmt=$pdo->prepare("INSERT INTO taikhoandangnhap (TenDangNhap,MatKhau,VaiTro) VALUES (?,?,'NGUOI_THAM_GIA')");
            $stmt->execute([$user,password_hash($password,PASSWORD_DEFAULT)]);
            $account=(int)$pdo->lastInsertId();
            $stmt=$pdo->prepare('INSERT INTO nguoithamgia (TenNguoiThamGia,Email,SoDienThoai,MaTaiKhoan) VALUES (?,?,?,?)');
            $stmt->execute([$name,$email,$phone?:null,$account]);
            $pdo->commit();
        }catch(Throwable $ex){if($pdo->inTransaction())$pdo->rollBack();throw $ex;}
        session_regenerate_id(true);$_SESSION['account_id']=$account;$_SESSION['ntg_account_id']=$account;
        $_SESSION['csrf']=bin2hex(random_bytes(32));
        redirect(!empty($_SESSION['ntg_draft'])?'ntg/xac-nhan-dat-ve.php':'ntg/kham-pha-su-kien.php');
    }catch(PDOException $ex){
        if((string)$ex->getCode()==='23000')$error='Tên đăng nhập, email hoặc số điện thoại đã được sử dụng.';
        else {error_log((string)$ex);$error='Không thể tạo tài khoản lúc này.';}
    }catch(DomainException $ex){$error=$ex->getMessage();}
}
$ntgTitle='Đăng ký người tham gia';
require __DIR__.'/../../app/views/partials/ntg/header.php';
?>
<section class="ntg-subpage ntg-auth"><div class="ntg-panel">
<h1>Tạo tài khoản VéNè</h1><p>Đăng ký để nhận vé điện tử và theo dõi đơn đặt vé.</p>
<?php if($error):?><p class="ntg-alert" role="alert"><?=e($error)?></p><?php endif;?>
<form method="post" class="ntg-form"><?=csrf_field()?>
<label>Họ và tên<input name="name" maxlength="150" required value="<?=e($_POST['name']??'')?>"></label>
<label>Tên đăng nhập<input name="username" minlength="4" maxlength="50" pattern="[A-Za-z0-9_.-]{4,50}" title="Từ 4 đến 50 ký tự, gồm chữ không dấu, số và các dấu . _ -" autocomplete="username" required value="<?=e($_POST['username']??'')?>"></label>
<label>Email<input type="email" name="email" maxlength="150" required value="<?=e($_POST['email']??'')?>"></label>
<label>Số điện thoại<input type="tel" name="phone" inputmode="numeric" autocomplete="tel-national" minlength="8" maxlength="11" pattern="[0-9]{8,11}" title="Chỉ nhập 8–11 chữ số, không có dấu cách hay ký tự đặc biệt." value="<?=e($_POST['phone']??'')?>"></label>
<label>Mật khẩu (ít nhất 8 ký tự)<input type="password" name="password" minlength="8" maxlength="72" autocomplete="new-password" required></label>
<button type="submit" class="ntg-primary-button">Tạo tài khoản</button></form>
<p>Đã có tài khoản? <a class="ntg-purple" href="<?=e(url('ntg/dang-nhap.php'))?>">Đăng nhập</a>.</p>
</div></section>
<?php require __DIR__.'/../../app/views/partials/ntg/footer.php'; ?>
