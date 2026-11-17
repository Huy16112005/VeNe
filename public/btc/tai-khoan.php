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
<div class="btc-profile-page">
  <header class="btc-profile-title">
    <h1>Tài khoản Ban tổ chức</h1>
    <p>Quản lý thông tin Ban tổ chức và bảo mật tài khoản.</p>
  </header>
  <?php if($error):?><div class="notice error" role="alert"><?=e($error)?></div><?php endif;?>
  <?php if($success):?><div class="notice" role="status"><?=e($success)?></div><?php endif;?>

  <section class="panel btc-profile-hero">
    <div class="btc-profile-avatar" aria-hidden="true">
      <svg viewBox="0 0 48 48" width="48" height="48" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="17" cy="16" r="6"/><circle cx="34" cy="18" r="5"/><path d="M5 37c0-8 6-12 12-12s12 4 12 12v2H5zM31 29c5-1 12 3 12 10H33"/></svg>
    </div>
    <div class="btc-profile-identity">
      <h2><?=e($user['TenBanToChuc'])?></h2>
      <span class="btc-profile-tag">Ban tổ chức</span>
    </div>
    <?php if($mode!=='edit'):?>
      <a class="button btc-profile-edit-button" href="<?=e(url('btc/tai-khoan.php?mode=edit'))?>">✎ &nbsp;Chỉnh sửa thông tin</a>
    <?php endif;?>
  </section>

  <section class="panel btc-profile-card">
    <div class="btc-profile-section-heading">
      <span class="btc-profile-section-icon" aria-hidden="true">ⓘ</span>
      <h2>Thông tin chi tiết</h2>
    </div>
    <?php if($mode==='edit'):?>
      <form method="post" class="form-grid btc-account-form"><?=csrf_field()?><input type="hidden" name="action" value="profile">
        <label class="full">Tên đăng nhập<input value="<?=e($user['TenDangNhap'])?>" disabled></label>
        <label class="full">Tên ban tổ chức *<input name="name" maxlength="150" required value="<?=e(($_POST['action']??'')==='profile'?($_POST['name']??$user['TenBanToChuc']):$user['TenBanToChuc'])?>"></label>
        <label class="full">Email *<input type="email" name="email" maxlength="150" required value="<?=e(($_POST['action']??'')==='profile'?($_POST['email']??$user['Email']):$user['Email'])?>"></label>
        <label class="full">Số điện thoại<input name="phone" maxlength="20" value="<?=e(($_POST['action']??'')==='profile'?($_POST['phone']??$user['SoDienThoai']):$user['SoDienThoai'])?>"></label>
        <label class="full">Giới thiệu ban tổ chức<textarea name="intro" maxlength="1000" rows="5" placeholder="Giới thiệu ngắn về ban tổ chức..."><?=e(($_POST['action']??'')==='profile'?($_POST['intro']??$user['GioiThieu']):($user['GioiThieu']??''))?></textarea></label>
        <div class="full form-actions"><a class="button secondary" href="<?=e(url('btc/tai-khoan.php'))?>">Hủy</a><button type="submit">Lưu thông tin</button></div>
      </form>
    <?php else:?>
      <dl class="btc-profile-details">
        <div class="btc-profile-detail-row">
          <span class="btc-profile-detail-icon" aria-hidden="true">♙</span>
          <dt>Tên đăng nhập</dt><dd><?=e($user['TenDangNhap'])?></dd>
        </div>
        <div class="btc-profile-detail-row">
          <span class="btc-profile-detail-icon" aria-hidden="true">✉</span>
          <dt>Email</dt><dd><?=e($user['Email'])?></dd>
        </div>
        <div class="btc-profile-detail-row">
          <span class="btc-profile-detail-icon" aria-hidden="true">☎</span>
          <dt>Số điện thoại</dt><dd><?=e($user['SoDienThoai']?:'Chưa cập nhật')?></dd>
        </div>
        <div class="btc-profile-detail-row">
          <span class="btc-profile-detail-icon" aria-hidden="true">▤</span>
          <dt>Giới thiệu ban tổ chức</dt><dd class="<?=empty($user['GioiThieu'])?'btc-profile-not-set':''?>"><?=nl2br(e($user['GioiThieu']?:'Chưa cập nhật'))?></dd>
        </div>
      </dl>
    <?php endif;?>
  </section>

  <section class="panel btc-profile-security">
    <span class="btc-profile-security-icon" aria-hidden="true">🔒</span>
    <div class="btc-profile-security-content">
      <h2>Bảo mật tài khoản</h2>
      <?php if($mode!=='password'):?><p>Thay đổi mật khẩu để tăng cường bảo mật cho tài khoản.</p><?php endif;?>
    </div>
    <?php if($mode!=='password'):?>
      <a class="button btc-profile-password-button" href="<?=e(url('btc/tai-khoan.php?mode=password'))?>">Đổi mật khẩu</a>
    <?php else:?>
      <form method="post" class="form-grid btc-account-form btc-profile-password-form"><?=csrf_field()?><input type="hidden" name="action" value="password">
        <label class="full">Mật khẩu hiện tại *<input type="password" name="current_password" autocomplete="current-password" required></label>
        <label class="full">Mật khẩu mới *<input type="password" name="new_password" autocomplete="new-password" minlength="8" maxlength="72" required></label>
        <label class="full">Nhập lại mật khẩu mới *<input type="password" name="confirm_password" autocomplete="new-password" minlength="8" maxlength="72" required></label>
        <div class="full form-actions"><a class="button secondary" href="<?=e(url('btc/tai-khoan.php'))?>">Hủy</a><button type="submit">Xác nhận đổi mật khẩu</button></div>
      </form>
    <?php endif;?>
  </section>
</div>
<?php page_end(); ?>
