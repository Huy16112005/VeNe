<?php
declare(strict_types=1);
require_once __DIR__.'/../../app/core/ReservationService.php';
require_once __DIR__.'/../../app/core/SePayQrTestService.php';
require_once __DIR__.'/../../app/core/SePayQrLiveService.php';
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
// The two SePay products have separate checkout flows. Embedded QR is available
// only for newly reserved orders that were never opened on Payment Gateway.
$qrTestCfg=sepayQrTestConfig();
$qrLiveEnabled=sepayQrLiveEnabled();
$qrLiveCfg=sepayQrLiveConfig();
$checkoutStarted=false;
if($order){
    $startedStatement=db()->prepare('SELECT ThanhToanBatDauLuc FROM hoadon WHERE MaHoaDon=?');
    $startedStatement->execute([$id]);
    $checkoutStarted=$startedStatement->fetchColumn()!==null;
}
$liveQrReady=false;
if($order && $qrLiveCfg && $order['TrangThaiThanhToan']==='CHO_THANH_TOAN' && !$expired){
    try {
        $liveQrReady=sepayQrLiveMarkCheckout($id);
    } catch(Throwable $ex){
        error_log('VéNè Live QR checkout: '.$ex->getMessage());
        $error='Không thể chuẩn bị thanh toán Live. Vui lòng kiểm tra migration 009 và cấu hình SePay.';
    }
}
$testQrReady=$order && $qrTestCfg && !$checkoutStarted
    && $order['TrangThaiThanhToan']==='CHO_THANH_TOAN' && !$expired;
