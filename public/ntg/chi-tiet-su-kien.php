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

// Restore the last selection only when returning from the confirmation page
// for this same event. Other event pages start with zero tickets selected.
$restoredQty=[];
$restoreAdjusted=false;
$draft=$_SESSION['ntg_draft']??null;
if(($_GET['restore']??'')==='1'
    && is_array($draft)
    && (int)($draft['event']??0)===$id
    && is_array($draft['qty']??null)){
    foreach($types as $type){
        $ticketId=(int)$type['MaLoaiVe'];
        $raw=$draft['qty'][$ticketId]??0;
        $wanted=(is_scalar($raw) && ctype_digit((string)$raw))?(int)$raw:0;
        $maxQty=max(0,min(10,(int)$type['SoLuongVe']-(int)$type['Issued']));
        $restoredQty[$ticketId]=min($wanted,$maxQty);
        if($wanted>$maxQty)$restoreAdjusted=true;
    }
}
// Rebook a canceled order: verify it belongs to the logged-in participant,
// matches the event, and was actually canceled before restoring quantities.
$restoreNotice='';
if($event && isset($_GET['dat_lai'])){
    $originalOrderId=(int)$_GET['dat_lai'];
    $person=ntgLoginRequired();
    $originalOrder=$originalOrderId>0?ntgOrder($originalOrderId,$person):null;
    if(!$originalOrder
        || $originalOrder['TrangThaiThanhToan']!=='DA_HUY'
        || (int)$originalOrder['MaSuKien']!==$id){
        $restoreNotice='Không thể khôi phục lựa chọn vé từ đơn đã hủy này.';
    }else{
        $oldCounts=[];
        foreach(ntgOrderTickets($originalOrderId,$person) as $oldTicket){
            $oldTypeId=(int)$oldTicket['MaLoaiVe'];
            $oldCounts[$oldTypeId]=($oldCounts[$oldTypeId]??0)+1;
        }
        $restoredQty=[];
        foreach($types as $type){
            $typeId=(int)$type['MaLoaiVe'];
            $wanted=(int)($oldCounts[$typeId]??0);
            $remaining=max(0,(int)$type['SoLuongVe']-(int)$type['Issued']);
            $allowed=min(10,$remaining);
            $restoredQty[$typeId]=min($wanted,$allowed);
            if($wanted>$allowed)$restoreAdjusted=true;
            unset($oldCounts[$typeId]);
        }
        if($oldCounts)$restoreAdjusted=true;
    }
}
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
       <li><strong>Thời gian:</strong> <?=e(date('d/m/Y, H:i',strtotime($event['ThoiGianBatDau'])))?> – <?=e(date('H:i',strtotime($event['ThoiGianKetThuc'])))?></li>
       <li><strong>Địa điểm:</strong> <?=e($event['DiaDiemToChuc']??'Đang cập nhật')?></li>
       <li><strong>Tổ chức:</strong> <?=e($event['TenBanToChuc'])?></li>
     </ul>
     <strong class="ntg-pill"><?= $ended?'Đã bắt đầu':'Còn vé' ?></strong>
   </div>
 </div>
 <section class="ntg-panel ntg-detail-content <?= $seating ? '' : 'ntg-detail-content--no-seatmap' ?>">
   <div class="ntg-booking-layout <?= $seating ? 'has-seatmap' : 'no-seatmap' ?>">
   <?php if($seating):?>
     <div class="ntg-booking-seatmap">
       <h2>SƠ ĐỒ KHU VỰC VÉ</h2>
       <img class="ntg-seatmap" src="<?=e($seating)?>" alt="Sơ đồ khu vực vé của sự kiện">
     </div>
   <?php endif;?>
   <div class="ntg-booking-tickets">
   <h2>CHỌN LOẠI VÉ</h2>
   <?php if($restoreNotice):?><p class="ntg-alert" role="alert"><?=e($restoreNotice)?></p><?php endif;?>
   <?php if($restoreAdjusted):?><p class="ntg-alert" role="alert">Số vé còn lại hoặc loại vé đã thay đổi. Hệ thống đã cập nhật số lượng có thể đặt, vui lòng kiểm tra lại.</p><?php endif;?>
   <form action="<?=e(url('ntg/xac-nhan-dat-ve.php'))?>" method="post" id="ntg-ticket-form">
     <?=csrf_field()?><input type="hidden" name="event_id" value="<?=$id?>">
     <?php if(!$types):?><p class="ntg-alert">Ban tổ chức chưa mở bán loại vé nào.</p><?php endif;?>
     <?php foreach($types as $type):
       $remaining=max(0,(int)$type['SoLuongVe']-(int)$type['Issued']);
     ?>
     <div class="ntg-ticket-row" data-price="<?=e((string)$type['GiaVe'])?>">
       <div><h3><?=e($type['TenLoaiVe'])?></h3><p><?=e($type['MoTa']??'')?></p>
         <small><?= $remaining>0?'Còn '.$remaining.' vé':'Đã hết vé' ?></small>
       </div>
       <strong><?=e(ntgMoney((float)$type['GiaVe']))?></strong>
       <div class="ntg-counter" data-max="<?=min(10,$remaining)?>">
         <button type="button" aria-label="Giảm số lượng" data-change="-1" <?= $remaining<1||$ended?'disabled':'' ?>>−</button>
         <input type="number" name="qty[<?= (int)$type['MaLoaiVe'] ?>]" min="0" max="<?=min(10,$remaining)?>" value="<?= (int)($restoredQty[(int)$type['MaLoaiVe']]??0) ?>" inputmode="numeric" aria-label="<?=e('Số lượng '.$type['TenLoaiVe'])?>" <?= $remaining<1||$ended?'disabled':'' ?>>
         <button type="button" aria-label="Tăng số lượng" data-change="1" <?= $remaining<1||$ended?'disabled':'' ?>>+</button>
       </div>
     </div>
     <?php endforeach;?>
     <div class="ntg-ticket-subtotal" aria-live="polite"><span>Tổng tiền tạm tính</span><strong id="ntg-ticket-subtotal">0đ</strong></div>
     <div class="ntg-checkout-footer"><p id="ntg-selection-summary" aria-live="polite">Chưa chọn vé</p>
     <button class="ntg-primary-button" type="submit" <?=!$types||$ended?'disabled':''?>>Tiếp tục đặt vé →</button></div>
   </form>
   </div>
   </div>
 </section>
<?php endif;?>
</div>
<script src="<?=e(url('assets/js/ntg/chi-tiet-su-kien.js'))?>?v=<?= (int)filemtime(dirname(__DIR__).'/assets/js/ntg/chi-tiet-su-kien.js') ?>" defer></script>
<?php require __DIR__.'/../../app/views/partials/ntg/footer.php'; ?>
