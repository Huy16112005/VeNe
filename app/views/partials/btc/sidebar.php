<aside class="sidebar" id="sidebar"><a class="brand" href="<?= e(url('btc/tong-quan.php')) ?>"><span class="brand-mark" style="background:transparent;position:relative;flex-shrink:0;overflow:hidden" aria-hidden="true"><img src="<?= e(url('assets/images/logo-vene.png')) ?>" alt="" style="position:absolute;top:50%;left:50%;width:160%;height:160%;max-width:none;object-fit:contain;transform:translate(-50%,-50%)"></span> VéNè</a><p class="role">BAN TỔ CHỨC</p>
<nav aria-label="Menu ban tổ chức">
<?php foreach ([['overview','tong-quan.php','Tổng quan'],['events','danh-sach-su-kien.php','Sự kiện'],['registrations','danh-sach-dang-ky.php','Người đăng ký'],['checkin','kiem-tra-ve-qr.php','Check-in QR'],['account','tai-khoan.php','Tài khoản']] as [$key,$href,$label]): ?>
<a href="<?= e(url('btc/' . $href)) ?>" class="nav-item <?= $active === $key ? 'active' : '' ?>" <?= $active === $key ? 'aria-current="page"' : '' ?>><?= e($label) ?></a>
<?php endforeach; ?></nav>
<form class="logout" action="<?= e(url('auth/dang-xuat.php')) ?>" method="post"><?= csrf_field() ?><button type="submit">Đăng xuất</button></form></aside>
