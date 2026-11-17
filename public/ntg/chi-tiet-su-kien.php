<?php
declare(strict_types=1);
require_once __DIR__.'/../../app/core/ParticipantService.php';
$id=(int)($_GET['id']??0);
$event=ntgEvent($id);
if(!$event){http_response_code(404);}
// Reconcile old holds before displaying availability.
if($event){
    require_once __DIR__.'/../../app/core/ReservationService.php';
    reservationExpireBatch(3,$id);
}
$types=$event?ntgTicketTypes($id):[];
$ntgTitle=$event?$event['TenSuKien']:'Không tìm thấy sự kiện';
require __DIR__.'/../../app/views/partials/ntg/header.php';
?>
<div class="ntg-subpage">
<?php if(!$event):?>
 <section class="ntg-panel ntg-empty"><h1>Không tìm thấy sự kiện</h1><p>Sự kiện không tồn tại hoặc chưa được công khai.</p><a class="ntg-primary-button" href="<?=e(url('ntg/kham-pha-su-kien.php'))?>">Quay về khám phá</a></section>
<?php else:
  $cover=ntgImageUrl($event['AnhSuKien']);
  $seating=ntgImageUrl($event['AnhSoDoChonNgoi']);
  $ended=strtotime($event['ThoiGianBatDau'])<=time();
?>
 <div class="ntg-detail-top">
   <div class="ntg-detail-cover">
     <?php if($cover):?><img src="<?=e($cover)?>" alt="<?=e($event['TenSuKien'])?>"><?php else:?><div class="ntg-image-fallback">VéNè</div><?php endif;?>
   </div>
   <div class="ntg-panel ntg-detail-summary">
     <h2>THÔNG TIN SỰ KIỆN</h2>
     <h1><?=e($event['TenSuKien'])?></h1>
     <p><?=e($event['TenLoaiSuKien'])?></p>
     <ul>
       <li>▣ <?=e(date('d/m/Y, H:i',strtotime($event['ThoiGianBatDau'])))?> – <?=e(date('H:i',strtotime($event['ThoiGianKetThuc'])))?></li>
       <li>⌖ <?=e($event['DiaDiemToChuc']??'Đang cập nhật')?></li>
       <li>◈ <?=e($event['TenBanToChuc'])?></li>
     </ul>
     <strong class="ntg-pill"><?= $ended?'Đã bắt đầu':'Còn vé' ?></strong>
   </div>
 </div>
 <section class="ntg-panel ntg-detail-content">
   <h2>THÔNG TIN CHI TIẾT</h2>
   <p class="ntg-description"><?=nl2br(e($event['NoiDungMoTa']??'Chưa có mô tả.'))?></p>
   <?php if($seating):?>
     <h3>Sơ đồ khu vực vé</h3>
     <p class="ntg-hint">Sơ đồ do Ban tổ chức cung cấp để tham khảo, không chọn vị trí ghế riêng lẻ.</p>
     <img class="ntg-seatmap" src="<?=e($seating)?>" alt="Sơ đồ khu vực vé của sự kiện">
   <?php endif;?>
   <h2>BAN TỔ CHỨC</h2>
   <p><strong><?=e($event['TenBanToChuc'])?></strong></p>
   <?php if(trim((string)($event['GioiThieuBanToChuc']??''))!==''):?>
     <p class="ntg-description"><?=nl2br(e($event['GioiThieuBanToChuc']))?></p>
   <?php endif;?>
   <h2>CHỌN LOẠI VÉ</h2>
   <p class="ntg-hint">Chọn loại vé và số lượng. Mỗi vé nhận một mã QR riêng.</p>
   <form action="<?=e(url('ntg/xac-nhan-dat-ve.php'))?>" method="post" id="ntg-ticket-form">
     <?=csrf_field()?><input type="hidden" name="event_id" value="<?=$id?>">
     <?php if(!$types):?><p class="ntg-alert">Ban tổ chức chưa mở bán loại vé nào.</p><?php endif;?>
     <?php foreach($types as $type):
       $remaining=max(0,(int)$type['SoLuongVe']-(int)$type['Issued']);
     ?>
     <div class="ntg-ticket-row">
       <div><h3><?=e($type['TenLoaiVe'])?></h3><p><?=e($type['MoTa']??'')?></p>
         <small><?= $remaining>0?'Còn '.$remaining.' vé':'Đã hết vé' ?></small>
       </div>
       <strong><?=e(ntgMoney((float)$type['GiaVe']))?></strong>
       <div class="ntg-counter" data-max="<?=min(10,$remaining)?>">
         <button type="button" aria-label="Giảm số lượng" data-change="-1" <?= $remaining<1||$ended?'disabled':'' ?>>−</button>
         <input type="number" name="qty[<?= (int)$type['MaLoaiVe'] ?>]" min="0" max="<?=min(10,$remaining)?>" value="0" inputmode="numeric" aria-label="<?=e('Số lượng '.$type['TenLoaiVe'])?>" <?= $remaining<1||$ended?'disabled':'' ?>>
         <button type="button" aria-label="Tăng số lượng" data-change="1" <?= $remaining<1||$ended?'disabled':'' ?>>+</button>
       </div>
     </div>
     <?php endforeach;?>
     <div class="ntg-checkout-footer"><p id="ntg-selection-summary" aria-live="polite">Chưa chọn vé</p>
     <button class="ntg-primary-button" type="submit" <?=!$types||$ended?'disabled':''?>>Tiếp tục đặt vé →</button></div>
   </form>
 </section>
<?php endif;?>
</div>
<script src="<?=e(url('assets/js/ntg/chi-tiet-su-kien.js'))?>" defer></script>
<?php require __DIR__.'/../../app/views/partials/ntg/footer.php'; ?>
