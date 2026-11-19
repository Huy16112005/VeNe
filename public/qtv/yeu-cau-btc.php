<?php
declare(strict_types=1);
require_once __DIR__ . '/../../app/core/QtvTranBridge.php';
require_once __DIR__ . '/../../app/core/OrganizerRequestService.php';

$admin = require_login(ROLE_ADMIN);
$requestsService = new OrganizerRequestService(db());
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    try {
        verify_csrf();
        $id = (int)($_POST['id'] ?? 0);
        $action = (string)($_POST['action'] ?? '');
        if ($action === 'approve') {
            if (($_POST['verified'] ?? '') !== '1') {
                throw new DomainException('Bạn phải xác nhận đã liên hệ và xác minh đơn vị trước khi cấp tài khoản.');
            }
            $created = $requestsService->approve($id, new AdminService(db(), (int)$admin['MaTaiKhoan']));
            flash('Đã cấp tài khoản ' . $created['username'] . '. Thông tin đăng nhập đã được máy chủ email tiếp nhận gửi đến ' . $created['email'] . '.');
        } elseif ($action === 'reject') {
            $requestsService->reject($id);
            flash('Đã từ chối yêu cầu. Nếu cần, hãy liên hệ người đăng ký để giải thích.');
        } else {
            throw new DomainException('Thao tác không hợp lệ.');
        }
    } catch (DomainException $ex) {
        flash($ex->getMessage(), 'error');
    } catch (Throwable $ex) {
        error_log('VéNè organizer request admin: ' . $ex->getMessage());
        flash('Chưa xử lý được yêu cầu. Vui lòng kiểm tra cấu hình SMTP và cơ sở dữ liệu.', 'error');
    }
    redirect('qtv/yeu-cau-btc.php');
}

$unavailable = false;
try {
    $requests = $requestsService->requests();
} catch (PDOException $ex) {
    error_log('VéNè organizer request list: ' . $ex->getMessage());
    $requests = [];
    $unavailable = true;
}
$pending = count(array_filter($requests, static fn($r) => $r['TrangThai'] === 'CHO_DUYET'));
$statusLabels = [
    'CHO_DUYET' => ['Chờ xác minh','warning'],
    'DANG_XU_LY' => ['Đang xử lý','purple'],
    'DA_CAP' => ['Đã cấp tài khoản','success'],
    'TU_CHOI' => ['Đã từ chối','neutral'],
];
qtv_page_start('Yêu cầu Ban tổ chức', 'organizer-requests', ['assets/css/qtv/yeu-cau-btc.css']);
?>
<section class="panel">
  <h1 class="qtv-organizer-request-title">Yêu cầu Ban tổ chức</h1>
  <p class="qtv-organizer-request-intro">Những đơn vị muốn đăng sự kiện sẽ gửi thông tin từ footer VéNè. Bạn cần liên hệ qua email hoặc số điện thoại, xác minh đơn vị trước khi cấp tài khoản Ban tổ chức.</p>
</section>

<section class="panel">
  <div class="qtv-organizer-request-heading">
    <h2 class="section-title">DANH SÁCH YÊU CẦU</h2>
    <span class="badge <?= $pending ? 'warning' : 'neutral' ?>"><?= $pending ?> chờ xác minh</span>
  </div>
  <?php if ($unavailable): ?>
    <div class="notice error">Chưa có bảng yêu cầu BTC. Vào phpMyAdmin, import <code>database/migrations/007-organizer-requests.sql</code> vào CSDL VéNè.</div>
  <?php elseif (!$requests): ?>
    <div class="empty"><strong>Chưa có yêu cầu nào</strong>Các đề nghị mới sẽ xuất hiện tại đây khi có người gửi biểu mẫu.</div>
  <?php else: ?>
    <div class="qtv-organizer-requests-list">
      <?php foreach ($requests as $r): $status = $statusLabels[$r['TrangThai']] ?? ['Không rõ','neutral']; ?>
        <article class="qtv-organizer-request-entry">
          <div class="qtv-organizer-request-entry-head">
            <div>
              <h3><?= e($r['TenBanToChuc']) ?></h3>
              <p>Người liên hệ: <strong><?= e($r['NguoiLienHe']) ?></strong></p>
            </div>
            <span class="badge <?= e($status[1]) ?>"><?= e($status[0]) ?></span>
          </div>
          <div class="qtv-organizer-request-contact">
            <span><strong>Email:</strong> <a href="mailto:<?= e($r['Email']) ?>"><?= e($r['Email']) ?></a></span>
            <span><strong>Điện thoại:</strong> <a href="tel:<?= e($r['SoDienThoai']) ?>"><?= e($r['SoDienThoai']) ?></a></span>
            <?php if ($r['KenhXacMinh']): ?>
              <span class="qtv-organizer-request-proof"><strong>Website/Fanpage:</strong> <?= e($r['KenhXacMinh']) ?></span>
            <?php endif; ?>
          </div>
          <div class="qtv-organizer-request-description">
            <strong>Thông tin xác minh và sự kiện dự kiến</strong>
            <p><?= nl2br(e($r['GioiThieu'])) ?></p>
          </div>
          <div class="qtv-organizer-request-entry-footer">
            <span class="qtv-organizer-request-date">Gửi lúc: <?= e(date_vi($r['TaoLuc'])) ?></span>
            <?php if ($r['TrangThai'] === 'CHO_DUYET'): ?>
              <div class="qtv-organizer-request-actions">
                <form method="post" class="qtv-organizer-request-approve" data-confirm="Bạn đã liên hệ và xác minh đây là Ban tổ chức thực sự? Hệ thống sẽ tạo tài khoản và gửi mật khẩu tạm thời về email đăng ký.">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="approve">
                  <input type="hidden" name="id" value="<?= (int)$r['MaYeuCau'] ?>">
                  <label><input type="checkbox" name="verified" value="1" required> Đã liên hệ và xác minh đơn vị</label>
                  <button type="submit">Cấp tài khoản BTC</button>
                </form>
                <form method="post" data-confirm="Từ chối yêu cầu này?">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="reject">
                  <input type="hidden" name="id" value="<?= (int)$r['MaYeuCau'] ?>">
                  <button type="submit" class="secondary">Từ chối</button>
                </form>
              </div>
            <?php elseif ($r['TrangThai'] === 'DA_CAP'): ?>
              <span class="qtv-organizer-request-date">Tài khoản #<?= (int)$r['MaTaiKhoanDuocCap'] ?></span>
            <?php endif; ?>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>
<?php qtv_page_end(); ?>
