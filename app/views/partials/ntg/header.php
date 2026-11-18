<?php
/** Header dùng chung NTG; trang gọi cần require bootstrap.php trước. */
$ntgTitle = $ntgTitle ?? 'Khám phá sự kiện';
$ntgActive = $ntgActive ?? 'kham-pha';
?>
<!doctype html>
<html lang="vi">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#7655e8">
  <meta name="description" content="VéNè – khám phá các sự kiện âm nhạc, nghệ thuật, thể thao và giải trí.">
  <title><?= e($ntgTitle) ?> · VéNè</title>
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
      <span class="ntg-brand-mark">V</span><span>VéNè</span>
    </a>
    <nav class="ntg-nav" aria-label="Điều hướng chính">
      <a class="<?= $ntgActive === 'kham-pha' ? 'is-active' : '' ?>" href="<?= e(url('ntg/kham-pha-su-kien.php')) ?>">Khám phá</a>
      <a href="<?= e(url('ntg/kham-pha-su-kien.php#danh-sach')) ?>">Sự kiện</a>
      <a href="<?= e(url('ntg/lich-su-dat-ve.php')) ?>">Lịch sử đặt vé</a>
      <a class="<?= $ntgActive === 'tai-khoan' ? 'is-active' : '' ?>" href="<?= e(url('ntg/tai-khoan.php')) ?>">Tài khoản</a>
    </nav>
    <?php if (function_exists('ntgPerson') && ntgPerson()): ?>
      <a class="ntg-account-shortcut<?= $ntgActive === 'tai-khoan' ? ' is-active' : '' ?>" href="<?= e(url('ntg/tai-khoan.php')) ?>" aria-label="Tài khoản của tôi" title="Tài khoản của tôi"<?= $ntgActive === 'tai-khoan' ? ' aria-current="page"' : '' ?>>
        <svg width="23" height="23" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
          <circle cx="12" cy="8" r="4"></circle>
          <path d="M4.5 20c0-4.2 3.1-6.5 7.5-6.5s7.5 2.3 7.5 6.5"></path>
        </svg>
      </a>
    <?php else: ?>
      <a class="ntg-login" href="<?= e(url('ntg/dang-nhap.php')) ?>">Đăng nhập</a>
    <?php endif; ?>
  </div>
</header>
<main id="noi-dung">
