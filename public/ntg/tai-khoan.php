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
<div class="ntg-subpage ntg-account-page">
  <div class="ntg-account-shell">
    <header class="ntg-page-title ntg-account-top">
      <div>
        <h1>Tài khoản của tôi</h1>
        <p>Quản lý thông tin cá nhân và bảo mật tài khoản.</p>
      </div>
      <a class="ntg-account-history" href="<?=e(url('ntg/lich-su-dat-ve.php'))?>">Lịch sử đặt vé <span aria-hidden="true">→</span></a>
    </header>

    <div class="ntg-account-identity">
      <span class="ntg-account-avatar" aria-hidden="true"><?=e(mb_strtoupper(mb_substr((string)$person['TenNguoiThamGia'],0,1,'UTF-8'),'UTF-8'))?></span>
      <div class="ntg-account-identity-info">
        <strong><?=e($person['TenNguoiThamGia'])?></strong>
        <span>Tên đăng nhập: <?=e($person['TenDangNhap'])?></span>
      </div>
      <span class="ntg-account-role">Người tham gia</span>
    </div>

    <?php if($error):?><p class="ntg-alert ntg-account-message" role="alert"><?=e($error)?></p><?php endif;?>
    <?php if($notice):?><p class="ntg-account-success ntg-account-message" role="status"><?=e($notice)?></p><?php endif;?>

    <div class="ntg-account-grid">
      <section class="ntg-panel ntg-account-panel">
        <div class="ntg-account-section-head">
          <h2>THÔNG TIN CÁ NHÂN</h2>
          <p>Cập nhật thông tin dùng khi đăng ký và đặt vé.</p>
        </div>
        <form method="post" class="ntg-form ntg-account-form">
          <?=csrf_field()?>
          <input type="hidden" name="action" value="profile">
          <div class="ntg-account-fields">
            <label>Họ và tên
              <input type="text" name="name" maxlength="150" autocomplete="name" required value="<?=e($person['TenNguoiThamGia'])?>">
            </label>
            <label>Email
              <input type="email" name="email" maxlength="150" autocomplete="email" required value="<?=e($person['Email'])?>">
            </label>
            <label>Số điện thoại
              <input type="tel" name="phone" maxlength="20" autocomplete="tel" value="<?=e($person['SoDienThoai'])?>">
            </label>
            <label>Ngày sinh
              <input type="date" name="birthday" autocomplete="bday" value="<?=e($person['NgaySinh'])?>">
            </label>
          </div>
          <div class="ntg-account-form-actions">
            <button type="submit" class="ntg-primary-button">Lưu thông tin</button>
          </div>
        </form>
      </section>

      <section class="ntg-panel ntg-account-panel">
        <div class="ntg-account-section-head">
          <h2>ĐỔI MẬT KHẨU</h2>
          <p>Bảo vệ tài khoản bằng mật khẩu mới từ 8 đến 72 ký tự.</p>
        </div>
        <form method="post" class="ntg-form ntg-account-form">
          <?=csrf_field()?>
          <input type="hidden" name="action" value="password">
          <div class="ntg-account-fields ntg-account-password-fields">
            <label>Mật khẩu hiện tại
              <input type="password" name="old_password" autocomplete="current-password" required>
            </label>
            <label>Mật khẩu mới
              <input type="password" name="new_password" minlength="8" maxlength="72" autocomplete="new-password" required>
            </label>
            <label>Xác nhận mật khẩu mới
              <input type="password" name="confirm_password" minlength="8" maxlength="72" autocomplete="new-password" required>
            </label>
          </div>
          <div class="ntg-account-form-actions">
            <button type="submit" class="ntg-primary-button">Đổi mật khẩu</button>
          </div>
        </form>
      </section>
    </div>
  </div>
</div>
<?php require __DIR__.'/../../app/views/partials/ntg/footer.php'; ?>
