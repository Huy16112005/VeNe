<?php
declare(strict_types=1);
require_once __DIR__.'/../../app/core/ReservationService.php';
$person=ntgLoginRequired();
$error='';
// Return URLs only display status. Only an authenticated SePay IPN confirms payment.
$id=(int)($_GET['don']??0);
$order=ntgOrder($id,$person);
// Only reconcile an invoice after confirming that it belongs to this user.
if($order){
    reservationExpireInvoice($id);
    $order=ntgOrder($id,$person);
}
if(!$order && $error==='')http_response_code(404);
$paid=$order&&$order['TrangThaiThanhToan']==='DA_THANH_TOAN';
// Dự phòng tự động: nếu webhook xác nhận thanh toán nhưng mail chưa gửi được,
// thử lại khi NTG tới trang kết quả, không cần bấm nút và không gửi trùng.
if($paid){
    require_once __DIR__.'/../../app/core/TicketEmailService.php';
    veneDispatchPaidTicketEmail($id);
}
$tickets=$paid?ntgOrderTickets($id,$person):[];
$ntgTitle=$paid?'Đặt vé thành công':'Kết quả thanh toán';
require __DIR__.'/../../app/views/partials/ntg/header.php';
?>
<div class="ntg-subpage">
<header class="ntg-page-title"><h1><?=$paid?'Thông báo':'Kết quả đặt vé'?></h1></header>
<section class="ntg-panel ntg-result">
<?php if($error):?><div class="ntg-alert" role="alert"><?=e($error)?></div><?php endif;?>
<?php if(!$order):?>
  <h2>Không tìm thấy đơn hàng</h2>
  <a class="ntg-primary-button" href="<?=e(url('ntg/lich-su-dat-ve.php'))?>">Xem lịch sử</a>
<?php elseif($paid):?>
  <div class="ntg-success-icon" aria-hidden="true">✓</div>
  <h2>THANH TOÁN THÀNH CÔNG</h2>
  <p>Đơn VENE-<?=str_pad((string)$id,6,'0',STR_PAD_LEFT)?> đã được xác nhận. Vé điện tử của bạn đã sẵn sàng.</p>
  <div class="ntg-result-details">
    <h3>THÔNG TIN ĐƠN ĐÃ THANH TOÁN</h3>
    <div class="ntg-info-line"><span>Sự kiện</span><strong><?=e($order['TenSuKien'])?></strong></div>
    <div class="ntg-info-line"><span>Số lượng</span><strong><?=count($tickets)?> vé</strong></div>
    <div class="ntg-info-line"><span>Tổng tiền</span><strong><?=e(ntgMoney((float)$order['TongTien']))?></strong></div>
    <div class="ntg-info-line"><span>Trạng thái</span><strong>Đã thanh toán</strong></div>
    <div class="ntg-info-line"><span>Người tham gia</span><strong><?=e($person['TenNguoiThamGia'])?></strong></div>
  </div>
  <a class="ntg-primary-button" href="<?=e(url('ntg/ve-cua-toi.php?don='.$id))?>">Xem vé điện tử →</a>
<?php elseif($order['TrangThaiThanhToan']==='DA_HUY'):?>
  <h2>Đơn đã hủy</h2>
  <p>Thời gian giữ vé 15 phút đã hết. Đơn được hủy an toàn, vé được trả về kho.</p>
<?php elseif(reservationExpired((string)$order['NgayLap'])):?>
  <h2>Đơn hết hạn – đang đối soát</h2>
  <p>Hệ thống chưa nhận được xác nhận hủy từ SePay nên chưa giải phóng vé. Vui lòng kiểm tra lại sau.</p>
<?php else:?>
  <h2>Đơn đang chờ thanh toán</h2>
  <p>Đơn VENE-<?=str_pad((string)$id,6,'0',STR_PAD_LEFT)?> chưa được xác nhận thanh toán.</p>
  <a class="ntg-primary-button" href="<?=e(url('ntg/thanh-toan-sepay.php?don='.$id))?>">Tiếp tục thanh toán</a>
<?php endif;?>
  <a class="ntg-secondary-link" href="<?=e(url('ntg/kham-pha-su-kien.php'))?>">Về trang chủ</a>
</section>
</div>
<?php require __DIR__.'/../../app/views/partials/ntg/footer.php'; ?>
