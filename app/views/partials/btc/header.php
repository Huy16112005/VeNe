<!doctype html>
<html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($title) ?> · VéNè</title>
<link rel="icon" type="image/png" href="<?= e(url('assets/images/logo-vene.png')) ?>">
<meta name="csrf-token" content="<?= e(csrf()) ?>">
<link rel="stylesheet" href="<?= e(url('assets/css/btc/quan-ly-su-kien.css')) ?>?v=<?= (int)filemtime(dirname(__DIR__, 4).'/public/assets/css/btc/quan-ly-su-kien.css') ?>">
<?php if (($active ?? '')==='account'): ?>
<link rel="stylesheet" href="<?= e(url('assets/css/btc/tai-khoan.css')) ?>?v=<?= (int)filemtime(dirname(__DIR__, 4).'/public/assets/css/btc/tai-khoan.css') ?>">
<?php endif; ?>

<link rel="stylesheet" href="<?= e(url('assets/css/btc/form-validation.css')) ?>">
<script src="<?= e(url('assets/js/btc/form-validation.js')) ?>" defer></script>
</head><body>
<a class="skip" href="#main">Đến nội dung</a>
<?php require __DIR__ . '/sidebar.php'; ?>
<div class="workspace"><header class="topbar"><button type="button" class="mobile-menu secondary" aria-label="Mở menu" aria-expanded="false">☰</button><strong>KHU VỰC BAN TỔ CHỨC</strong><span class="account"><?= e($user['TenBanToChuc']) ?><small><?= e($user['TenDangNhap']) ?></small></span></header>
<main id="main" class="content">
<?php if ($notice = ($_SESSION['flash'] ?? null)): unset($_SESSION['flash']); ?><div class="notice <?= e($notice['type']) ?>" role="status"><?= e($notice['message']) ?></div><?php endif; ?>
