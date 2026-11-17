<?php
declare(strict_types=1);
require_once __DIR__ . '/../../app/core/bootstrap.php';
$user=organizer();
$error='';$success='';
$mode=in_array((string)($_GET['mode']??''),['edit','password'],true)?(string)$_GET['mode']:'view';
if (($_SERVER['REQUEST_METHOD']??'GET')==='POST') {
    try {
        verify_csrf();
        $action=(string)($_POST['action']??'');
        if ($action==='profile') {
            $mode='edit';
            $name=trim((string)($_POST['name']??''));
            $email=trim((string)($_POST['email']??''));
            $phone=trim((string)($_POST['phone']??''));
            $intro=trim((string)($_POST['intro']??''));
            if (mb_strlen($name)<2 || mb_strlen($name)>150) throw new DomainException('Tên ban tổ chức phải từ 2 đến 150 ký tự.');
            if (!filter_var($email,FILTER_VALIDATE_EMAIL) || mb_strlen($email)>150) throw new DomainException('Email không hợp lệ.');
            if ($phone!=='' && !preg_match('/^[0-9+(). -]{8,20}$/D',$phone)) throw new DomainException('Số điện thoại không hợp lệ.');
            if (mb_strlen($intro)>1000) throw new DomainException('Giới thiệu ban tổ chức không được vượt quá 1000 ký tự.');
            $stmt=db()->prepare('UPDATE bantochuc SET TenBanToChuc=?, Email=?, SoDienThoai=?, GioiThieu=? WHERE MaBanToChuc=? AND MaTaiKhoan=?');
            $stmt->execute([$name,$email,$phone?:null,$intro?:null,(int)$user['MaBanToChuc'],(int)$user['MaTaiKhoan']]);
            $success='Đã cập nhật thông tin ban tổ chức.';
            $mode='view';
            $user=organizer();
        } elseif($action==='password') {
            $mode='password';
            $current=(string)($_POST['current_password']??'');
            $password=(string)($_POST['new_password']??'');
            $confirm=(string)($_POST['confirm_password']??'');
            if (strlen($password)<8 || strlen($password)>72) throw new DomainException('Mật khẩu mới phải từ 8 đến 72 ký tự.');
            if ($password!==$confirm) throw new DomainException('Xác nhận mật khẩu mới không khớp.');
            $stmt=db()->prepare('SELECT MatKhau FROM taikhoandangnhap WHERE MaTaiKhoan=?');
            $stmt->execute([(int)$user['MaTaiKhoan']]);
            $hash=$stmt->fetchColumn();
            if (!$hash || !password_verify($current,(string)$hash)) throw new DomainException('Mật khẩu hiện tại không đúng.');
            $stmt=db()->prepare('UPDATE taikhoandangnhap SET MatKhau=? WHERE MaTaiKhoan=?');
            $stmt->execute([password_hash($password,PASSWORD_DEFAULT),(int)$user['MaTaiKhoan']]);
            $success='Đã đổi mật khẩu.';
            $mode='view';
        } else {
            throw new DomainException('Thao tác không hợp lệ.');
        }
    } catch (DomainException $ex) {
        $error=$ex->getMessage();
    } catch (PDOException $ex) {
        if ((string)$ex->getCode()==='23000') $error='Email đã được sử dụng.';
        else { error_log((string)$ex); $error='Không thể lưu thông tin. Kiểm tra migration 003 và kết nối CSDL.'; }
    }
}
page_start('Tài khoản Ban tổ chức','account');
?>
<h1 class="btc-account-title">Tài khoản Ban tổ chức</h1>
<?php if($error):?><div class="notice error" role="alert"><?=e($error)?></div><?php endif;?>
<?php if($success):?><div class="notice" role="status"><?=e($success)?></div><?php endif;?>
<section class="panel btc-account-panel">
  <div class="btc-account-heading">
    <h2 class="section-title">THÔNG TIN BAN TỔ CHỨC</h2>
    <?php if($mode!=='edit'):?><a class="button secondary" href="<?=e(url('btc/tai-khoan.php?mode=edit'))?>">Chỉnh sửa thông tin</a><?php endif;?>
  </div>
  <?php if($mode==='edit'):?>
  <form method="post" class="form-grid btc-account-form"><?=csrf_field()?><input type="hidden" name="action" value="profile">
    <label class="full">Tên đăng nhập<input value="<?=e($user['TenDangNhap'])?>" disabled></label>
    <label class="full">Tên ban tổ chức *<input name="name" maxlength="150" required value="<?=e($user['TenBanToChuc'])?>"></label>
    <label class="full">Email *<input type="email" name="email" maxlength="150" required value="<?=e($user['Email'])?>"></label>
    <label class="full">Số điện thoại<input name="phone" maxlength="20" value="<?=e($user['SoDienThoai'])?>"></label>
    <label class="full">Giới thiệu ban tổ chức<textarea name="intro" maxlength="1000" rows="5" placeholder="Giới thiệu ngắn về ban tổ chức..."><?=e($user['GioiThieu']??'')?></textarea></label>
    <div class="full form-actions"><a class="button secondary" href="<?=e(url('btc/tai-khoan.php'))?>">Hủy</a><button type="submit">Lưu thông tin</button></div>
  </form>
  <?php else:?>
  <dl class="btc-account-details">
    <div><dt>Tên đăng nhập</dt><dd><?=e($user['TenDangNhap'])?></dd></div>
    <div><dt>Tên ban tổ chức</dt><dd><?=e($user['TenBanToChuc'])?></dd></div>
    <div><dt>Email</dt><dd><?=e($user['Email'])?></dd></div>
    <div><dt>Số điện thoại</dt><dd><?=e($user['SoDienThoai']?:'Chưa cập nhật')?></dd></div>
    <div><dt>Giới thiệu ban tổ chức</dt><dd><?=nl2br(e($user['GioiThieu']?:'Chưa cập nhật'))?></dd></div>
  </dl>
  <?php endif;?>
</section>
<section class="panel btc-account-panel">
  <div class="btc-account-heading">
    <h2 class="section-title">BẢO MẬT TÀI KHOẢN</h2>
    <?php if($mode!=='password'):?><a class="button secondary" href="<?=e(url('btc/tai-khoan.php?mode=password'))?>">Đổi mật khẩu</a><?php endif;?>
  </div>
  <?php if($mode==='password'):?>
    <form method="post" class="form-grid btc-account-form"><?=csrf_field()?><input type="hidden" name="action" value="password">
      <label class="full">Mật khẩu hiện tại *<input type="password" name="current_password" autocomplete="current-password" required></label>
      <label class="full">Mật khẩu mới *<input type="password" name="new_password" autocomplete="new-password" minlength="8" maxlength="72" required></label>
      <label class="full">Nhập lại mật khẩu mới *<input type="password" name="confirm_password" autocomplete="new-password" minlength="8" maxlength="72" required></label>
      <div class="full form-actions"><a class="button secondary" href="<?=e(url('btc/tai-khoan.php'))?>">Hủy</a><button type="submit">Xác nhận đổi mật khẩu</button></div>
    </form>
  <?php else:?>
    <p class="btc-account-security-note">Mật khẩu của bạn được bảo vệ. Chọn Đổi mật khẩu khi muốn cập nhật.</p>
  <?php endif;?>
</section>
<?php page_end(); ?>
