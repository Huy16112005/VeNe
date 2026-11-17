<?php
declare(strict_types=1);
require_once __DIR__.'/../../app/core/ParticipantService.php';
$person=ntgLoginRequired();
$error='';
$notice='';

if(($_SERVER['REQUEST_METHOD']??'GET')==='POST'){
    try{
        verify_csrf();
        $action=(string)($_POST['action']??'');
        if($action==='profile'){
            $name=trim((string)($_POST['name']??''));
            $email=trim((string)($_POST['email']??''));
            $phone=trim((string)($_POST['phone']??''));
            $birthday=trim((string)($_POST['birthday']??''));
            if(mb_strlen($name)<2 || mb_strlen($name)>150)throw new DomainException('Họ tên phải từ 2 đến 150 ký tự.');
            if(!filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($email)>150)throw new DomainException('Email không hợp lệ.');
            if($phone!=='' && !preg_match('/^[0-9+(). -]{8,20}$/D',$phone))throw new DomainException('Số điện thoại không hợp lệ.');
            if($birthday!==''){
                $date=DateTimeImmutable::createFromFormat('!Y-m-d',$birthday);
                if(!$date || $date->format('Y-m-d')!==$birthday || $date>new DateTimeImmutable('today'))
                    throw new DomainException('Ngày sinh không hợp lệ.');
            }
            $stmt=db()->prepare('UPDATE nguoithamgia SET TenNguoiThamGia=?, Email=?, SoDienThoai=?, NgaySinh=? WHERE MaNguoiThamGia=?');
            $stmt->execute([$name,$email,$phone?:null,$birthday?:null,(int)$person['MaNguoiThamGia']]);
            $notice='Đã cập nhật thông tin cá nhân.';
            $person=ntgPerson();
        }elseif($action==='password'){
            $old=(string)($_POST['old_password']??'');
            $new=(string)($_POST['new_password']??'');
            $confirm=(string)($_POST['confirm_password']??'');
            if(strlen($new)<8 || strlen($new)>72)throw new DomainException('Mật khẩu mới phải từ 8 đến 72 ký tự.');
            if($new!==$confirm)throw new DomainException('Xác nhận mật khẩu mới không trùng khớp.');
            $stmt=db()->prepare('SELECT MatKhau FROM taikhoandangnhap WHERE MaTaiKhoan=?');
            $stmt->execute([(int)$person['MaTaiKhoan']]);
            if(!password_verify($old,(string)$stmt->fetchColumn()))throw new DomainException('Mật khẩu hiện tại không đúng.');
            $stmt=db()->prepare('UPDATE taikhoandangnhap SET MatKhau=? WHERE MaTaiKhoan=?');
            $stmt->execute([password_hash($new,PASSWORD_DEFAULT),(int)$person['MaTaiKhoan']]);
            $notice='Đã đổi mật khẩu.';
        }else{
            throw new DomainException('Thao tác không hợp lệ.');
        }
    }catch(DomainException $ex){
        $error=$ex->getMessage();
    }catch(PDOException $ex){
        if((string)$ex->getCode()==='23000')$error='Email này đã được sử dụng.';
        else{error_log((string)$ex);$error='Không thể lưu thông tin lúc này.';}
    }
}
$ntgTitle='Tài khoản';
$ntgActive='tai-khoan';
require __DIR__.'/../../app/views/partials/ntg/header.php';
?>
<div class="ntg-subpage">
<header class="ntg-page-title"><h1>Tài khoản của tôi</h1><p>Quản lý thông tin cá nhân và mật khẩu. Vé điện tử được xem theo từng đơn trong Lịch sử đặt vé.</p></header>
<?php if($error):?><p class="ntg-alert" role="alert"><?=e($error)?></p><?php endif;?>
<?php if($notice):?><p class="ntg-account-success" role="status"><?=e($notice)?></p><?php endif;?>
<div class="ntg-account-grid">
 <section class="ntg-panel">
   <h2>THÔNG TIN CÁ NHÂN</h2>
   <p class="ntg-hint">Tên đăng nhập: <strong><?=e($person['TenDangNhap'])?></strong></p>
   <form method="post" class="ntg-form">
      <?=csrf_field()?><input type="hidden" name="action" value="profile">
      <label>Họ và tên<input name="name" maxlength="150" required value="<?=e($person['TenNguoiThamGia'])?>"></label>
      <label>Email<input type="email" name="email" maxlength="150" required value="<?=e($person['Email'])?>"></label>
      <label>Số điện thoại<input name="phone" maxlength="20" value="<?=e($person['SoDienThoai'])?>"></label>
      <label>Ngày sinh<input type="date" name="birthday" value="<?=e($person['NgaySinh'])?>"></label>
      <button type="submit" class="ntg-primary-button">Lưu thông tin</button>
   </form>
 </section>
 <section class="ntg-panel">
    <h2>ĐỔI MẬT KHẨU</h2>
    <form method="post" class="ntg-form">
       <?=csrf_field()?><input type="hidden" name="action" value="password">
       <label>Mật khẩu hiện tại<input type="password" name="old_password" autocomplete="current-password" required></label>
       <label>Mật khẩu mới<input type="password" name="new_password" minlength="8" maxlength="72" autocomplete="new-password" required></label>
       <label>Xác nhận mật khẩu mới<input type="password" name="confirm_password" minlength="8" maxlength="72" autocomplete="new-password" required></label>
       <button type="submit" class="ntg-primary-button">Đổi mật khẩu</button>
    </form>
    <a class="ntg-secondary-link" href="<?=e(url('ntg/lich-su-dat-ve.php'))?>">Xem lịch sử đặt vé →</a>
 </section>
</div>
</div>
<?php require __DIR__.'/../../app/views/partials/ntg/footer.php'; ?>
