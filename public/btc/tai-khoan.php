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
            $username=trim((string)($_POST['username']??''));
            $name=trim((string)($_POST['name']??''));
            $email=trim((string)($_POST['email']??''));
            $phone=trim((string)($_POST['phone']??''));
            $intro=trim((string)($_POST['intro']??''));
            if (!preg_match('/^[A-Za-z0-9_.-]{4,50}$/D',$username)) {
                throw new DomainException('Tên đăng nhập phải có 4–50 ký tự, chỉ gồm chữ không dấu, số, dấu chấm, gạch dưới hoặc gạch ngang.');
            }
            if (mb_strlen($name)<2 || mb_strlen($name)>150) throw new DomainException('Tên ban tổ chức phải từ 2 đến 150 ký tự.');
            if (!filter_var($email,FILTER_VALIDATE_EMAIL) || mb_strlen($email)>150) throw new DomainException('Email không hợp lệ.');
            if ($phone!=='' && !preg_match('/^[0-9]{1,11}$/D',$phone)) throw new DomainException('Số điện thoại chỉ được nhập chữ số và tối đa 11 số.');
            if (mb_strlen($intro)>1000) throw new DomainException('Giới thiệu ban tổ chức không được vượt quá 1000 ký tự.');
            $pdo=db();
            // Kiểm tra trùng tên đăng nhập trên toàn hệ thống, ngoại trừ tài khoản đang sửa.
            $stmt=$pdo->prepare('SELECT MaTaiKhoan FROM taikhoandangnhap WHERE TenDangNhap=? AND MaTaiKhoan<>? LIMIT 1');
            $stmt->execute([$username,(int)$user['MaTaiKhoan']]);
            if ($stmt->fetchColumn()!==false) throw new DomainException('Tên đăng nhập đã tồn tại. Vui lòng chọn tên khác.');

            // Cập nhật cả thông tin BTC và tên đăng nhập trong cùng giao dịch.
            $pdo->beginTransaction();
            try {
                try {
                    $stmt=$pdo->prepare('UPDATE taikhoandangnhap SET TenDangNhap=? WHERE MaTaiKhoan=? AND VaiTro=?');
                    $stmt->execute([$username,(int)$user['MaTaiKhoan'],'BAN_TO_CHUC']);
                } catch (PDOException $ex) {
                    if ((string)$ex->getCode()==='23000') throw new DomainException('Tên đăng nhập đã tồn tại. Vui lòng chọn tên khác.');
                    throw $ex;
                }
                $stmt=$pdo->prepare('UPDATE bantochuc SET TenBanToChuc=?, Email=?, SoDienThoai=?, GioiThieu=? WHERE MaBanToChuc=? AND MaTaiKhoan=?');
                $stmt->execute([$name,$email,$phone?:null,$intro?:null,(int)$user['MaBanToChuc'],(int)$user['MaTaiKhoan']]);
                $pdo->commit();
            } catch (Throwable $ex) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                throw $ex;
            }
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
    <?php if($mode==='view'):?>
      <div class="btc-profile-actions">
        <a class="button btc-profile-edit-button" href="<?=e(url('btc/tai-khoan.php?mode=edit'))?>">✎ &nbsp;Chỉnh sửa thông tin</a>
        <a class="button btc-profile-password-button" href="<?=e(url('btc/tai-khoan.php?mode=password'))?>">Đổi mật khẩu</a>
      </div>
    <?php endif;?>
  </section>

  <section class="panel btc-profile-card">
    <div class="btc-profile-section-heading">
      <span class="btc-profile-section-icon" aria-hidden="true">ⓘ</span>
      <h2><?= $mode==='password' ? 'Đổi mật khẩu' : 'Thông tin chi tiết' ?></h2>
    </div>
    <?php if($mode==='password'):?>
      <form method="post" class="form-grid btc-account-form btc-password-inline-form"><?=csrf_field()?><input type="hidden" name="action" value="password">
        <label class="full">Mật khẩu hiện tại *<input type="password" name="current_password" autocomplete="current-password" required></label>
        <label class="full">Mật khẩu mới *<input type="password" name="new_password" autocomplete="new-password" minlength="8" maxlength="72" required></label>
        <label class="full">Nhập lại mật khẩu mới *<input type="password" name="confirm_password" autocomplete="new-password" minlength="8" maxlength="72" required></label>
        <div class="full form-actions"><a class="button secondary" href="<?=e(url('btc/tai-khoan.php'))?>">Hủy</a><button type="submit">Xác nhận đổi mật khẩu</button></div>
      </form>
    <?php elseif($mode==='edit'):?>
      <form method="post" class="form-grid btc-account-form btc-account-edit-grid"><?=csrf_field()?><input type="hidden" name="action" value="profile">
        <label>Tên đăng nhập *<input name="username" maxlength="50" minlength="4" pattern="[A-Za-z0-9_.-]{4,50}" title="Từ 4 đến 50 ký tự, chỉ gồm chữ không dấu, số và dấu . _ -" autocomplete="username" required value="<?=e(($_POST['action']??'')==='profile'?($_POST['username']??$user['TenDangNhap']):$user['TenDangNhap'])?>"><small class="field-help">Tên đăng nhập không được trùng với tài khoản khác.</small></label>
        <label>Tên ban tổ chức *<input name="name" maxlength="150" required value="<?=e(($_POST['action']??'')==='profile'?($_POST['name']??$user['TenBanToChuc']):$user['TenBanToChuc'])?>"></label>
        <label>Email *<input type="email" name="email" maxlength="150" required value="<?=e(($_POST['action']??'')==='profile'?($_POST['email']??$user['Email']):$user['Email'])?>"></label>
        <label>Số điện thoại<input type="tel" name="phone" inputmode="numeric" autocomplete="tel-national" maxlength="11" pattern="[0-9]{1,11}" title="Chỉ nhập chữ số, tối đa 11 số." value="<?=e(($_POST['action']??'')==='profile'?($_POST['phone']??$user['SoDienThoai']):$user['SoDienThoai'])?>"></label>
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

</div>
<script>
(() => {
  const phone = document.querySelector('input[name="phone"]');
  if (!phone) return;
  const sanitize = () => {
    const digits = phone.value.replace(/[^0-9]/g, '').slice(0, 11);
    if (phone.value !== digits) phone.value = digits;
  };
  phone.addEventListener('input', sanitize);
  phone.addEventListener('change', sanitize);
  phone.addEventListener('paste', () => requestAnimationFrame(sanitize));
})();
</script>
<?php page_end(); ?>
