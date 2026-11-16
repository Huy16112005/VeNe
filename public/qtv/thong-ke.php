<?php
declare(strict_types=1);
require_once __DIR__.'/../../app/core/AdminService.php';
$qtvAccount=qtv();$qtvTitle='Thống kê';$qtvActive='stats';
$from=(string)($_GET['from']??'');$to=(string)($_GET['to']??'');
if($from!=='' && (!DateTimeImmutable::createFromFormat('!Y-m-d',$from)||DateTimeImmutable::createFromFormat('!Y-m-d',$from)->format('Y-m-d')!==$from))$from='';
if($to!=='' && (!DateTimeImmutable::createFromFormat('!Y-m-d',$to)||DateTimeImmutable::createFromFormat('!Y-m-d',$to)->format('Y-m-d')!==$to))$to='';
if($from!==''&&$to!==''&&$from>$to){$from='';$to='';}
$stats=qtvStats($from?:null,$to?:null);
$organizer=(int)($_GET['btc']??0);$category=(int)($_GET['loai']??0);
$organizers=qtvQuery('SELECT MaBanToChuc,TenBanToChuc FROM bantochuc ORDER BY TenBanToChuc')->fetchAll();
$categories=qtvCategories();
$filtered=$stats['events'];
if($organizer || $category){
    $ids=qtvQuery('SELECT s.MaSuKien FROM sukien s WHERE (?=0 OR s.MaBanToChuc=?) AND (?=0 OR s.MaLoaiSuKien=?)',[$organizer,$organizer,$category,$category])->fetchAll(PDO::FETCH_COLUMN);
    $set=array_fill_keys(array_map('intval',$ids),true);
    $filtered=array_values(array_filter($filtered,static fn($ev)=>isset($set[(int)$ev['MaSuKien']])));
}
$monthly=[];foreach($filtered as $ev){$key=substr((string)$ev['ThoiGianBatDau'],0,7);$monthly[$key]=($monthly[$key]??0)+(int)$ev['SoDangKy'];}ksort($monthly);$max=max(array_values($monthly)?:[1]);
require __DIR__.'/../../app/views/partials/qtv/header.php';
?>
<header class="qtv-page-heading"><div><h1>Thống kê & Báo cáo</h1><p>Theo dõi các sự kiện, lượt đăng ký và doanh thu thanh toán trên nền tảng.</p></div></header>
<section class="qtv-panel"><h2>BỘ LỌC BÁO CÁO</h2>
<form class="qtv-filters" method="get">
<label>Từ ngày<input type="date" name="from" value="<?=e($from)?>"></label>
<label>Đến ngày<input type="date" name="to" value="<?=e($to)?>"></label>
<label>Ban tổ chức<select name="btc"><option value="0">Tất cả BTC</option>
<?php foreach($organizers as $org):?><option value="<?=(int)$org['MaBanToChuc']?>" <?=$organizer===(int)$org['MaBanToChuc']?'selected':''?>><?=e($org['TenBanToChuc'])?></option><?php endforeach;?>
</select></label>
<label>Loại sự kiện<select name="loai"><option value="0">Tất cả loại</option>
<?php foreach($categories as $c):?><option value="<?=(int)$c['MaLoaiSuKien']?>" <?=$category===(int)$c['MaLoaiSuKien']?'selected':''?>><?=e($c['TenLoaiSuKien'])?></option><?php endforeach;?>
</select></label>
<button type="submit" class="qtv-button">Áp dụng</button>
<a class="qtv-button secondary" href="<?=e(url('qtv/thong-ke.php'))?>">Xóa lọc</a>
</form>
<p class="qtv-muted">Số liệu tổng hợp bên dưới có lọc theo sự kiện. Doanh thu tổng thể chỉ áp dụng bộ lọc ngày (tránh cộng trùng đơn hàng).</p>
</section>
<div class="qtv-kpi-grid">
<div class="qtv-kpi"><span>TỔNG SỰ KIỆN</span><strong><?=count($filtered)?></strong></div>
<div class="qtv-kpi"><span>BAN TỔ CHỨC</span><strong><?=$stats['organizers']?></strong></div>
<div class="qtv-kpi"><span>LƯỢT ĐĂNG KÝ</span><strong><?=array_sum(array_column($filtered,'SoDangKy'))?></strong></div>
<div class="qtv-kpi"><span>DOANH THU ĐÃ THANH TOÁN (BỘ LỌC NGÀY)</span><strong><?=e(money($stats['revenue']))?></strong></div>
</div>
<section class="qtv-panel"><h2>BIỂU ĐỒ LƯỢT ĐĂNG KÝ THEO THÁNG</h2>
<?php if(!$monthly):?><p class="qtv-empty">Chưa có dữ liệu trong khoảng thời gian đã chọn.</p><?php else:?>
<div class="qtv-bars"><?php foreach($monthly as $month=>$count):?>
 <div class="qtv-bar-row"><span><?=e($month)?></span><div class="qtv-bar-track"><div style="width:<?=round($count/max(1,$max)*100,1)?>%"></div></div><strong><?=$count?></strong></div>
<?php endforeach;?></div><?php endif;?>
</section>
<section class="qtv-panel"><h2>BẢNG SỐ LIỆU THEO BỘ LỌC</h2>
<div class="qtv-table-wrap"><table class="qtv-table"><thead><tr><th>Sự kiện</th><th>Ban tổ chức</th><th>Loại</th><th>Thời gian</th><th>Lượt đăng ký</th><th>Check-in</th></tr></thead>
<tbody><?php foreach($filtered as $ev):?><tr>
<td><?=e($ev['TenSuKien'])?></td><td><?=e($ev['TenBanToChuc'])?></td><td><?=e($ev['TenLoaiSuKien'])?></td><td><?=e(date_vi($ev['ThoiGianBatDau']))?></td><td><?=(int)$ev['SoDangKy']?></td><td><?=(int)$ev['DaCheckin']?></td>
</tr><?php endforeach;?><?php if(!$filtered):?><tr><td colspan="6" class="qtv-empty">Không có dữ liệu phù hợp.</td></tr><?php endif;?></tbody></table></div></section>
<?php require __DIR__.'/../../app/views/partials/qtv/footer.php'; ?>
