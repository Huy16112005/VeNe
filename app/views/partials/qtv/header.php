<!doctype html>
<html lang="vi">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?=e($qtvTitle??'Quản trị viên')?> · VéNè</title>
<link rel="stylesheet" href="<?=e(url('assets/css/qtv/quan-tri.css'))?>">
</head>
<body class="qtv-body">
<div class="qtv-layout">
<?php require __DIR__.'/sidebar.php'; ?>
<div class="qtv-workspace">
<header class="qtv-topbar">
  <strong>KHU VỰC QUẢN TRỊ VIÊN</strong>
  <span>Tài khoản: <?=e($qtvAccount['TenDangNhap'])?></span>
</header>
<main class="qtv-content">
