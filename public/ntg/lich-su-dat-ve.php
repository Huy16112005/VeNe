<?php
declare(strict_types=1);
require_once __DIR__.'/../../app/core/ParticipantService.php';
$person=ntgLoginRequired();
require_once __DIR__.'/../../app/core/ReservationService.php';

$participantId=(int)$person['MaNguoiThamGia'];
reservationExpireBatch(3,null,$participantId);

$statuses=[
    ''=>'Tất cả trạng thái',
    'paid'=>'Đã thanh toán',
    'pending'=>'Chờ thanh toán',
    'expired'=>'Hết hạn – chờ đối soát',
    'canceled'=>'Đã hủy',
];
$keyword=is_string($_GET['q']??null)?trim($_GET['q']):'';
$status=is_string($_GET['status']??null)?$_GET['status']:'';
if (!array_key_exists($status,$statuses)) $status='';
$page=filter_var($_GET['page']??1,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]])?:1;
$pageSize=10;
$now=time();
$cutoff=date('Y-m-d H:i:s',$now-VENE_RESERVATION_SECONDS);

$from=" FROM hoadon h JOIN dangky d ON d.MaHoaDon=h.MaHoaDon
 JOIN sukien s ON s.MaSuKien=d.MaSuKien
 WHERE d.MaNguoiThamGia=?";
$params=[$participantId];

