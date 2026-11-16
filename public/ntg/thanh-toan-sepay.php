<?php
declare(strict_types=1);
require_once __DIR__.'/../../app/core/SepayService.php';
$person=ntgLoginRequired();
$id=(int)($_GET['don']??0);
$order=ntgOrder($id,$person);
if(!$order){http_response_code(404);}
$config=sepayConfig();
$error='';
$fields=null;
if($order && $config && $order['TrangThaiThanhToan']==='CHO_THANH_TOAN') {
    try{$fields=sepayFields($order,$config,$person);}
    catch(DomainException $ex){$error=$ex->getMessage();}
}
$ntgTitle='Thanh toán SePay Sandbox';
require __DIR__.'/../../app/views/partials/ntg/header.php';
?>
<div class="ntg-subpage">
<header class="ntg-page-title"><h1>Thanh toán SePay</h1><p>Thanh toán thử nghiệm bằng QR chuyển khoản trên SePay Sandbox.</p></header>
<?php if(!$order):?><section class="ntg-panel ntg-empty">Không tìm thấy đơn đặt vé.</section>
<?php else:?>
<div class="ntg-two-cols">
<section class="ntg-panel">
<h2>CỔNG THANH TOÁN SEPAY</h2>
<h1 class="ntg-pay-logo">SePay</h1>
<p class="ntg-sandbox">Môi trường Sandbox – giao dịch thử nghiệm, không phát sinh tiền thật.</p>
<p>Đơn chỉ chuyển sang trạng thái <strong>Đã thanh toán</strong> khi VéNè nhận IPN hợp lệ từ SePay.</p>
<?php if($error):?><div class="ntg-alert"><?=e($error)?></div><?php endif;?>
<?php if($order['TrangThaiThanhToan']==='DA_THANH_TOAN'):?>
<a class="ntg-primary-button" href="<?=e(url('ntg/ket-qua-thanh-toan.php?don='.$id))?>">Xem vé điện tử</a>
<?php elseif(!$config):?>
<div class="ntg-alert">Chưa cấu hình Merchant ID và Secret Key Sandbox trong app/config/local.php. Đơn vẫn chờ thanh toán.</div>
<?php elseif($fields):?>
<form action="https://pay-sandbox.sepay.vn/v1/checkout/init" method="post">
<?php foreach($fields as $name=>$value):?>
<input type="hidden" name="<?=e($name)?>" value="<?=e($value)?>">
<?php endforeach;?>
<button class="ntg-primary-button" type="submit">Tiếp tục thanh toán SePay →</button>
</form>
<?php endif;?>
<a class="ntg-secondary-link" href="<?=e(url('ntg/lich-su-dat-ve.php'))?>">Quay lại lịch sử đặt vé</a>
</section>
<section class="ntg-panel">
<h2>THÔNG TIN ĐƠN ĐẶT VÉ</h2>
<div class="ntg-info-line"><span>Mã đơn</span><strong><?=e(sepayInvoice($id))?></strong></div>
<h3><?=e($order['TenSuKien'])?></h3>
<div class="ntg-info-line"><span>Người đặt</span><strong><?=e($person['TenNguoiThamGia'])?></strong></div>
<div class="ntg-info-line"><span>Số lượng</span><strong><?=(int)$order['SoLuong']?> vé</strong></div>
<div class="ntg-info-line ntg-total"><span>Tổng tiền</span><strong><?=e(ntgMoney((float)$order['TongTien']))?></strong></div>
<div class="ntg-info-line"><span>Trạng thái</span><strong><?=e($order['TrangThaiThanhToan']==='DA_THANH_TOAN'?'Đã thanh toán':'Chờ thanh toán')?></strong></div>
</section>
</div>
<?php endif;?>
</div>
<?php require __DIR__.'/../../app/views/partials/ntg/footer.php'; ?>
