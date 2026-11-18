<?php
declare(strict_types=1);
require_once __DIR__.'/../../app/core/ReservationService.php';
$person=ntgLoginRequired();
$id=(int)($_GET['don']??0);
$order=ntgOrder($id,$person);
// Only reconcile an invoice after confirming that it belongs to this user.
if($order){
    reservationExpireInvoice($id);
    $order=ntgOrder($id,$person);
}
if(!$order){http_response_code(404);}
$config=sepayConfig();
$error='';
$fields=null;
if($order && $config && $order['TrangThaiThanhToan']==='CHO_THANH_TOAN') {
    if(reservationMarkCheckout($id)){
        try{$fields=sepayFields($order,$config,$person);}
        catch(DomainException $ex){$error=$ex->getMessage();}
    }
}
$expired=$order && $order['TrangThaiThanhToan']==='CHO_THANH_TOAN'
    && reservationExpired((string)$order['NgayLap']);
$deadline=$order?date('d/m/Y H:i:s',reservationDeadline((string)$order['NgayLap'])):'';

// Group the actual tickets belonging to this invoice, not an old draft.
// Each issued ticket belongs to one type; display a per-type quantity and amount.
$ticketLines=[];
if($order){
    foreach(ntgOrderTickets($id,$person) as $ticket){
        $typeId=(int)$ticket['MaLoaiVe'];
        if(!isset($ticketLines[$typeId])){
            $ticketLines[$typeId]=[
                'name'=>(string)$ticket['TenLoaiVe'],
                'price'=>(float)$ticket['GiaVe'],
                'qty'=>0,
            ];
        }
        $ticketLines[$typeId]['qty']++;
    }
}
$ntgTitle='Thanh toán SePay Sandbox';
require __DIR__.'/../../app/views/partials/ntg/header.php';
?>

