<?php
declare(strict_types=1);
require_once __DIR__.'/../../app/core/ParticipantService.php';
$person=ntgLoginRequired();
$error='';
if(isset($_GET['vnp_SecureHash'])){
    try{
        $config=ntgVnpConfig();
        if(!$config || !ntgVnpVerify($_GET,$config))throw new DomainException('Chữ ký phản hồi VNPay không hợp lệ.');
        $reference=(string)($_GET['vnp_TxnRef']??'');
        if(!preg_match('/^([0-9]+)-[A-F0-9]{10}$/D',$reference,$m))throw new DomainException('Mã giao dịch VNPay không hợp lệ.');
        $orderId=(int)$m[1];
        $order=ntgOrder($orderId,$person);
        if(!$order || $order['MaGiaoDich']!==$reference)throw new DomainException('Không tìm thấy giao dịch của tài khoản này.');
        if((string)($_GET['vnp_TmnCode']??'')!==(string)$config['tmn_code'])throw new DomainException('Sai mã đối tác VNPay.');
        if((string)($_GET['vnp_Amount']??'')!==(string)(int)round((float)$order['TongTien']*100))throw new DomainException('Số tiền thanh toán không khớp.');
        if(($_GET['vnp_ResponseCode']??'')==='00' && ($_GET['vnp_TransactionStatus']??'')==='00'){
            $pdo=db();$pdo->beginTransaction();
            try{
                $stmt=$pdo->prepare("UPDATE hoadon SET TrangThaiThanhToan='DA_THANH_TOAN',
                  ThoiGianThanhToan=NOW()
                  WHERE MaHoaDon=? AND MaGiaoDich=? AND TrangThaiThanhToan='CHO_THANH_TOAN'");
                $stmt->execute([$orderId,$reference]);
                $pdo->commit();
            }catch(Throwable $ex){if($pdo->inTransaction())$pdo->rollBack();throw $ex;}
            redirect('ntg/ket-qua-thanh-toan.php?don='.$orderId);
        }
        $error='VNPay báo giao dịch chưa thành công. Đơn hàng vẫn ở trạng thái chờ thanh toán.';
        $id=$orderId;
    }catch(DomainException $ex){$error=$ex->getMessage();$id=0;}
}else{$id=(int)($_GET['don']??0);}
$order=ntgOrder($id,$person);
if(!$order && $error==='')http_response_code(404);
$paid=$order&&$order['TrangThaiThanhToan']==='DA_THANH_TOAN';
$tickets=$paid?ntgOrderTickets($id,$person):[];
$ntgTitle=$paid?'Đặt vé thành công':'Kết quả thanh toán';
require __DIR__.'/../../app/views/partials/ntg/header.php';
?>
<div class="ntg-subpage">
<header class="ntg-page-title"><h1><?=$paid?'Thanh toán thành công':'Kết quả đặt vé'?></h1></header>
<section class="ntg-panel ntg-result">
<?php if($error):?><div class="ntg-alert" role="alert"><?=e($error)?></div><?php endif;?>
<?php if(!$order):?>
  <h2>Không tìm thấy đơn hàng</h2>
  <a class="ntg-primary-button" href="<?=e(url('ntg/lich-su-dat-ve.php'))?>">Xem lịch sử</a>
<?php elseif($paid):?>
  <div class="ntg-success-icon" aria-hidden="true">✓</div>
  <h2>THÔNG BÁO THÀNH CÔNG</h2>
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
<?php else:?>
  <h2>Đơn đang chờ thanh toán</h2>
  <p>Đơn VENE-<?=str_pad((string)$id,6,'0',STR_PAD_LEFT)?> chưa được xác nhận thanh toán.</p>
  <a class="ntg-primary-button" href="<?=e(url('ntg/thanh-toan-vnpay.php?don='.$id))?>">Tiếp tục thanh toán</a>
<?php endif;?>
  <a class="ntg-secondary-link" href="<?=e(url('ntg/kham-pha-su-kien.php'))?>">Về trang chủ</a>
</section>
</div>
<?php require __DIR__.'/../../app/views/partials/ntg/footer.php'; ?>
