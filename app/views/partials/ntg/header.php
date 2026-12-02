<?php
/** Header dùng chung NTG; trang gọi cần require bootstrap.php trước. */
$ntgTitle = $ntgTitle ?? 'Khám phá sự kiện';
$ntgActive = $ntgActive ?? 'kham-pha';
$ntgViewer = function_exists('ntgPerson') ? ntgPerson() : null;
$ntgUnread = 0;
$ntgRecentNotifications = [];
if ($ntgViewer) {
    require_once __DIR__ . '/../../../core/NotificationService.php';
    $ntgUnread = veneNotificationUnreadCount((int)$ntgViewer['MaNguoiThamGia']);
    $ntgRecentNotifications = veneNotificationList((int)$ntgViewer['MaNguoiThamGia'], 5);
}
?>
<!doctype html>
<html lang="vi">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#7655e8">
  <meta name="description" content="VéNè – khám phá các sự kiện âm nhạc, nghệ thuật, thể thao và giải trí.">
  <title><?= e($ntgTitle) ?> · VéNè</title>
<link rel="icon" type="image/png" href="<?= e(url('assets/images/logo-vene.png')) ?>">

  <?php foreach (['trang-chu.css', 'dat-ve.css'] as $cssFile):
    $cssPath = dirname(__DIR__, 4) . '/public/assets/css/ntg/' . $cssFile;
    $cssVersion = is_file($cssPath) ? (string)filemtime($cssPath) : '1';
  ?>
  <link rel="stylesheet" href="<?= e(url('assets/css/ntg/' . $cssFile)) ?>?v=<?= e($cssVersion) ?>">
  <?php endforeach; ?>
</head>
<body class="ntg-body">
<a class="ntg-skip" href="#noi-dung">Đến nội dung chính</a>
<header class="ntg-header">
  <div class="ntg-header-inner">
    <a class="ntg-brand" href="<?= e(url('ntg/kham-pha-su-kien.php')) ?>" aria-label="VéNè – Trang chủ">
      <span class="ntg-brand-mark" style="background:transparent;position:relative;flex-shrink:0;overflow:hidden" aria-hidden="true"><img src="<?= e(url('assets/images/logo-vene.png')) ?>" alt="" style="position:absolute;top:50%;left:50%;width:160%;height:160%;max-width:none;object-fit:contain;transform:translate(-50%,-50%)"></span><span>VéNè</span>
    </a>
    <nav class="ntg-nav" aria-label="Điều hướng chính">
      <a class="<?= $ntgActive === 'kham-pha' ? 'is-active' : '' ?>" href="<?= e(url('ntg/kham-pha-su-kien.php')) ?>">Khám phá</a>
      <a class="<?= $ntgActive === 'su-kien' ? 'is-active' : '' ?>" href="<?= e(url('ntg/su-kien.php')) ?>"<?= $ntgActive === 'su-kien' ? ' aria-current="page"' : '' ?>>Sự kiện</a>
      <a class="<?= $ntgActive === 'lich-su-dat-ve' ? 'is-active' : '' ?>" href="<?= e(url('ntg/lich-su-dat-ve.php')) ?>"<?= $ntgActive === 'lich-su-dat-ve' ? ' aria-current="page"' : '' ?>>Lịch sử đặt vé</a>
    </nav>
    <?php if ($ntgViewer): ?>
      <div class="ntg-header-actions">
        <details class="ntg-notification-menu">
          <summary class="ntg-notification-bell<?= $ntgActive === 'thong-bao' ? ' is-active' : '' ?>"
                   aria-label="<?= e('Thông báo' . ($ntgUnread ? ', ' . $ntgUnread . ' chưa đọc' : '')) ?>"
                   title="Thông báo">
            <svg width="23" height="23" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                 stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"
                 aria-hidden="true" focusable="false">
              <path d="M18 8a6 6 0 0 0-12 0c0 7-3 8-3 9h18c0-1-3-2-3-9"></path>
              <path d="M10 21h4"></path>
            </svg>
            <?php if ($ntgUnread > 0): ?><span class="ntg-notification-count"><?= $ntgUnread > 99 ? '99+' : (int)$ntgUnread ?></span><?php endif; ?>
          </summary>
          <div class="ntg-notification-dropdown">
            <div class="ntg-notification-dropdown-head">
              <strong>Thông báo</strong>
              <a href="<?= e(url('ntg/thong-bao.php')) ?>">Xem tất cả</a>
            </div>
            <?php if (!$ntgRecentNotifications): ?>
              <p class="ntg-notification-none">Bạn chưa có thông báo nào.</p>
            <?php else: ?>
              <div class="ntg-notification-dropdown-list">
                <?php foreach ($ntgRecentNotifications as $ntgNotification): ?>
                  <form method="post" action="<?= e(url('ntg/thong-bao.php')) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="open">
                    <input type="hidden" name="id" value="<?= (int)$ntgNotification['MaThongBao'] ?>">
                    <button type="submit" class="ntg-notification-preview<?= !$ntgNotification['DaDoc'] ? ' is-unread' : '' ?>">
                      <span class="ntg-notification-preview-title"><?= e(veneNotificationDisplayTitle($ntgNotification)) ?></span>
                      <span class="ntg-notification-preview-text"><?= e(veneNotificationDisplayText($ntgNotification)) ?></span>
                      <span class="ntg-notification-preview-time"><?= e(date('d/m/Y H:i', strtotime($ntgNotification['TaoLuc']))) ?></span>
                    </button>
                  </form>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </div>
        </details>
        <a class="ntg-account-shortcut<?= $ntgActive === 'tai-khoan' ? ' is-active' : '' ?>" href="<?= e(url('ntg/tai-khoan.php')) ?>" aria-label="Tài khoản của tôi" title="Tài khoản của tôi"<?= $ntgActive === 'tai-khoan' ? ' aria-current="page"' : '' ?>>
          <svg width="23" height="23" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
            <circle cx="12" cy="8" r="4"></circle>
            <path d="M4.5 20c0-4.2 3.1-6.5 7.5-6.5s7.5 2.3 7.5 6.5"></path>
          </svg>
        </a>
      </div>
    <?php else: ?>
      <a class="ntg-login" href="<?= e(url('ntg/dang-nhap.php')) ?>">Đăng nhập</a>
    <?php endif; ?>
  </div>
</header>
<script>
  // Đóng bảng thông báo khi bấm ngoài chuông/khung thông báo.
  document.addEventListener('click', function (event) {
    const menu = document.querySelector('.ntg-notification-menu[open]');
    if (menu && !menu.contains(event.target)) menu.open = false;
  });
  document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape') {
      const menu = document.querySelector('.ntg-notification-menu[open]');
      if (menu) {
        menu.open = false;
        menu.querySelector('summary')?.focus();
      }
    }
  });
</script>
<main id="noi-dung">