$embeddedQr=$liveQrReady || $testQrReady;
$qrCfg=$liveQrReady?$qrLiveCfg:$qrTestCfg;
$qrImageUrl=$liveQrReady?sepayQrLiveImageUrl($order,$qrLiveCfg)
    :($testQrReady?sepayQrTestImageUrl($order,$qrTestCfg):null);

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
        }elseif($embeddedQr){
            $error=$liveQrReady
                ? 'Đơn này đã có mã QR chuyển khoản thật, vui lòng quét QR để thanh toán.'
                : 'Đơn này đang dùng mã QR Test Mode trực tiếp trên VéNè.';
        }elseif(!$config){
            $error=$qrLiveEnabled
                ? 'SePay Live chưa được cấu hình hợp lệ hoặc đơn đã bắt đầu thanh toán bằng phương thức khác.'
                : 'Chưa cấu hình SePay Sandbox.';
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
$ntgTitle=$qrLiveEnabled?'Thanh toán chuyển khoản ngân hàng':'Thanh toán SePay Sandbox';
require __DIR__.'/../../app/views/partials/ntg/header.php';
?>

<div class="ntg-subpage ntg-sepay-page">
  <div class="ntg-sepay-shell">
    <header class="ntg-page-title ntg-sepay-header">
      <div class="ntg-sepay-header-copy">
        <h1>Thanh toán SePay</h1>
        <?php if(!$embeddedQr):?><p><?=e($qrLiveEnabled
            ? 'Thanh toán bằng chuyển khoản ngân hàng thật qua SePay Live.'
            : 'Thanh toán thử nghiệm bằng QR chuyển khoản trên SePay Sandbox.')?></p><?php endif;?>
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
        <?php if($embeddedQr):?>
          <h2>QUÉT MÃ QR THANH TOÁN</h2>
          <div class="ntg-embedded-qr-layout" id="vene-qr-payment"
              data-status-url="<?=e(url('ntg/trang-thai-qr.php?don='.$id))?>"
              data-success-url="<?=e(url('ntg/ket-qua-thanh-toan.php?don='.$id))?>">
            <div class="ntg-embedded-qr-picture">
              <img src="<?=e($qrImageUrl)?>" alt="Mã VietQR <?= $liveQrReady?'chuyển khoản thật':'Test Mode' ?> cho <?=e(sepayInvoice($id))?>" width="210" height="210">
            </div>
            <div class="ntg-embedded-qr-info">
              <p class="ntg-embedded-qr-amount"><?=e(ntgMoney((float)$order['TongTien']))?></p>
              <div class="ntg-embedded-qr-line"><span><?= $liveQrReady?'Ngân hàng nhận':'Ngân hàng Test Mode' ?></span><strong><?=e($qrCfg['bank'])?></strong></div>
              <div class="ntg-embedded-qr-line"><span><?= $liveQrReady?'Số tài khoản nhận':'Số tài khoản giả lập' ?></span><strong><?=e($qrCfg['account_number'])?></strong></div>
              <?php if($qrCfg['account_name']!==''):?>
              <div class="ntg-embedded-qr-line"><span>Tên tài khoản</span><strong><?=e($qrCfg['account_name'])?></strong></div>
              <?php endif;?>
              <div class="ntg-embedded-qr-line"><span>Nội dung</span><strong><?=e($liveQrReady?sepayQrLiveCode($id):sepayQrTestCode($id))?></strong></div>
              <?php if($liveQrReady):?>
              <p class="ntg-sepay-note">Đây là chuyển khoản tiền thật. Chỉ chuyển đúng số tiền và nội dung hiển thị. Nếu đã chuyển nhưng chưa được xác nhận, không chuyển lần nữa; hãy liên hệ QTV để đối soát.</p>
              <?php endif;?>
              <p class="ntg-embedded-qr-wait" id="vene-qr-wait" role="status" aria-live="polite">Đang chờ xác nhận thanh toán…</p>
            </div>
          </div>
        <?php else:?>
          <h2>CỔNG THANH TOÁN</h2>
          <h3 class="ntg-pay-logo">SePay</h3>
          <p class="ntg-sandbox"><?=e($qrLiveEnabled
              ? 'SePay Live – giao dịch chuyển khoản bằng tiền thật.'
              : 'Môi trường Sandbox – không phát sinh tiền thật.')?></p>
          <p class="ntg-sepay-note">Đơn chỉ được xác nhận thanh toán khi hệ thống nhận IPN hợp lệ từ SePay.</p>
        <?php endif;?>

        <?php if($error):?><div class="ntg-alert" role="alert"><?=e($error)?></div><?php endif;?>
        <?php if($order['TrangThaiThanhToan']==='DA_HUY'):?>
          <div class="ntg-alert">Đơn đã hết hạn giữ vé và đã được hủy an toàn. Vé đã được trả về kho.</div>
        <?php elseif($expired):?>
          <div class="ntg-alert"><?=e($qrLiveEnabled
              ? 'Đơn đã quá 15 phút. Không chuyển khoản nữa. Nếu đã chuyển tiền, vui lòng liên hệ QTV để đối soát; hệ thống không tự xác nhận giao dịch muộn.'
              : 'Đã quá 15 phút giữ vé. Hệ thống đang đối soát với SePay; chưa thể tiếp tục thanh toán hoặc giải phóng vé cho đến khi SePay xác nhận hủy.')?></div>
        <?php elseif($order['TrangThaiThanhToan']==='CHO_THANH_TOAN' && !$embeddedQr && !$config):?>
          <div class="ntg-alert"><?=e($qrLiveEnabled
              ? 'SePay Live chưa sẵn sàng hoặc đơn đã bắt đầu thanh toán qua kênh khác. Kiểm tra cấu hình ngân hàng, webhook HTTPS và migration 009.'
              : 'Chưa cấu hình Merchant ID và Secret Key Sandbox trong app/config/local.php. Đơn vẫn chờ thanh toán.')?></div>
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
        <?php elseif($embeddedQr):?>
          <span class="ntg-embedded-qr-action"><?=e($liveQrReady?'Đang chờ chuyển khoản được SePay xác nhận…':'Đang chờ giao dịch Test Mode…')?></span>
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
<?php if($embeddedQr):?><script src="<?=e(url('assets/js/ntg/sepay-qr-test.js'))?>?v=<?= (int)filemtime(dirname(__DIR__).'/assets/js/ntg/sepay-qr-test.js') ?>" defer></script><?php endif;?>
<script src="<?=e(url('assets/js/ntg/sepay-checkout.js'))?>?v=<?= (int)filemtime(dirname(__DIR__).'/assets/js/ntg/sepay-checkout.js') ?>" defer></script>
<?php require __DIR__.'/../../app/views/partials/ntg/footer.php'; ?>
