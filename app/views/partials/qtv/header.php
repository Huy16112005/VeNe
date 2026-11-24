<!doctype html>
<html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($title) ?> · VéNè</title>
<link rel="icon" type="image/png" href="<?= e(url('assets/images/logo-vene.png')) ?>">
<meta name="csrf-token" content="<?= e(csrf()) ?>">
<link rel="stylesheet" href="<?= e(url('assets/css/common/global.css')) ?>">
<?php foreach ($styles as $css): ?><link rel="stylesheet" href="<?= e(url($css)) ?>">
<?php endforeach; ?></head><body>
<a class="skip" href="#main">Đến nội dung</a>
<?php require __DIR__ . '/sidebar.php'; ?>
<div class="workspace"><header class="topbar"><button type="button" class="mobile-menu secondary" aria-label="Mở menu" aria-expanded="false">☰</button><strong>KHU VỰC QUẢN TRỊ VIÊN</strong><span class="account"><?= e($user['TenHienThi']) ?><small><?= e(role_label($user['VaiTro'])) ?></small></span></header>
<main id="main" class="content">
<?php if ($notice = ($_SESSION['flash'] ?? null)): unset($_SESSION['flash']); ?><div class="notice <?= e($notice['type']) ?>" role="status"><?= e($notice['message']) ?></div><?php endif; ?>