<div class="ntg-subpage ntg-sepay-page">
  <div class="ntg-sepay-shell">
    <header class="ntg-page-title ntg-sepay-header">
      <div class="ntg-sepay-header-copy">
        <h1>Thanh toán SePay</h1>
        <p>Thanh toán thử nghiệm bằng QR chuyển khoản trên SePay Sandbox.</p>
      </div>
      <?php if($order && $order['TrangThaiThanhToan']==='CHO_THANH_TOAN' && !$expired):?>
      <div class="ntg-sepay-timer" role="timer" aria-label="Thời gian giữ vé còn lại" title="Giữ vé đến <?=e($deadline)?>">
        <span class="ntg-sepay-timer-label">Thời gian còn lại</span>
        <strong id="vene-hold-countdown" data-deadline="<?=reservationDeadline((string)$order['NgayLap'])*1000?>">Đang tính…</strong>
      </div>
      <?php endif;?>
    </header>
    <?php if(!$order):?>
      <section class="ntg-panel ntg-empty">Không tìm thấy đơn đặt vé.</section>
    <?php else:?>
    <div class="ntg-sepay-grid">
      <section class="ntg-panel ntg-sepay-panel ntg-sepay-gateway">
        <h2>CỔNG THANH TOÁN</h2>
        <h3 class="ntg-pay-logo">SePay</h3>
        <p class="ntg-sandbox">Môi trường Sandbox – không phát sinh tiền thật.</p>
        <p class="ntg-sepay-note">Đơn chỉ được xác nhận thanh toán khi hệ thống nhận IPN hợp lệ từ SePay.</p>

        <?php if($error):?><div class="ntg-alert" role="alert"><?=e($error)?></div><?php endif;?>
        <?php if($order['TrangThaiThanhToan']==='DA_HUY'):?>
          <div class="ntg-alert">Đơn đã hết hạn giữ vé và đã được hủy an toàn. Vé đã được trả về kho.</div>
        <?php elseif($expired):?>
          <div class="ntg-alert">Đã quá 15 phút giữ vé. Hệ thống đang đối soát với SePay; chưa thể tiếp tục thanh toán hoặc giải phóng vé cho đến khi SePay xác nhận hủy.</div>
        <?php elseif($order['TrangThaiThanhToan']==='CHO_THANH_TOAN' && !$config):?>
          <div class="ntg-alert">Chưa cấu hình Merchant ID và Secret Key Sandbox trong app/config/local.php. Đơn vẫn chờ thanh toán.</div>
        <?php endif;?>
      </section>

      <section class="ntg-panel ntg-sepay-panel ntg-sepay-order">
        <h2>THÔNG TIN ĐƠN VÉ</h2>
        <h3><?=e($order['TenSuKien'])?></h3>
        <div class="ntg-info-line"><span>Mã đơn</span><strong><?=e(sepayInvoice($id))?></strong></div>
        <div class="ntg-info-line"><span>Người đặt</span><strong><?=e($person['TenNguoiThamGia'])?></strong></div>
        <div class="ntg-info-line"><span>Số lượng</span><strong><?=(int)$order['SoLuong']?> vé</strong></div>

        <?php if($ticketLines):?>
        <div class="ntg-sepay-ticket-details">
          <p class="ntg-sepay-ticket-heading">Chi tiết vé</p>
          <?php foreach($ticketLines as $line):?>
          <div class="ntg-info-line ntg-sepay-ticket-line">
            <span><?=e($line['name'])?> × <?=(int)$line['qty']?></span>
            <strong><?=e(ntgMoney($line['price']*$line['qty']))?></strong>
          </div>
          <?php endforeach;?>
        </div>
        <?php endif;?>

        <div class="ntg-sepay-total">
          <span>Tổng thanh toán</span>
          <strong><?=e(ntgMoney((float)$order['TongTien']))?></strong>
        </div>

        <div class="ntg-sepay-order-status-block">
          <div class="ntg-info-line ntg-sepay-status-row">
            <span>Trạng thái</span>
            <strong class="ntg-sepay-status <?=e($order['TrangThaiThanhToan']==='DA_THANH_TOAN'?'is-paid':($order['TrangThaiThanhToan']==='DA_HUY'?'is-canceled':'is-pending'))?>"><?=e($order['TrangThaiThanhToan']==='DA_THANH_TOAN'?'Đã thanh toán':($order['TrangThaiThanhToan']==='DA_HUY'?'Đã hủy':($expired?'Hết hạn – đang đối soát':'Chờ thanh toán')))?></strong>
          </div>
        </div>
      </section>
    </div>

    <div class="ntg-sepay-actions">
      <a class="ntg-secondary-link" href="<?=e(url('ntg/lich-su-dat-ve.php'))?>">← Lịch sử đặt vé</a>
      <div class="ntg-sepay-action-primary">
        <?php if($order['TrangThaiThanhToan']==='DA_THANH_TOAN'):?>
          <a class="ntg-primary-button" href="<?=e(url('ntg/ket-qua-thanh-toan.php?don='.$id))?>">Xem vé điện tử →</a>
        <?php elseif($order['TrangThaiThanhToan']==='DA_HUY' || $expired):?>
          <?php /* No checkout action while canceled or pending gateway cancellation. */ ?>
        <?php elseif($fields):?>
          <form action="https://pay-sandbox.sepay.vn/v1/checkout/init" method="post">
            <?php foreach($fields as $name=>$value):?>
            <input type="hidden" name="<?=e($name)?>" value="<?=e($value)?>">
            <?php endforeach;?>
            <button class="ntg-primary-button" type="submit">Tiếp tục thanh toán →</button>
          </form>
        <?php endif;?>
      </div>
    </div>
    <?php endif;?>
  </div>
</div>
<script src="<?=e(url('assets/js/ntg/giu-ve.js'))?>" defer></script>
<?php require __DIR__.'/../../app/views/partials/ntg/footer.php'; ?>
