<?php
require_once __DIR__ . '/../../app/core/QtvTranBridge.php';
$admin = require_login(ROLE_ADMIN);
$svc = new AdminService(db(), (int)$admin['MaTaiKhoan']);
$o = $svc->overview();
$roleBadge = [ROLE_ADMIN => 'purple', ROLE_ORGANIZER => 'warning', ROLE_ATTENDEE => 'success'];
qtv_page_start('Tổng quan', 'overview', ['assets/css/qtv/tong-quan.css']);
?>
<section class="panel page-heading"><div><h1>Xin chào, <?= e($admin['TenHienThi']) ?> 👋</h1><p>Tổng quan hoạt động của hệ thống VéNè.</p></div></section>

<div class="summary-grid qtv-overview-summary">
  <div class="stat"><div class="stat-label">Tổng tài khoản</div><div class="stat-value"><?= number_format($o['accounts'], 0, ',', '.') ?></div><div class="stat-note"><?= $o['attendees'] ?> người tham gia · <?= $o['organizers'] ?> ban tổ chức · <?= $o['admins'] ?> quản trị viên</div></div>
  <div class="stat"><div class="stat-label">Sự kiện</div><div class="stat-value"><?= number_format($o['events'], 0, ',', '.') ?></div><div class="stat-note"><?= $o['published'] ?> sự kiện đã công khai</div></div>
</div>

<section class="panel qtv-overview-latest">
    <h2 class="section-title">TÀI KHOẢN MỚI NHẤT</h2>
    <?php if (!$o['latest']): ?><div class="empty">Chưa có tài khoản nào.</div><?php else: ?>
    <div class="table-wrap"><table><thead><tr><th>Tài khoản</th><th>Họ tên</th><th>Vai trò</th></tr></thead><tbody>
    <?php foreach ($o['latest'] as $acc): ?>
      <tr><td><span class="event-name"><?= e($acc['TenDangNhap']) ?></span></td><td><?= e($acc['HoTen'] ?: '—') ?></td><td><span class="badge <?= $roleBadge[$acc['VaiTro']] ?? 'neutral' ?>"><?= e(role_label($acc['VaiTro'])) ?></span></td></tr>
    <?php endforeach; ?></tbody></table></div><?php endif; ?>
</section>
<?php qtv_page_end(); ?>
