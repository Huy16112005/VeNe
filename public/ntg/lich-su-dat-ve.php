<?php
declare(strict_types=1);
require_once __DIR__.'/../../app/core/ParticipantService.php';
$person=ntgLoginRequired();
require_once __DIR__.'/../../app/core/ReservationService.php';
reservationExpireBatch(3,null,(int)$person['MaNguoiThamGia']);
$sql="SELECT h.MaHoaDon,h.TongTien,h.TrangThaiThanhToan,h.NgayLap,
  MIN(s.TenSuKien) AS TenSuKien,MIN(s.MaSuKien) AS MaSuKien,MIN(s.ThoiGianBatDau) AS ThoiGianBatDau,
  COUNT(*) AS SoVe
 FROM hoadon h JOIN dangky d ON d.MaHoaDon=h.MaHoaDon
 JOIN sukien s ON s.MaSuKien=d.MaSuKien
 WHERE d.MaNguoiThamGia=?
 GROUP BY h.MaHoaDon ORDER BY h.NgayLap DESC,h.MaHoaDon DESC LIMIT 100";
$stmt=db()->prepare($sql);$stmt->execute([(int)$person['MaNguoiThamGia']]);$orders=$stmt->fetchAll();
$ntgTitle='Lịch sử đặt vé';
require __DIR__.'/../../app/views/partials/ntg/header.php';
?>
<div class="ntg-subpage">
<header class="ntg-page-title"><h1>Lịch sử đặt vé</h1><p>Theo dõi các đơn đặt vé và trạng thái thanh toán của bạn.</p></header>
<section class="ntg-panel">
<h2>DANH SÁCH ĐƠN HÀNG</h2>
<?php if(!$orders):?>
  <div class="ntg-empty"><h3>Bạn chưa đặt vé nào</h3><a class="ntg-primary-button" href="<?=e(url('ntg/kham-pha-su-kien.php'))?>">Khám phá sự kiện</a></div>
<?php else:?>
 <div class="ntg-table-wrap"><table class="ntg-orders-table">
  <thead><tr><th>Đơn hàng</th><th>Sự kiện</th><th>Ngày đặt</th><th>Số vé</th><th>Tổng tiền</th><th>Trạng thái</th><th></th></tr></thead>
  <tbody>
  <?php foreach($orders as $o):$id=(int)$o['MaHoaDon'];$paid=$o['TrangThaiThanhToan']==='DA_THANH_TOAN';$canceled=$o['TrangThaiThanhToan']==='DA_HUY';$expired=!$paid&&!$canceled&&reservationExpired((string)$o['NgayLap']);?>
  <tr><td><strong>VENE-<?=str_pad((string)$id,6,'0',STR_PAD_LEFT)?></strong></td>
   <td><?=e($o['TenSuKien'])?></td>
   <td><?=e(date('d/m/Y H:i',strtotime($o['NgayLap'])))?></td>
   <td><?=(int)$o['SoVe']?></td>
   <td><?=e(ntgMoney((float)$o['TongTien']))?></td>
   <td><span class="ntg-status <?=$paid?'paid':'pending'?>"><?=$paid?'Đã thanh toán':($canceled?'Đã hủy':($expired?'Hết hạn – chờ đối soát':'Chờ thanh toán'))?></span></td>
   <td><?php if($canceled):?><a class="ntg-purple" href="<?=e(url('ntg/chi-tiet-su-kien.php?id='.(int)$o['MaSuKien'].'&dat_lai='.$id))?>#ntg-ticket-form">Đặt vé lại</a><?php else:?><a class="ntg-purple" href="<?=e(url(($paid?'ntg/ve-cua-toi.php':'ntg/thanh-toan-sepay.php').'?don='.$id))?>"><?=$paid?'Xem vé':($expired?'Kiểm tra đơn':'Thanh toán')?></a><?php endif;?></td>
  </tr>
  <?php endforeach;?>
  </tbody>
 </table></div>
<?php endif;?>
</section></div>
<?php require __DIR__.'/../../app/views/partials/ntg/footer.php'; ?>
