<?php
declare(strict_types=1);
require_once __DIR__.'/../../app/core/AdminService.php';
$qtvAccount=qtv();$qtvTitle='Quản lý tài khoản';$qtvActive='accounts';
$error='';$notice='';
if($_SERVER['REQUEST_METHOD']==='POST'){
    try{
        verify_csrf();
        $action=(string)($_POST['action']??'');
        if($action==='create'){
            qtvCreateAccount($_POST);
            $notice='Đã tạo tài khoản và hồ sơ tương ứng thành công.';
        }elseif($action==='reset'){
            qtvResetPassword((int)($_POST['id']??0),(string)($_POST['new_password']??''));
            $notice='Đã đặt lại mật khẩu.';
        }elseif($action==='delete'){
            qtvDeleteAccount((int)($_POST['id']??0));
            $notice='Đã xóa tài khoản chưa có dữ liệu liên quan.';
        }else throw new DomainException('Thao tác không hợp lệ.');
    }catch(DomainException $ex){$error=$ex->getMessage();}
    catch(PDOException $ex){
        if($ex->getCode()==='23000')$error='Tên đăng nhập hoặc email đã được sử dụng, hoặc tài khoản có dữ liệu ràng buộc.';
        else{error_log((string)$ex);$error='Có lỗi khi cập nhật tài khoản.';}
    }
}
$accounts=qtvAccounts();
$q=trim((string)($_GET['q']??''));
if($q!=='' && mb_strlen($q)<=100)$accounts=array_values(array_filter($accounts,static fn($a)=>mb_stripos($a['TenDangNhap'].' '.$a['TenHienThi'].' '.$a['Email'],$q)!==false));
$role=(string)($_GET['role']??'');
if(in_array($role,['QUAN_TRI_VIEN','BAN_TO_CHUC','NGUOI_THAM_GIA'],true))
    $accounts=array_values(array_filter($accounts,static fn($a)=>$a['VaiTro']===$role));
require __DIR__.'/../../app/views/partials/qtv/header.php';
?>
<header class="qtv-page-heading"><div><h1>Quản lý tài khoản</h1><p>Tạo, tra cứu, đặt lại mật khẩu và xóa tài khoản chưa có dữ liệu liên quan.</p></div></header>
<?php if($error):?><div class="qtv-alert error" role="alert"><?=e($error)?></div><?php endif;?>
<?php if($notice):?><div class="qtv-alert success" role="status"><?=e($notice)?></div><?php endif;?>
<div class="qtv-two-column qtv-account-layout">
<section class="qtv-panel">
 <h2>TẠO TÀI KHOẢN</h2>
 <form class="qtv-form" method="post"><?=csrf_field()?><input type="hidden" name="action" value="create">
 <label>Tên đăng nhập<input name="username" placeholder="Ví dụ: btc_moi" required pattern="[a-zA-Z0-9_.]{4,100}" maxlength="100"></label>
 <label>Vai trò<select name="role" required>
   <option value="BAN_TO_CHUC">Ban tổ chức</option>
   <option value="NGUOI_THAM_GIA">Người tham gia</option>
   <option value="QUAN_TRI_VIEN">Quản trị viên</option>
 </select></label>
 <label>Tên hiển thị<input name="name" required maxlength="150" placeholder="Họ tên / Tên ban tổ chức"></label>
 <label>Email (bắt buộc với BTC/NTG)<input type="email" name="email" maxlength="150"></label>
 <label>Số điện thoại<input name="phone" maxlength="20"></label>
 <label>Mật khẩu ban đầu<input type="password" name="password" required minlength="8" maxlength="72" autocomplete="new-password"></label>
 <button class="qtv-button" type="submit">＋ Thêm tài khoản</button>
 </form>
</section>
<section class="qtv-panel">
 <h2>QUY TẮC QUẢN LÝ</h2>
 <p class="qtv-muted">Mỗi tài khoản có một vai trò và một hồ sơ trong bảng tương ứng. Mật khẩu được băm bằng <code>password_hash()</code>.</p>
 <p class="qtv-muted">Không thể xóa BTC đã có sự kiện hoặc NTG đã đăng ký vé, để bảo vệ các dữ liệu liên quan. Không thể xóa chính tài khoản QTV đang sử dụng.</p>
 <p class="qtv-muted">Thay đổi vai trò trực tiếp của tài khoản hiện có không được hỗ trợ, để tránh sai lệch liên kết bảng hồ sơ.</p>
</section>
</div>
<section class="qtv-panel">
<h2>DANH SÁCH TÀI KHOẢN</h2>
<form method="get" class="qtv-filters">
<input type="search" name="q" placeholder="Tìm tên đăng nhập, tên hoặc email" value="<?=e($q)?>">
<select name="role"><option value="">Tất cả vai trò</option>
<?php foreach(['QUAN_TRI_VIEN'=>'Quản trị viên','BAN_TO_CHUC'=>'Ban tổ chức','NGUOI_THAM_GIA'=>'Người tham gia'] as $value=>$label):?>
<option value="<?=e($value)?>" <?=$role===$value?'selected':''?>><?=e($label)?></option><?php endforeach;?>
</select><button class="qtv-button" type="submit">Lọc</button>
<a class="qtv-button secondary" href="<?=e(url('qtv/quan-ly-tai-khoan.php'))?>">Đặt lại</a></form>
<div class="qtv-table-wrap"><table class="qtv-table">
<thead><tr><th>ID</th><th>Tài khoản</th><th>Vai trò</th><th>Tên hiển thị</th><th>Email</th><th>Hành động</th></tr></thead>
<tbody><?php foreach($accounts as $a):$id=(int)$a['MaTaiKhoan'];?>
<tr><td><?=$id?></td><td><strong><?=e($a['TenDangNhap'])?></strong></td>
<td><?=e(['QUAN_TRI_VIEN'=>'QTV','BAN_TO_CHUC'=>'BTC','NGUOI_THAM_GIA'=>'NTG'][$a['VaiTro']]??$a['VaiTro'])?></td>
<td><?=e($a['TenHienThi'])?></td><td><?=e($a['Email'])?></td>
<td><div class="qtv-actions">
<details><summary>Đổi mật khẩu</summary>
<form method="post" class="qtv-inline-form"><?=csrf_field()?>
<input type="hidden" name="action" value="reset"><input type="hidden" name="id" value="<?=$id?>">
<label class="sr-only" for="pwd-<?=$id?>">Mật khẩu mới</label>
<input id="pwd-<?=$id?>" type="password" name="new_password" minlength="8" maxlength="72" required placeholder="Mật khẩu mới">
<button type="submit" class="qtv-button small">Lưu</button></form></details>
<?php if($id!==(int)$qtvAccount['MaTaiKhoan']):?>
<form method="post" onsubmit="return confirm('Bạn chắc chắn muốn xóa tài khoản này?');">
<?=csrf_field()?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?=$id?>">
<button type="submit" class="qtv-button small danger">Xóa</button></form>
<?php endif;?></div></td></tr>
<?php endforeach;?>
<?php if(!$accounts):?><tr><td colspan="6" class="qtv-empty">Không có tài khoản phù hợp.</td></tr><?php endif;?>
</tbody></table></div></section>
<?php require __DIR__.'/../../app/views/partials/qtv/footer.php'; ?>
