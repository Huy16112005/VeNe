<?php
require_once __DIR__ . '/../../app/core/bootstrap.php';
// Báo cáo tổng hợp dùng trang Tổng quan. Chỉ giữ báo cáo chi tiết theo sự kiện.
if ((int)($_GET['event'] ?? 0) <= 0) redirect('btc/tong-quan.php');
$reportActive='events';
require __DIR__ . '/../../app/views/btc-report.php';
