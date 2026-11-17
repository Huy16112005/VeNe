<?php
require_once __DIR__ . '/../../app/core/QtvTranBridge.php';
$admin = require_login(ROLE_ADMIN);
$svc = new AdminService(db(), (int)$admin['MaTaiKhoan']);
$o = $svc->overview();
$roleBadge = [ROLE_ADMIN => 'purple', ROLE_ORGANIZER => 'warning', ROLE_ATTENDEE => 'success'];
qtv_page_start('Tổng quan', 'overview', ['assets/css/qtv/tong-quan.css']);
?>
<section class="panel page-heading"><div><h1>Xin chào, <?= e($admin['TenHienThi']) ?> 👋</h1><p>Tổng quan hoạt động của hệ thống VéNè.</p></div></section>

<div class="summary-grid">
  <div class="stat"><div class="stat-label">Tổng tài khoản</div><div class="stat-value"><?= number_format($o['accounts'], 0, ',', '.') ?></div><div class="stat-note"><?= $o['attendees'] ?> người tham gia · <?= $o['organizers'] ?> ban tổ chức · <?= $o['admins'] ?> quản trị viên</div></div>
  <div class="stat"><div class="stat-label">Sự kiện</div><div class="stat-value"><?= number_format($o['events'], 0, ',', '.') ?></div><div class="stat-note"><?= $o['published'] ?> sự kiện đã công khai</div></div>
  <div class="stat"><div class="stat-label">Lượt đăng ký vé</div><div class="stat-value"><?= number_format($o['registrations'], 0, ',', '.') ?></div><div class="stat-note"><?= $o['eventTypes'] ?> loại sự kiện</div></div>
  <div class="stat"><div class="stat-label">Doanh thu đã thanh toán</div><div class="stat-value"><?= e(money($o['revenue'])) ?></div><div class="stat-note">Tính trên hóa đơn đã thanh toán</div></div>
</div>

<div class="two-col">
  <section class="panel">
    <h2 class="section-title">TÀI KHOẢN MỚI NHẤT</h2>
    <?php if (!$o['latest']): ?><div class="empty">Chưa có tài khoản nào.</div><?php else: ?>
    <div class="table-wrap"><table><thead><tr><th>Tài khoản</th><th>Họ tên</th><th>Vai trò</th></tr></thead><tbody>
    <?php foreach ($o['latest'] as $acc): ?>
      <tr><td><span class="event-name"><?= e($acc['TenDangNhap']) ?></span></td><td><?= e($acc['HoTen'] ?: '—') ?></td><td><span class="badge <?= $roleBadge[$acc['VaiTro']] ?? 'neutral' ?>"><?= e(role_label($acc['VaiTro'])) ?></span></td></tr>
    <?php endforeach; ?></tbody></table></div><?php endif; ?>
  </section>
  <section class="panel">
    <h2 class="section-title">LỐI TẮT</h2>
    <div class="shortcuts">
      <a class="button secondary" href="<?= e(url('qtv/quan-ly-tai-khoan.php')) ?>">Quản lý tài khoản</a>
      <a class="button secondary" href="<?= e(url('qtv/quan-ly-loai-su-kien.php')) ?>">Quản lý loại sự kiện</a>
      <a class="button secondary" href="<?= e(url('qtv/thong-ke.php')) ?>">Xem thống kê</a>
    </div>
  </section>
</div>
<?php qtv_page_end(); ?>
