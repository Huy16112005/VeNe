<?php
declare(strict_types=1);
require_once __DIR__.'/../../app/core/ParticipantService.php';
$person=ntgLoginRequired();
$id=(int)($_GET['don']??$_POST['don']??0);
$order=ntgOrder($id,$person);
if(!$order){http_response_code(404);}
$error='';
$config=ntgVnpConfig();
if($order && $_SERVER['REQUEST_METHOD']==='POST'){
    try {
       verify_csrf();
       if($order['TrangThaiThanhToan']!=='CHO_THANH_TOAN')redirect('ntg/ket-qua-thanh-toan.php?don='.$id);
       if(!$config || empty($config['return_url']))throw new DomainException('VNPay Sandbox chưa được cấu hình. Vui lòng thiết lập trong app/config/local.php.');
       $payUrl=$config['pay_url']??'https://sandbox.vnpayment.vn/paymentv2/vpcpay.html';
       if($payUrl!=='https://sandbox.vnpayment.vn/paymentv2/vpcpay.html')throw new DomainException('Chỉ sử dụng cổng VNPay Sandbox khi kiểm thử.');
       $previous=(string)($order['MaGiaoDich']??'');
       $reference=preg_match('/^'.preg_quote((string)$id,'/').'-[A-F0-9]{10}$/D',$previous)
         ?$previous : $id.'-'.strtoupper(bin2hex(random_bytes(5)));
       $pdo=db();
       $update=$pdo->prepare("UPDATE hoadon SET MaGiaoDich=? WHERE MaHoaDon=? AND TrangThaiThanhToan='CHO_THANH_TOAN'");
       $update->execute([$reference,$id]);
       $now=new DateTimeImmutable('now',new DateTimeZone('Asia/Ho_Chi_Minh'));
       $fields=[
         'vnp_Version'=>'2.1.0',
         'vnp_Command'=>'pay',
         'vnp_TmnCode'=>(string)$config['tmn_code'],
         'vnp_Amount'=>(string)(int)round(((float)$order['TongTien'])*100),
         'vnp_CurrCode'=>'VND',
         'vnp_TxnRef'=>$reference,
         'vnp_OrderInfo'=>'Thanh toan don VeNe '.$id,
         'vnp_OrderType'=>'other',
         'vnp_Locale'=>'vn',
         'vnp_ReturnUrl'=>(string)$config['return_url'],
         'vnp_IpAddr'=>$_SERVER['REMOTE_ADDR']??'127.0.0.1',
         'vnp_CreateDate'=>$now->format('YmdHis'),
         'vnp_ExpireDate'=>$now->modify('+15 minutes')->format('YmdHis')
       ];
       $fields['vnp_SecureHash']=ntgVnpSign($fields,(string)$config['hash_secret']);
       header('Location: '.$payUrl.'?'.http_build_query($fields,'','&',PHP_QUERY_RFC1738),true,303);
       exit;
    }catch(DomainException $ex){$error=$ex->getMessage();}
}
$ntgTitle='Thanh toán VNPay';
require __DIR__.'/../../app/views/partials/ntg/header.php';
?>
<div class="ntg-subpage">
<header class="ntg-page-title"><h1>Thanh toán VNPay</h1><p>Kiểm tra đơn hàng trước khi chuyển sang cổng thanh toán Sandbox.</p></header>
<?php if(!$order):?><div class="ntg-panel ntg-empty">Không tìm thấy đơn đặt vé.</div>
<?php else:?>
<div class="ntg-two-cols">
 <section class="ntg-panel">
   <h2>THÔNG TIN CỔNG THANH TOÁN</h2>
   <h1 class="ntg-pay-logo">VNPay</h1><p>Cổng thanh toán VNPay</p>
   <p class="ntg-sandbox">Môi trường Sandbox – chỉ dùng để thử nghiệm.</p>
   <h3>Bạn sắp được chuyển đến trang thanh toán VNPay</h3>
   <ol class="ntg-steps"><li>Kiểm tra lại thông tin đơn đặt vé bên phải.</li>
   <li>Nhấn “Tiếp tục thanh toán” để mở cổng VNPay Sandbox.</li>
   <li>Sau khi thanh toán thành công, vé điện tử kèm mã QR sẽ xuất hiện.</li></ol>
   <?php if($error):?><div class="ntg-alert" role="alert"><?=e($error)?></div><?php endif;?>
   <?php if($order['TrangThaiThanhToan']==='DA_THANH_TOAN'):?>
      <a class="ntg-primary-button" href="<?=e(url('ntg/ket-qua-thanh-toan.php?don='.$id))?>">Xem kết quả thanh toán</a>
   <?php elseif(!$config || empty($config['return_url'])):?>
      <div class="ntg-alert">Chưa có thông tin VNPay Sandbox trong cấu hình máy. Đơn đang chờ thanh toán, không tự xác nhận.</div>
   <?php else:?>
      <form method="post"><?=csrf_field()?><input type="hidden" name="don" value="<?=$id?>">
      <button type="submit" class="ntg-primary-button">Tiếp tục thanh toán →</button></form>
   <?php endif;?>
   <a class="ntg-secondary-link" href="<?=e(url('ntg/lich-su-dat-ve.php'))?>">Quay lại lịch sử đặt vé</a>
 </section>
 <section class="ntg-panel">
    <h2>TÓM TẮT ĐƠN ĐẶT VÉ</h2>
    <div class="ntg-info-line"><span>Mã đơn hàng</span><strong>VENE-<?=str_pad((string)$id,6,'0',STR_PAD_LEFT)?></strong></div>
    <h3><?=e($order['TenSuKien'])?></h3>
    <div class="ntg-info-line"><span>Thời gian</span><strong><?=e(date('d/m/Y H:i',strtotime($order['ThoiGianBatDau'])))?></strong></div>
    <div class="ntg-info-line"><span>Địa điểm</span><strong><?=e($order['DiaDiemToChuc'])?></strong></div>
    <div class="ntg-info-line"><span>Ban tổ chức</span><strong><?=e($order['TenBanToChuc'])?></strong></div>
    <div class="ntg-info-line"><span>Người đặt</span><strong><?=e($person['TenNguoiThamGia'])?></strong></div>
    <div class="ntg-info-line"><span>Số lượng</span><strong><?=$order['SoLuong']?> vé</strong></div>
    <div class="ntg-info-line ntg-total"><span>Tổng tiền cần thanh toán</span><strong><?=e(ntgMoney((float)$order['TongTien']))?></strong></div>
 </section>
</div>
<?php endif;?>
</div>
<?php require __DIR__.'/../../app/views/partials/ntg/footer.php'; ?>
