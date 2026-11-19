<?php
declare(strict_types=1);
require_once __DIR__.'/../../app/core/ParticipantService.php';
require_once __DIR__.'/../../app/core/NotificationService.php';

$person = ntgLoginRequired();
$participantId = (int)$person['MaNguoiThamGia'];
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    verify_csrf();
    try {
        $action = (string)($_POST['action'] ?? '');
        if ($action === 'open') {
            $destination = veneNotificationOpen($participantId, (int)($_POST['id'] ?? 0));
            redirect($destination ?? 'ntg/thong-bao.php');
        } elseif ($action === 'read_all') {
            veneNotificationReadAll($participantId);
            redirect('ntg/thong-bao.php');
        }
    } catch (PDOException $e) {
        error_log('VéNè notification action: ' . $e->getMessage());
    }
    redirect('ntg/thong-bao.php');
}
$notifications = veneNotificationList($participantId, 60);
$unreadCount = veneNotificationUnreadCount($participantId);
$ntgActive = 'thong-bao';
$ntgTitle = 'Thông báo';
require __DIR__.'/../../app/views/partials/ntg/header.php';
?>
<div class="ntg-subpage ntg-notifications-page">
  <header class="ntg-page-title ntg-notifications-heading">
    <h1>Thông báo</h1>
    <?php if ($unreadCount): ?>
      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="read_all">
        <button type="submit" class="ntg-notifications-read-all">Đánh dấu tất cả đã đọc</button>
      </form>
    <?php endif; ?>
  </header>
  <section class="ntg-panel ntg-notifications-panel">
    <?php if (!$notifications): ?>
      <div class="ntg-notifications-empty">
        <p>Bạn chưa có thông báo nào.</p>
      </div>
    <?php else: ?>
      <div class="ntg-notification-items">
        <?php foreach ($notifications as $notification): ?>
          <form method="post" class="ntg-notification-item<?= $notification['DaDoc'] ? '' : ' is-unread' ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="open">
            <input type="hidden" name="id" value="<?= (int)$notification['MaThongBao'] ?>">
            <button type="submit" class="ntg-notification-item-button">
              <span class="ntg-notification-type-icon" aria-hidden="true"><?= $notification['Loai'] === 'VE_EMAIL' ? '✉' : '◷' ?></span>
              <span class="ntg-notification-item-content">
                <span class="ntg-notification-item-heading">
                  <strong><?= e(veneNotificationDisplayTitle($notification)) ?></strong>
                  <?php if (!$notification['DaDoc']): ?><span class="ntg-unread-dot" aria-label="Chưa đọc"></span><?php endif; ?>
                </span>
                <span class="ntg-notification-item-description"><?= e(veneNotificationDisplayText($notification)) ?></span>
                <span class="ntg-notification-item-date"><?= e(date('d/m/Y H:i', strtotime($notification['TaoLuc']))) ?></span>
              </span>
              <span class="ntg-notification-item-arrow" aria-hidden="true">›</span>
            </button>
          </form>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>
</div>
<?php require __DIR__.'/../../app/views/partials/ntg/footer.php'; ?>
