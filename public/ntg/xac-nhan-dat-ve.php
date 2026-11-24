<?php
declare(strict_types=1);
require_once __DIR__.'/../../app/core/ParticipantService.php';

if($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')!=='place'){
    verify_csrf();
    $id=(int)($_POST['event_id']??0);
    $qty=$_POST['qty']??[];
    if(!is_array($qty))$qty=[];
    $_SESSION['ntg_draft']=['event'=>$id,'qty'=>$qty];
    redirect('ntg/xac-nhan-dat-ve.php');
}
$draft=$_SESSION['ntg_draft']??null;
if(!is_array($draft)){redirect('ntg/kham-pha-su-kien.php');}
$person=ntgLoginRequired();
$event=ntgEvent((int)$draft['event']);
if(!$event){unset($_SESSION['ntg_draft']);redirect('ntg/kham-pha-su-kien.php');}
// Release only gateway-confirmed cancellations before computing remaining stock.
require_once __DIR__.'/../../app/core/ReservationService.php';
reservationExpireBatch(3,(int)$event['MaSuKien']);
$types=ntgTicketTypes((int)$event['MaSuKien']);
$requested=is_array($draft['qty']??null)?$draft['qty']:[];
// An existing pending invoice has already reserved these tickets.
// Include those tickets when validating a retry of the same selection.
$heldByMe=[];
$pendingStmt=db()->prepare("SELECT v.MaLoaiVe,COUNT(*) AS SoVe
    FROM hoadon h JOIN dangky d ON d.MaHoaDon=h.MaHoaDon
    JOIN ve v ON v.MaVe=d.MaVe
    WHERE d.MaNguoiThamGia=? AND d.MaSuKien=?
      AND h.TrangThaiThanhToan='CHO_THANH_TOAN'
      AND h.NgayLap > DATE_SUB(NOW(), INTERVAL 15 MINUTE)
    GROUP BY v.MaLoaiVe");
$pendingStmt->execute([(int)$person['MaNguoiThamGia'],(int)$event['MaSuKien']]);
foreach($pendingStmt->fetchAll() as $line)
    $heldByMe[(int)$line['MaLoaiVe']]=(int)$line['SoVe'];
$selected=[];$total=0.0;$qtyTotal=0;$error='';
foreach($types as $type){
    $id=(int)$type['MaLoaiVe'];
    $raw=$requested[$id]??0;
    if(!ctype_digit((string)$raw) || (int)$raw>10){$error='Số lượng vé không hợp lệ.';continue;}
    $qty=(int)$raw;if(!$qty)continue;
    $remaining=(int)$type['SoLuongVe']-(int)$type['Issued']+(int)($heldByMe[$id]??0);
    if($qty>$remaining){$error='Không đủ vé cho loại '.(string)$type['TenLoaiVe'];continue;}
    $selected[]=['type'=>$type,'qty'=>$qty];
    $qtyTotal+=$qty;$total+=((float)$type['GiaVe'])*$qty;
}
if($qtyTotal<1||$qtyTotal>10)$error='Vui lòng chọn từ 1 đến 10 vé.';
if(strtotime($event['ThoiGianBatDau'])<=time())$error='Sự kiện đã đóng đăng ký.';
if($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')==='place'){
    try{
       verify_csrf();
       if($error!=='')throw new DomainException($error);
       $orderId=ntgCreateOrder((int)$event['MaSuKien'],$requested,$person);
       unset($_SESSION['ntg_draft']);
       // Vé miễn phí đã được xác nhận trong DB; gửi email sau khi commit.
       // Lỗi SMTP không được khiến người dùng đặt thêm vé ngoài ý muốn.
       if($total<=0){
           require_once __DIR__.'/../../app/core/TicketEmailService.php';
           veneDispatchPaidTicketEmail($orderId);
       }
       redirect(($total<=0?'ntg/ket-qua-thanh-toan.php':'ntg/thanh-toan-sepay.php').'?don='.$orderId);
    }catch(DomainException $ex){$error=$ex->getMessage();}
}
$ntgTitle='Xác nhận đặt vé';
require __DIR__.'/../../app/views/partials/ntg/header.php';
?>
<div class="ntg-subpage ntg-confirm-page">
<header class="ntg-page-title"><h1>Xác nhận đặt vé</h1><p>Kiểm tra thông tin trước khi tiếp tục thanh toán.</p></header>
<?php if($error):?><div class="ntg-alert" role="alert"><?=e($error)?></div><?php endif;?>
<div class="ntg-two-cols ntg-confirm-grid">
 <section class="ntg-panel ntg-confirm-person">
   <h2>THÔNG TIN NGƯỜI ĐẶT VÉ</h2>
   <div class="ntg-info-line"><span>Họ và tên</span><strong><?=e($person['TenNguoiThamGia'])?></strong></div>
   <div class="ntg-info-line"><span>Email</span><strong><?=e($person['Email'])?></strong></div>
   <div class="ntg-info-line"><span>Số điện thoại</span><strong><?=e($person['SoDienThoai']??'Chưa cập nhật')?></strong></div>
   <p class="ntg-confirm-note">Mỗi vé sẽ có mã QR riêng sau khi thanh toán thành công. Vé miễn phí được xác nhận ngay.</p>
 </section>
 <section class="ntg-panel ntg-confirm-order">
   <h2>THÔNG TIN ĐẶT VÉ</h2>
   <h3><?=e($event['TenSuKien'])?></h3>
   <div class="ntg-confirm-event-meta">
     <p><strong>Thời gian</strong><span><?=e(date('d/m/Y, H:i',strtotime($event['ThoiGianBatDau'])))?></span></p>
     <p><strong>Địa điểm</strong><span><?=e($event['DiaDiemToChuc']??'Đang cập nhật')?></span></p>
   </div>
   <?php foreach($selected as $line):?>
   <div class="ntg-info-line"><span><?=e($line['type']['TenLoaiVe'])?> × <?=$line['qty']?></span><strong><?=e(ntgMoney((float)$line['type']['GiaVe']*$line['qty']))?></strong></div>
   <?php endforeach;?>
   <div class="ntg-info-line ntg-total"><span>Tạm tính · <?=$qtyTotal?> vé</span><strong><?=e(ntgMoney($total))?></strong></div>
 </section>
</div>
<div class="ntg-confirm-actions">
  <a class="ntg-secondary-link" href="<?=e(url('ntg/chi-tiet-su-kien.php?id='.(int)$event['MaSuKien'].'&restore=1'))?>#ntg-ticket-form">← Quay lại chọn vé</a>
  <form method="post"><?=csrf_field()?><input type="hidden" name="action" value="place">
    <button class="ntg-primary-button" type="submit" <?=$error!==''?'disabled':''?>><?=$total>0?'Tiếp tục thanh toán':'Xác nhận vé miễn phí'?> →</button>
  </form>
</div>
</div>
<?php require __DIR__.'/../../app/views/partials/ntg/footer.php'; ?>
