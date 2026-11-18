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
$checkoutFields=null;
$expired=$order && $order['TrangThaiThanhToan']==='CHO_THANH_TOAN'
    && reservationExpired((string)$order['NgayLap']);
$deadline=$order?date('d/m/Y H:i:s',reservationDeadline((string)$order['NgayLap'])):'';

// Viewing this page must NOT mark checkout as started. Only the user's
// explicit payment click creates a signed SePay handoff.
$isAjax=($_SERVER['HTTP_X_REQUESTED_WITH']??'')==='XMLHttpRequest'
    && str_contains((string)($_SERVER['HTTP_ACCEPT']??''),'application/json');
if($_SERVER['REQUEST_METHOD']==='POST'){
    try{
        verify_csrf();
        if(($_POST['action']??'')!=='begin_checkout'){
            $error='Yêu cầu thanh toán không hợp lệ.';
        }elseif(!$order || $order['TrangThaiThanhToan']!=='CHO_THANH_TOAN' || $expired){
            $error='Đơn này đã hết hạn hoặc không còn chờ thanh toán.';
        }elseif(!$config){
            $error='Chưa cấu hình SePay Sandbox.';
        }elseif(!reservationMarkCheckout($id)){
            $error='Không thể mở thanh toán cho đơn này. Vui lòng tải lại trang.';
        }else{
            // Only the explicit payment click marks checkout as started.
            // Both fetch and the no-JS fallback use this same checked endpoint.
            $checkoutFields=sepayFields($order,$config,$person);
        }
    }catch(DomainException $ex){
        $error=$ex->getMessage();
    }
}
if($isAjax && $_SERVER['REQUEST_METHOD']==='POST'){
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: private, no-store');
    if($checkoutFields!==null){
        echo json_encode(['success'=>true,'fields'=>$checkoutFields],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
    }else{
        http_response_code(422);
        echo json_encode(['success'=>false,'error'=>$error?:'Không thể bắt đầu thanh toán.'],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
    }
    exit;
}
// Fallback for browsers with JavaScript disabled. Normal browsers stay on
// VéNè while fetching signed fields, then post directly to SePay.
if($checkoutFields!==null){
    header('Cache-Control: private, no-store');
    ?>
<!doctype html>
<html lang="vi">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Chuyển đến SePay · VéNè</title></head>
<body>
  <p>Đang chuyển đến cổng thanh toán SePay Sandbox…</p>
  <form id="vene-sepay-handoff" action="https://pay-sandbox.sepay.vn/v1/checkout/init" method="post">
    <?php foreach($checkoutFields as $name=>$value):?>
    <input type="hidden" name="<?=e($name)?>" value="<?=e($value)?>">
    <?php endforeach;?>
    <button type="submit">Tiếp tục đến SePay</button>
  </form>
  <script>document.getElementById('vene-sepay-handoff').submit();</script>
</body>
</html>
    <?php
    exit;
}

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
        <?php elseif($config):?>
          <form method="post" action="<?=e(url('ntg/thanh-toan-sepay.php?don='.$id))?>" data-sepay-checkout>
            <?=csrf_field()?>
            <input type="hidden" name="action" value="begin_checkout">
            <button class="ntg-primary-button" type="submit">Tiếp tục thanh toán →</button>
            <span id="vene-sepay-ajax-status" class="ntg-sepay-transfer-status" role="status" aria-live="polite"></span>
          </form>
        <?php endif;?>
      </div>
    </div>
    <?php endif;?>
  </div>
</div>
<script src="<?=e(url('assets/js/ntg/giu-ve.js'))?>" defer></script>
<script src="<?=e(url('assets/js/ntg/sepay-checkout.js'))?>?v=<?= (int)filemtime(dirname(__DIR__).'/assets/js/ntg/sepay-checkout.js') ?>" defer></script>
<?php require __DIR__.'/../../app/views/partials/ntg/footer.php'; ?>
