<?php
declare(strict_types=1);
require_once __DIR__.'/../../app/core/ParticipantService.php';
$person=ntgLoginRequired();
$id=(int)($_GET['don']??0);
if($id>0){
    $orders=[ntgOrder($id,$person)];
    $orders=array_filter($orders);
}else{
    $s=db()->prepare("SELECT DISTINCT h.MaHoaDon FROM hoadon h JOIN dangky d ON d.MaHoaDon=h.MaHoaDon
      WHERE d.MaNguoiThamGia=? AND h.TrangThaiThanhToan='DA_THANH_TOAN' ORDER BY h.MaHoaDon DESC LIMIT 30");
    $s->execute([(int)$person['MaNguoiThamGia']]);
    $orders=array_filter(array_map(fn($x)=>ntgOrder((int)$x['MaHoaDon'],$person),$s->fetchAll()));
}
$ntgTitle='Vé điện tử của tôi';
require __DIR__.'/../../app/views/partials/ntg/header.php';
?>
<div class="ntg-subpage">
<header class="ntg-page-title"><h1>Vé điện tử</h1><p>Người tham gia xuất trình mã QR tại cổng check-in.</p></header>
<?php if(!$orders):?>
  <section class="ntg-panel ntg-empty"><h2>Chưa có vé điện tử</h2>
  <p>Vé sẽ xuất hiện khi đơn đặt vé của bạn đã được xác nhận.</p>
  <a class="ntg-primary-button" href="<?=e(url('ntg/kham-pha-su-kien.php'))?>">Khám phá sự kiện</a></section>
<?php else:?>
 <?php foreach($orders as $order):$orderId=(int)$order['MaHoaDon']; ?>
  <?php if($order['TrangThaiThanhToan']==='DA_HUY'):?>
  <div class="ntg-panel ntg-alert">Đơn đã hủy vì hết hạn giữ vé. Không có mã QR hợp lệ.</div>
  <?php elseif($order['TrangThaiThanhToan']!=='DA_THANH_TOAN'):?>
   <div class="ntg-panel ntg-alert">Đơn VENE-<?=str_pad((string)$orderId,6,'0',STR_PAD_LEFT)?> chưa được thanh toán.
     <a href="<?=e(url('ntg/thanh-toan-sepay.php?don='.$orderId))?>">Tiếp tục thanh toán</a>
   </div>
  <?php else:$tickets=ntgOrderTickets($orderId,$person);?>
  <section class="ntg-ticket-group">
  <h2><?=e($order['TenSuKien'])?> · <?=count($tickets)?> vé</h2>
  <div class="ntg-digital-grid">
  <?php foreach($tickets as $i=>$ticket):
     $qr=(string)($ticket['MaQR']?:('VENE-VE-'.str_pad((string)$ticket['MaVe'],3,'0',STR_PAD_LEFT)));
  ?>
    <article class="ntg-panel ntg-digital-ticket">
      <div>
        <h3>THÔNG TIN VÉ</h3>
        <strong><?=e($ticket['TenSuKien'])?></strong>
        <p>Vé <?=$i+1?>/<?=count($tickets)?> · <?=e($ticket['TenLoaiVe'])?></p>
        <div class="ntg-info-line"><span>Mã vé</span><strong><?=e($qr)?></strong></div>
        <div class="ntg-info-line"><span>Mã đơn hàng</span><strong>VENE-<?=str_pad((string)$orderId,6,'0',STR_PAD_LEFT)?></strong></div>
        <div class="ntg-info-line"><span>Thời gian</span><strong><?=e(date('d/m/Y H:i',strtotime($ticket['ThoiGianBatDau'])))?></strong></div>
        <div class="ntg-info-line"><span>Địa điểm</span><strong><?=e($ticket['DiaDiemToChuc'])?></strong></div>
        <div class="ntg-info-line"><span>Loại vé</span><strong><?=e($ticket['TenLoaiVe'])?> · <?=e(ntgMoney((float)$ticket['GiaVe']))?></strong></div>
        <div class="ntg-info-line"><span>Người tham gia</span><strong><?=e($person['TenNguoiThamGia'])?></strong></div>
        <div class="ntg-info-line"><span>Trạng thái check-in</span><strong><?= $ticket['TrangThaiCheckin']?'Đã check-in':'Chưa check-in' ?></strong></div>
      </div>
      <div class="ntg-qr-side">
        <h3>VÙNG HIỂN THỊ MÃ QR</h3>
        <div class="ntg-qr" data-qr="<?=e($qr)?>" aria-label="<?=e('Mã QR cho vé '.$qr)?>"></div>
        <p>Đưa mã này cho nhân viên quét tại cổng check-in.</p>
      </div>
    </article>
  <?php endforeach;?>
  </div></section>
  <?php endif;?>
 <?php endforeach;?>
<?php endif;?>
<a class="ntg-secondary-link" href="<?=e(url('ntg/kham-pha-su-kien.php'))?>">← Về trang chủ</a>
</div>
<script src="<?=e(url('assets/vendor/qrcode.min.js'))?>" defer></script>
<script src="<?=e(url('assets/js/ntg/ve-cua-toi.js'))?>" defer></script>
<?php require __DIR__.'/../../app/views/partials/ntg/footer.php'; ?>
