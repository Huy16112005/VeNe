<?php
require_once __DIR__ . '/../../app/core/QtvTranBridge.php';
$admin = require_login(ROLE_ADMIN);
$svc = new AdminService(db(), (int)$admin['MaTaiKhoan']);
$s = $svc->statistics();
$maxType = max(1, ...array_map(fn($r) => (int)$r['SoLuong'], $s['byType'] ?: [['SoLuong' => 0]]));
$totalEvents = array_sum(array_map('intval', $s['byStatus']));
$checkinRate = $s['tickets'] > 0 ? round($s['checkedIn'] / $s['tickets'] * 100) : 0;
qtv_page_start('Thống kê', 'stats', ['assets/css/qtv/thong-ke.css']);
?>
<section class="panel page-heading"><div><h1>Thống kê hệ thống</h1><p>Số liệu tổng hợp về sự kiện, vé và đăng ký.</p></div></section>

<div class="summary-grid">
  <?php foreach ([0, 1, 2] as $st): ?>
  <div class="stat"><div class="stat-label"><?= e(AdminService::eventStatusLabel($st)) ?></div><div class="stat-value"><?= (int)($s['byStatus'][$st] ?? 0) ?></div><div class="stat-note">trên tổng <?= $totalEvents ?> sự kiện</div></div>
  <?php endforeach; ?>
  <div class="stat"><div class="stat-label">Tỷ lệ check-in</div><div class="stat-value"><?= $checkinRate ?>%</div><div class="stat-note"><?= (int)$s['checkedIn'] ?> / <?= (int)$s['tickets'] ?> vé đã phát hành</div></div>
</div>

<div class="two-col">
  <section class="panel">
    <h2 class="section-title">SỰ KIỆN THEO LOẠI</h2>
    <?php if (!$s['byType']): ?><div class="empty">Chưa có dữ liệu.</div><?php endif; ?>
    <?php foreach ($s['byType'] as $row): $n = (int)$row['SoLuong']; ?>
      <div class="hbar"><span class="hbar-label"><?= e($row['Ten']) ?></span><span class="hbar-track"><span class="hbar-fill" style="width:<?= round($n / $maxType * 100) ?>%"></span></span><b><?= $n ?></b></div>
    <?php endforeach; ?>
  </section>
  <section class="panel">
    <h2 class="section-title">TOP SỰ KIỆN NHIỀU ĐĂNG KÝ</h2>
    <?php if (!$s['topEvents']): ?><div class="empty">Chưa có dữ liệu.</div><?php else: ?>
    <div class="table-wrap"><table><thead><tr><th>Sự kiện</th><th>Đăng ký</th></tr></thead><tbody>
    <?php foreach ($s['topEvents'] as $ev): ?><tr><td><span class="event-name"><?= e($ev['TenSuKien']) ?></span></td><td><span class="badge purple"><?= (int)$ev['SoDangKy'] ?></span></td></tr><?php endforeach; ?>
    </tbody></table></div><?php endif; ?>
  </section>
</div>
<?php qtv_page_end(); ?>
