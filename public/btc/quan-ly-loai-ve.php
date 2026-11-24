<?php
require_once __DIR__ . '/../../app/core/bootstrap.php';
$svc=service();if(($_SERVER['REQUEST_METHOD']??'GET')!=='GET') { http_response_code(405); exit('Hãy chỉnh sửa loại vé trong Sửa sự kiện.'); } redirect('btc/danh-sach-su-kien.php');$eventId=(int)($_GET['event']??0);$error='';$fieldErrors=[];$editId=(int)($_GET['edit']??0);
$event=$eventId?$svc->event($eventId):null;
if ($_SERVER['REQUEST_METHOD']==='POST') {
    try {
        verify_csrf();
        if (($_POST['action']??'')==='delete') { $svc->deleteTicketType($eventId,(int)($_POST['id']??0)); flash('Đã xóa loại vé.'); }
        else { $svc->saveTicketType($eventId,$_POST,(int)($_POST['id']??0)?:null); flash('Đã lưu loại vé.'); }
        redirect('btc/quan-ly-loai-ve.php?event='.$eventId);
    } catch (DomainException $ex) { $error=$ex->getMessage(); $fieldErrors=$ex instanceof FormValidationException?$ex->errors():[]; $editId=(int)($_POST['id']??0); }
}
$events=$svc->events();$types=$event?$svc->ticketTypes($eventId):[];
$editing=['TenLoaiVe'=>'','GiaVe'=>$event&&$event['CoMienPhi']?'0':'','SoLuongVe'=>'','MoTa'=>''];
if ($editId) { $found=false; foreach($types as $type) if ((int)$type['MaLoaiVe']===$editId) { $editing=$type; $found=true; } if (!$found) throw new DomainException('Không tìm thấy loại vé trong sự kiện này.'); }
if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')!=='delete') $editing=array_merge($editing,$_POST);
page_start('Quản lý loại vé','types');
?>
<section class="panel page-heading"><div><h1>Quản lý loại vé</h1><p><?= $event?e($event['TenSuKien']):'Chọn sự kiện để thiết lập giá và số lượng từng loại vé.' ?></p></div><?php if($event): ?><a class="button outline" href="<?= e(url('btc/quan-ly-loai-ve.php')) ?>">Đổi sự kiện</a><?php endif; ?></section>
<?php if (!$event): $pickerTarget='quan-ly-loai-ve.php';$pickerText='Quản lý vé';require __DIR__.'/../../app/views/partials/btc/event-picker.php'; else: ?>
<?php if($error): ?><div class="notice error" role="alert"><?= e($error) ?></div><?php endif; ?>
<section class="panel"><h2 class="section-title">CÁC LOẠI VÉ <span class="count">Sức chứa: <?= (int)$event['SoVeToiDa'] ?> · Đã phân bổ: <?= array_sum(array_column($types,'SoLuongVe')) ?></span></h2>
<div class="table-wrap"><table><thead><tr><th>Loại vé</th><th>Giá vé</th><th>Số lượng</th><th>Đã phát hành</th><th>Thao tác</th></tr></thead><tbody>
<?php foreach($types as $type): ?><tr><td><strong><?= e($type['TenLoaiVe']) ?></strong><small><?= e($type['MoTa']) ?></small></td><td><?= money($type['GiaVe']) ?></td><td><?= (int)$type['SoLuongVe'] ?></td><td><?= (int)$type['DaPhatHanh'] ?></td><td><div class="actions"><a class="button small secondary" href="<?= e(url('btc/quan-ly-loai-ve.php?event='.$eventId.'&edit='.(int)$type['MaLoaiVe'].'#type-form')) ?>">Sửa</a><form method="post" data-confirm="<?= e('Xóa loại vé “'.$type['TenLoaiVe'].'”?') ?>"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$type['MaLoaiVe'] ?>"><button class="small danger" <?= (int)$type['DaPhatHanh']>0?'disabled title="Loại vé đã phát hành không thể xóa"':'' ?>>Xóa</button></form></div></td></tr><?php endforeach; ?>
</tbody></table></div><?php if(!$types): ?><p class="empty">Chưa có loại vé. Thêm loại vé đầu tiên bên dưới.</p><?php endif; ?></section>
<?php if(OrganizerService::status($event)!==2): ?>
<form method="post" class="panel" id="type-form" data-server-errors="<?= e(json_encode($fieldErrors,JSON_UNESCAPED_UNICODE)) ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $editId ?>"><input type="hidden" name="action" value="save"><h2 class="section-title"><?= $editId?'CHỈNH SỬA LOẠI VÉ':'THÊM LOẠI VÉ' ?></h2><div class="form-grid">
<label>Tên loại vé *<input name="TenLoaiVe" maxlength="100" required value="<?= e($editing['TenLoaiVe']) ?>" placeholder="Tiêu chuẩn, VIP..."></label>
<label>Giá vé (VNĐ) *<input type="number" name="GiaVe" min="<?= $event['CoMienPhi']?'0':'0.01' ?>" max="9999999999.99" step="0.01" required value="<?= e($editing['GiaVe']) ?>" <?= $event['CoMienPhi']?'readonly':'' ?>><span class="field-help"><?= $event['CoMienPhi']?'Sự kiện miễn phí: giá vé luôn là 0 đồng.':'Giá loại vé đã phát hành được giữ nguyên để bảo toàn dữ liệu thanh toán.' ?></span></label>
<label>Số lượng vé *<input type="number" name="SoLuongVe" min="1" max="1000000" required value="<?= e($editing['SoLuongVe']) ?>"></label><label>Mô tả<textarea name="MoTa" maxlength="10000" rows="2"><?= e($editing['MoTa']) ?></textarea></label></div><div class="form-actions"><?php if($editId): ?><a class="button secondary" href="<?= e(url('btc/quan-ly-loai-ve.php?event='.$eventId)) ?>">Hủy chỉnh sửa</a><?php endif; ?><button>Lưu loại vé</button></div></form>
<?php else: ?><p class="notice info">Sự kiện đã kết thúc. Dữ liệu loại vé được giữ lại để tra cứu và báo cáo.</p><?php endif; endif; page_end(); ?>
