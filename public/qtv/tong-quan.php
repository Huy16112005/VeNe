<?php
declare(strict_types=1);
require_once __DIR__.'/../../app/core/AdminService.php';
$qtvAccount=qtv();$qtvTitle='Tổng quan';$qtvActive='overview';
$stats=qtvStats();
$recent=array_slice($stats['events'],0,8);
require __DIR__.'/../../app/views/partials/qtv/header.php';
?>
<header class="qtv-page-heading">
 <div><h1>Tổng quan</h1><p>Theo dõi hoạt động và mức độ tham gia của các sự kiện trên VéNè.</p></div>
 <a class="qtv-button" href="<?=e(url('qtv/thong-ke.php'))?>">Xem báo cáo →</a>
</header>
<section class="qtv-panel qtv-filter-intro">
  <h2>BỘ LỌC BÁO CÁO</h2>
  <p>Ban tổ chức · Ngày/tháng/năm · Loại sự kiện</p>
  <a href="<?=e(url('qtv/thong-ke.php'))?>">Mở bộ lọc thống kê</a>
</section>
<div class="qtv-kpi-grid">
  <section class="qtv-kpi"><span>TỔNG SỰ KIỆN</span><strong><?=number_format($stats['events_count'])?></strong><small>Đã tạo trên nền tảng</small></section>
  <section class="qtv-kpi"><span>BAN TỔ CHỨC</span><strong><?=number_format($stats['organizers'])?></strong><small>Tài khoản ban tổ chức</small></section>
  <section class="qtv-kpi"><span>LƯỢT ĐĂNG KÝ</span><strong><?=number_format($stats['registrations'])?></strong><small>Tổng số vé được đăng ký</small></section>
  <section class="qtv-kpi"><span>DOANH THU VÉ</span><strong><?=e(money($stats['revenue']))?></strong><small>Hóa đơn đã thanh toán</small></section>
</div>
<div class="qtv-two-column">
  <section class="qtv-panel"><h2>BIỂU ĐỒ THỐNG KÊ</h2>
    <?php
      $monthly=[];foreach($stats['events'] as $s){$k=substr((string)$s['ThoiGianBatDau'],0,7);$monthly[$k]=($monthly[$k]??0)+1;}
      ksort($monthly);$max=max(array_values($monthly)?:[1]);
    ?>
    <?php if(!$monthly):?><p class="qtv-empty">Chưa có dữ liệu sự kiện.</p>
    <?php else:?><div class="qtv-bars" aria-label="Số sự kiện theo tháng">
    <?php foreach($monthly as $month=>$count):?>
      <div class="qtv-bar-row"><span><?=e($month)?></span><div class="qtv-bar-track"><div style="width:<?=round($count/$max*100,1)?>%"></div></div><strong><?=$count?></strong></div>
    <?php endforeach;?></div><?php endif;?>
  </section>
  <section class="qtv-panel"><h2>QUẢN LÝ / THỐNG KÊ PHỤ</h2>
    <div class="qtv-info-line"><span>Người tham gia</span><strong><?=number_format($stats['users'])?></strong></div>
    <div class="qtv-info-line"><span>Vé đã check-in</span><strong><?=number_format($stats['checkins'])?></strong></div>
    <div class="qtv-info-line"><span>Sự kiện đã công khai</span><strong><?=count(array_filter($stats['events'],static fn($e)=>(int)$e['DaDang']===1))?></strong></div>
    <a class="qtv-button secondary" href="<?=e(url('qtv/quan-ly-tai-khoan.php'))?>">Quản lý tài khoản</a>
  </section>
</div>
<section class="qtv-panel"><h2>BẢNG SỐ LIỆU</h2>
<div class="qtv-table-wrap"><table class="qtv-table"><thead><tr><th>Sự kiện</th><th>Ban tổ chức</th><th>Thời gian</th><th>Đăng ký</th><th>Check-in</th><th>Trạng thái</th></tr></thead>
<tbody><?php foreach($recent as $ev):?><tr>
<td><?=e($ev['TenSuKien'])?></td><td><?=e($ev['TenBanToChuc'])?></td><td><?=e(date_vi($ev['ThoiGianBatDau']))?></td>
<td><?=(int)$ev['SoDangKy']?></td><td><?=(int)$ev['DaCheckin']?></td>
<td><span class="qtv-status <?= $ev['DaDang']?'published':'draft' ?>"><?=$ev['DaDang']?'Đã công khai':'Chưa công khai'?></span></td>
</tr><?php endforeach;?>
<?php if(!$recent):?><tr><td colspan="6" class="qtv-empty">Chưa có sự kiện.</td></tr><?php endif;?></tbody></table></div>
</section>
<?php require __DIR__.'/../../app/views/partials/qtv/footer.php'; ?>
