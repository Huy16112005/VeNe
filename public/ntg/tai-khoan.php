<?php
declare(strict_types=1);
require_once __DIR__.'/../../app/core/ParticipantService.php';
$person=ntgLoginRequired();
$error='';
$notice='';
$mode=in_array((string)($_GET['mode']??''),['edit','password'],true)
    ?(string)$_GET['mode']:'view';

if(($_SERVER['REQUEST_METHOD']??'GET')==='POST'){
    try{
        verify_csrf();
        $action=(string)($_POST['action']??'');
        if($action==='profile'){
            $mode='edit';
            $name=trim((string)($_POST['name']??''));
            $email=trim((string)($_POST['email']??''));
            $phone=trim((string)($_POST['phone']??''));
            $birthday=trim((string)($_POST['birthday']??''));
            if(mb_strlen($name)<2 || mb_strlen($name)>150)throw new DomainException('Họ tên phải từ 2 đến 150 ký tự.');
            if(!filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($email)>150)throw new DomainException('Email không hợp lệ.');
            if($phone!=='' && !preg_match('/^[0-9]{1,11}$/D',$phone))throw new DomainException('Số điện thoại chỉ được nhập chữ số và tối đa 11 số.');
            if($birthday!==''){
                $date=DateTimeImmutable::createFromFormat('!Y-m-d',$birthday);
                if(!$date || $date->format('Y-m-d')!==$birthday || $date>new DateTimeImmutable('today'))
                    throw new DomainException('Ngày sinh không hợp lệ.');
            }
            $stmt=db()->prepare('UPDATE nguoithamgia SET TenNguoiThamGia=?, Email=?, SoDienThoai=?, NgaySinh=? WHERE MaNguoiThamGia=?');
            $stmt->execute([$name,$email,$phone?:null,$birthday?:null,(int)$person['MaNguoiThamGia']]);
            $notice='Đã cập nhật thông tin cá nhân.';
            $person=ntgPerson();
            $mode='view';
        }elseif($action==='password'){
            $mode='password';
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
            $mode='view';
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
  <header class="ntg-page-title ntg-account-heading">
    <h1>Tài khoản của tôi</h1>
  </header>
  <?php if($error):?><p class="ntg-alert ntg-account-message" role="alert"><?=e($error)?></p><?php endif;?>
  <?php if($notice):?><p class="ntg-account-success ntg-account-message" role="status"><?=e($notice)?></p><?php endif;?>

  <section class="ntg-panel ntg-account-hero">
    <div class="ntg-account-avatar" aria-hidden="true"><?=e(mb_strtoupper(mb_substr((string)$person['TenNguoiThamGia'],0,1,'UTF-8'),'UTF-8'))?></div>
    <div class="ntg-account-identity-info">
      <h2><?=e($person['TenNguoiThamGia'])?></h2>
      <span class="ntg-account-role">Người tham gia</span>
    </div>
    <?php if($mode==='view'):?>
      <div class="ntg-account-actions">
        <a class="ntg-account-edit-button" href="<?=e(url('ntg/tai-khoan.php?mode=edit'))?>">✎ &nbsp;Chỉnh sửa thông tin</a>
        <a class="ntg-primary-button ntg-account-password-button" href="<?=e(url('ntg/tai-khoan.php?mode=password'))?>">Đổi mật khẩu</a>
      </div>
    <?php endif;?>
  </section>

  <section class="ntg-panel ntg-account-detail-card">
    <div class="ntg-account-detail-heading">
      <span class="ntg-account-detail-symbol" aria-hidden="true">ⓘ</span>
      <h2><?= $mode==='password'?'Đổi mật khẩu':($mode==='edit'?'Chỉnh sửa thông tin':'Thông tin chi tiết') ?></h2>
    </div>

    <?php if($mode==='password'):?>
      <form method="post" class="ntg-form ntg-account-editor ntg-account-password-form">
        <?=csrf_field()?><input type="hidden" name="action" value="password">
        <label>Mật khẩu hiện tại *
          <input type="password" name="old_password" autocomplete="current-password" required>
        </label>
        <label>Mật khẩu mới *
          <input type="password" name="new_password" minlength="8" maxlength="72" autocomplete="new-password" required>
        </label>
        <label>Xác nhận mật khẩu mới *
          <input type="password" name="confirm_password" minlength="8" maxlength="72" autocomplete="new-password" required>
        </label>
        <div class="ntg-account-editor-actions">
          <a class="ntg-account-cancel" href="<?=e(url('ntg/tai-khoan.php'))?>">Hủy</a>
          <button type="submit" class="ntg-primary-button">Xác nhận đổi mật khẩu</button>
        </div>
      </form>
    <?php elseif($mode==='edit'):?>
      <form method="post" class="ntg-form ntg-account-editor ntg-account-profile-form">
        <?=csrf_field()?><input type="hidden" name="action" value="profile">
        <label>Tên đăng nhập
          <input type="text" value="<?=e($person['TenDangNhap'])?>" disabled>
        </label>
        <label>Họ và tên *
          <input type="text" name="name" maxlength="150" autocomplete="name" required value="<?=e(($_POST['action']??'')==='profile'?($_POST['name']??$person['TenNguoiThamGia']):$person['TenNguoiThamGia'])?>">
        </label>
        <label>Email *
          <input type="email" name="email" maxlength="150" autocomplete="email" required value="<?=e(($_POST['action']??'')==='profile'?($_POST['email']??$person['Email']):$person['Email'])?>">
        </label>
        <label>Số điện thoại
          <input type="tel" name="phone" maxlength="11" inputmode="numeric" pattern="[0-9]{1,11}" title="Chỉ nhập chữ số, tối đa 11 số." autocomplete="tel" value="<?=e(($_POST['action']??'')==='profile'?($_POST['phone']??$person['SoDienThoai']):$person['SoDienThoai'])?>">
        </label>
        <label>Ngày sinh
          <input type="date" name="birthday" autocomplete="bday" value="<?=e(($_POST['action']??'')==='profile'?($_POST['birthday']??$person['NgaySinh']):$person['NgaySinh'])?>">
        </label>
        <div class="ntg-account-editor-actions">
          <a class="ntg-account-cancel" href="<?=e(url('ntg/tai-khoan.php'))?>">Hủy</a>
          <button type="submit" class="ntg-primary-button">Lưu thông tin</button>
        </div>
      </form>
    <?php else:?>
      <dl class="ntg-account-details">
        <div class="ntg-account-detail-row">
          <span class="ntg-account-detail-icon" aria-hidden="true">♙</span>
          <dt>Tên đăng nhập</dt><dd><?=e($person['TenDangNhap'])?></dd>
        </div>
        <div class="ntg-account-detail-row">
          <span class="ntg-account-detail-icon" aria-hidden="true">♧</span>
          <dt>Họ và tên</dt><dd><?=e($person['TenNguoiThamGia'])?></dd>
        </div>
        <div class="ntg-account-detail-row">
          <span class="ntg-account-detail-icon" aria-hidden="true">✉</span>
          <dt>Email</dt><dd><?=e($person['Email'])?></dd>
        </div>
        <div class="ntg-account-detail-row">
          <span class="ntg-account-detail-icon" aria-hidden="true">☎</span>
          <dt>Số điện thoại</dt><dd class="<?=empty($person['SoDienThoai'])?'ntg-account-not-set':''?>"><?=e($person['SoDienThoai']?:'Chưa cập nhật')?></dd>
        </div>
        <div class="ntg-account-detail-row">
          <span class="ntg-account-detail-icon" aria-hidden="true">▤</span>
          <dt>Ngày sinh</dt><dd class="<?=empty($person['NgaySinh'])?'ntg-account-not-set':''?>"><?=e(!empty($person['NgaySinh'])?date('d/m/Y',strtotime((string)$person['NgaySinh'])):'Chưa cập nhật')?></dd>
        </div>
      </dl>
    <?php endif;?>
  </section>
  <div class="ntg-account-bottom-actions">
    <?php if($mode==='view'):?>
      <a class="ntg-secondary-link ntg-account-history-link" href="<?=e(url('ntg/lich-su-dat-ve.php'))?>">← Xem lịch sử đặt vé</a>
    <?php endif;?>
    <form action="<?=e(url('ntg/dang-xuat.php'))?>" method="post" class="ntg-account-logout-form">
      <?=csrf_field()?>
      <button type="submit" class="ntg-account-logout-button">Đăng xuất</button>
    </form>
  </div>
</div>
<script>
(() => {
  const phone = document.querySelector('.ntg-account-profile-form input[name="phone"]');
  if (!phone) return;
  const sanitize = () => {
    const digits = phone.value.replace(/[^0-9]/g, '').slice(0, 11);
    if (phone.value !== digits) phone.value = digits;
  };
  phone.addEventListener('beforeinput', event => {
    if (event.data && /[^0-9]/.test(event.data)) event.preventDefault();
  });
  phone.addEventListener('input', sanitize);
  phone.addEventListener('change', sanitize);
  phone.addEventListener('paste', () => requestAnimationFrame(sanitize));
})();
</script>
<?php require __DIR__.'/../../app/views/partials/ntg/footer.php'; ?>
