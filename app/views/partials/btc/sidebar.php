<aside class="sidebar" id="sidebar"><a class="brand" href="<?= e(url('btc/tong-quan.php')) ?>"><span class="brand-mark">V</span> VéNè</a><p class="role">BAN TỔ CHỨC</p>
<nav aria-label="Menu ban tổ chức">
<?php foreach ([['overview','tong-quan.php','Tổng quan'],['events','danh-sach-su-kien.php','Sự kiện'],['types','quan-ly-loai-ve.php','Loại vé'],['registrations','danh-sach-dang-ky.php','Người đăng ký'],['checkin','kiem-tra-ve-qr.php','Check-in QR'],['reports','bao-cao.php','Báo cáo']] as [$key,$href,$label]): ?>
<a href="<?= e(url('btc/' . $href)) ?>" class="nav-item <?= $active === $key ? 'active' : '' ?>" <?= $active === $key ? 'aria-current="page"' : '' ?>><?= e($label) ?></a>
<?php endforeach; ?></nav>
<form class="logout" action="<?= e(url('auth/dang-xuat.php')) ?>" method="post"><?= csrf_field() ?><button type="submit">Đăng xuất</button></form></aside>