if ($keyword!=='') {
    // Treat LIKE metacharacters literally; search event names and complete or numeric order codes.
    $from.=" AND (s.TenSuKien LIKE ? ESCAPE '!'";
    $params[]='%'.strtr($keyword,['!'=>'!!','%'=>'!%','_'=>'!_']).'%';
    if (preg_match('/^(?:VENE-)?([0-9]+)$/iD',$keyword,$matches)) {
        $orderId=filter_var(ltrim($matches[1],'0'),FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
        if ($orderId!==false) {
            $from.=" OR h.MaHoaDon=?";
            $params[]=$orderId;
        }
    }
    $from.=")";
}

// Use the same deadline and clock as the row's displayed payment status.
switch ($status) {
    case 'paid': $from.=" AND h.TrangThaiThanhToan='DA_THANH_TOAN'"; break;
    case 'canceled': $from.=" AND h.TrangThaiThanhToan='DA_HUY'"; break;
    case 'pending':
        $from.=" AND h.TrangThaiThanhToan='CHO_THANH_TOAN' AND h.NgayLap>?";
        $params[]=$cutoff;
        break;
    case 'expired':
        $from.=" AND h.TrangThaiThanhToan='CHO_THANH_TOAN' AND h.NgayLap<=?";
        $params[]=$cutoff;
        break;
}

$stmt=db()->prepare("SELECT COUNT(DISTINCT h.MaHoaDon)".$from);
$stmt->execute($params);
$total=(int)$stmt->fetchColumn();
$totalPages=max(1,(int)ceil($total/$pageSize));
$page=min($page,$totalPages);
$offset=($page-1)*$pageSize;

$sql="SELECT h.MaHoaDon,h.TongTien,h.TrangThaiThanhToan,h.NgayLap,
  MIN(s.TenSuKien) AS TenSuKien,MIN(s.MaSuKien) AS MaSuKien,MIN(s.ThoiGianBatDau) AS ThoiGianBatDau,
  COUNT(*) AS SoVe".$from."
 GROUP BY h.MaHoaDon,h.TongTien,h.TrangThaiThanhToan,h.NgayLap
 ORDER BY h.NgayLap DESC,h.MaHoaDon DESC LIMIT ".$pageSize." OFFSET ".$offset;
$stmt=db()->prepare($sql);
$stmt->execute($params);
$orders=$stmt->fetchAll();

$historyUrl=url('ntg/lich-su-dat-ve.php');
$filters=[];
if ($keyword!=='') $filters['q']=$keyword;
if ($status!=='') $filters['status']=$status;
$pageUrl=static function (int $number) use ($historyUrl,$filters): string {
    $query=$filters;
    if ($number>1) $query['page']=$number;
    return $historyUrl.($query?'?'.http_build_query($query):'');
};
$pageNumbers=array_values(array_unique(array_filter(
    [1,$page-2,$page-1,$page,$page+1,$page+2,$totalPages],
    static fn(int $number): bool=>$number>=1&&$number<=$totalPages
)));
sort($pageNumbers);

$ntgTitle='Lịch sử đặt vé';
$ntgActive='lich-su-dat-ve';
require __DIR__.'/../../app/views/partials/ntg/header.php';
?>
<div class="ntg-subpage ntg-order-history">
<header class="ntg-page-title"><h1>Lịch sử đặt vé</h1></header>
<section class="ntg-panel">
<h2>DANH SÁCH ĐƠN HÀNG</h2>

<form class="ntg-history-filters" method="get" action="<?=e($historyUrl)?>">
  <label class="ntg-history-field ntg-history-search">
    <span class="sr-only">Tìm kiếm đơn hàng</span>
    <span class="ntg-history-search-icon" aria-hidden="true"></span>
    <input type="search" name="q" value="<?=e($keyword)?>" placeholder="Tìm mã đơn hàng hoặc tên sự kiện" autocomplete="off">
  </label>
  <label class="ntg-history-field ntg-history-select">
    <span class="sr-only">Trạng thái thanh toán</span>
    <select name="status">
    <?php foreach ($statuses as $value=>$label): ?>
      <option value="<?=e($value)?>"<?=$status===$value?' selected':''?>><?=e($label)?></option>
    <?php endforeach; ?>
    </select>
  </label>
  <div class="ntg-history-actions">
    <button type="submit" class="ntg-primary-button">Lọc</button>
    <a class="ntg-history-reset" href="<?=e($historyUrl)?>">Làm mới</a>
  </div>
</form>

<?php if(!$orders):?>
  <?php if ($filters): ?>
    <div class="ntg-empty ntg-history-empty"><h3>Không tìm thấy đơn hàng phù hợp</h3><p>Thử thay đổi từ khóa hoặc trạng thái.</p><a class="ntg-primary-button" href="<?=e($historyUrl)?>">Xem tất cả đơn hàng</a></div>
  <?php else: ?>
    <div class="ntg-empty"><h3>Bạn chưa đặt vé nào</h3><a class="ntg-primary-button" href="<?=e(url('ntg/kham-pha-su-kien.php'))?>">Khám phá sự kiện</a></div>
  <?php endif; ?>
<?php else:?>
 <div class="ntg-table-wrap"><table class="ntg-orders-table">
  <thead><tr><th>Đơn hàng</th><th>Sự kiện</th><th>Ngày đặt</th><th>Số vé</th><th>Tổng tiền</th><th>Trạng thái</th><th><span class="sr-only">Thao tác</span></th></tr></thead>
  <tbody>
  <?php foreach($orders as $o):$id=(int)$o['MaHoaDon'];$paid=$o['TrangThaiThanhToan']==='DA_THANH_TOAN';$canceled=$o['TrangThaiThanhToan']==='DA_HUY';$expired=!$paid&&!$canceled&&reservationExpired((string)$o['NgayLap'],$now);?>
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
 <div class="ntg-history-footer">
   <p>Hiển thị <?=$offset+1?>–<?=min($offset+count($orders),$total)?> / <?=$total?> đơn hàng</p>
   <?php if ($totalPages>1): ?>
   <nav class="ntg-history-pagination" aria-label="Phân trang lịch sử đặt vé">
     <?php if ($page>1): ?>
       <a href="<?=e($pageUrl($page-1))?>" aria-label="Trang trước">‹</a>
     <?php else: ?><span class="is-disabled" aria-disabled="true">‹</span><?php endif; ?>
     <?php $previous=0; foreach ($pageNumbers as $number): ?>
       <?php if ($previous&&$number>$previous+1): ?><span class="ntg-history-gap">…</span><?php endif; ?>
       <?php if ($number===$page): ?><span class="is-current" aria-current="page"><?=$number?></span>
       <?php else: ?><a href="<?=e($pageUrl($number))?>" aria-label="Trang <?=$number?>"><?=$number?></a><?php endif; ?>
     <?php $previous=$number; endforeach; ?>
     <?php if ($page<$totalPages): ?>
       <a href="<?=e($pageUrl($page+1))?>" aria-label="Trang sau">›</a>
     <?php else: ?><span class="is-disabled" aria-disabled="true">›</span><?php endif; ?>
   </nav>
   <?php endif; ?>
 </div>
<?php endif;?>
</section></div>
<?php require __DIR__.'/../../app/views/partials/ntg/footer.php'; ?>
