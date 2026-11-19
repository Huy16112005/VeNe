<?php
declare(strict_types=1);
require_once __DIR__.'/../../app/core/ParticipantService.php';
$person=ntgLoginRequired();
// Mỗi lượt xem vé phải xuất phát từ một đơn cụ thể trong lịch sử đặt vé.
$id=(int)($_GET['don']??0);
if($id<=0)redirect('ntg/lich-su-dat-ve.php');
$order=ntgOrder($id,$person);
require_once __DIR__.'/../../app/core/TicketEmailService.php';
$emailMessage='';
if(($_SERVER['REQUEST_METHOD']??'')==='POST'){
    try {
        verify_csrf();
        if(($_POST['action']??'')!=='email_tickets' || !$order
            || $order['TrangThaiThanhToan']!=='DA_THANH_TOAN'){
            throw new DomainException('Không thể gửi email cho đơn vé này.');
        }
        $send=veneDispatchPaidTicketEmail($id);
        $emailMessage=match($send){
            'sent'=>'Máy chủ email đã tiếp nhận vé điện tử. Vui lòng kiểm tra hộp thư và thư rác.',
            'sending'=>'Email đang được gửi hoặc đã được xử lý, vui lòng kiểm tra lại.',
            default=>'Chưa gửi được email. Vé của bạn vẫn có thể xem ở trang này.',
        };
    } catch (DomainException $ex) {
        $emailMessage=$ex->getMessage();
    }
}
$emailStatus=$order && $order['TrangThaiThanhToan']==='DA_THANH_TOAN'
    ? veneTicketEmailStatus($id) : null;
// Chỉ người sở hữu đơn đã thanh toán mới xem được vé/QR.
if(!$order || $order['TrangThaiThanhToan']!=='DA_THANH_TOAN'){
    http_response_code(404);
    $orders=[];
}else{
    $orders=[$order];
}
$ntgTitle='Vé điện tử của tôi';
require __DIR__.'/../../app/views/partials/ntg/header.php';
?>
<div class="ntg-subpage">
<header class="ntg-page-title"><h1>Vé điện tử</h1></header>
<?php if($emailMessage):?><div class="ntg-alert" role="status"><?=e($emailMessage)?></div><?php endif;?>
<?php if(!$orders):?>
  <section class="ntg-panel ntg-empty"><h2>Chưa có vé điện tử</h2>
  <p>Vé sẽ xuất hiện khi đơn đặt vé của bạn đã được xác nhận.</p>
  <a class="ntg-primary-button" href="<?=e(url('ntg/lich-su-dat-ve.php'))?>">Về lịch sử đặt vé</a></section>
<?php else:?>
 <?php foreach($orders as $order):$orderId=(int)$order['MaHoaDon']; ?>
  <?php $tickets=ntgOrderTickets($orderId,$person); ?>
  <section class="ntg-ticket-group">
  <h2><?=e($order['TenSuKien'])?> · <?=count($tickets)?> vé</h2>
  <?php if(($emailStatus['TrangThai']??'')!=='DA_GUI'
    && ($emailStatus['TrangThai']??'')!=='DANG_GUI'
    && (int)($emailStatus['SoLanThu']??0)<6):?>
    <form method="post" class="ntg-ticket-email-action">
      <?=csrf_field()?><input type="hidden" name="action" value="email_tickets">
      <button type="submit" class="ntg-secondary-link">Gửi vé đến email</button>
    </form>
  <?php endif;?>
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
        <div class="ntg-qr" data-qr="<?=e($qr)?>" aria-label="<?=e('Mã QR cho vé '.$qr)?>"></div>
        <p>Đưa mã này cho nhân viên quét tại cổng check-in.</p>
      </div>
    </article>
  <?php endforeach;?>
  </div></section>
 <?php endforeach;?>
<?php endif;?>
<a class="ntg-secondary-link" href="<?=e(url('ntg/lich-su-dat-ve.php'))?>">← Về lịch sử đặt vé</a>
</div>
<script src="<?=e(url('assets/vendor/qrcode.min.js'))?>" defer></script>
<script src="<?=e(url('assets/js/ntg/ve-cua-toi.js'))?>" defer></script>
<?php require __DIR__.'/../../app/views/partials/ntg/footer.php'; ?>
