<?php
declare(strict_types=1);
require_once __DIR__.'/../../app/core/AdminService.php';
$qtvAccount=qtv();$qtvTitle='Quản lý loại sự kiện';$qtvActive='categories';
$error='';$notice='';
if($_SERVER['REQUEST_METHOD']==='POST'){
    try{
        verify_csrf();
        $action=(string)($_POST['action']??'');
        $id=(int)($_POST['id']??0);
        if($action==='save'){
            qtvSaveCategory($id,$_POST);$notice=$id?'Đã cập nhật loại sự kiện.':'Đã thêm loại sự kiện.';
        }elseif($action==='delete'){
            qtvDeleteCategory($id);$notice='Đã xóa loại sự kiện.';
        }else throw new DomainException('Thao tác không hợp lệ.');
    }catch(DomainException $ex){$error=$ex->getMessage();}
    catch(PDOException $ex){error_log((string)$ex);$error='Không thể cập nhật loại sự kiện. Kiểm tra tên hoặc ràng buộc dữ liệu.';}
}
$categories=qtvCategories();
require __DIR__.'/../../app/views/partials/qtv/header.php';
?>
<header class="qtv-page-heading"><div><h1>Quản lý loại sự kiện</h1>
<p>Thêm, chỉnh sửa và quản lý danh mục sự kiện được BTC sử dụng.</p></div></header>
<?php if($error):?><div class="qtv-alert error" role="alert"><?=e($error)?></div><?php endif;?>
<?php if($notice):?><div class="qtv-alert success" role="status"><?=e($notice)?></div><?php endif;?>
<section class="qtv-panel">
<h2>THÊM LOẠI SỰ KIỆN</h2>
<form method="post" class="qtv-filters"><?=csrf_field()?>
<input type="hidden" name="action" value="save">
<input name="name" required maxlength="150" placeholder="Tên loại sự kiện">
<input name="description" maxlength="2000" placeholder="Mô tả (không bắt buộc)">
<button type="submit" class="qtv-button">＋ Thêm loại sự kiện</button></form>
</section>
<section class="qtv-panel">
<h2>DANH SÁCH LOẠI SỰ KIỆN</h2>
<div class="qtv-table-wrap"><table class="qtv-table">
<thead><tr><th>Mã loại</th><th>Tên loại sự kiện</th><th>Mô tả</th><th>Số sự kiện</th><th>Thao tác</th></tr></thead>
<tbody>
<?php foreach($categories as $c):$id=(int)$c['MaLoaiSuKien'];?>
<tr>
<td><?=$id?></td><td><strong><?=e($c['TenLoaiSuKien'])?></strong></td><td><?=e($c['MoTa'])?></td>
<td><?=(int)$c['SoSuKien']?></td>
<td><div class="qtv-actions">
 <details><summary>Chỉnh sửa</summary>
 <form method="post" class="qtv-inline-form"><?=csrf_field()?>
 <input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?=$id?>">
 <label class="sr-only" for="cat-<?=$id?>">Tên loại sự kiện</label>
 <input id="cat-<?=$id?>" name="name" required maxlength="150" value="<?=e($c['TenLoaiSuKien'])?>">
 <label class="sr-only" for="desc-<?=$id?>">Mô tả</label>
 <textarea id="desc-<?=$id?>" name="description" maxlength="2000" rows="2"><?=e($c['MoTa'])?></textarea>
 <button type="submit" class="qtv-button small">Lưu</button></form></details>
 <?php if(!(int)$c['SoSuKien']):?>
 <form method="post" onsubmit="return confirm('Xóa loại sự kiện này?');">
 <?=csrf_field()?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?=$id?>">
 <button type="submit" class="qtv-button small danger">Xóa</button></form>
 <?php endif;?>
 </div></td></tr>
<?php endforeach;?>
<?php if(!$categories):?><tr><td colspan="5" class="qtv-empty">Chưa có loại sự kiện.</td></tr><?php endif;?>
</tbody></table></div></section>
<?php require __DIR__.'/../../app/views/partials/qtv/footer.php'; ?>
