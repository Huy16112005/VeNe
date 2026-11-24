<aside class="sidebar" id="sidebar"><a class="brand" href="<?= e(url('qtv/tong-quan.php')) ?>"><span class="brand-mark" style="background:transparent;position:relative;flex-shrink:0;overflow:hidden" aria-hidden="true"><img src="<?= e(url('assets/images/logo-vene.png')) ?>" alt="" style="position:absolute;top:50%;left:50%;width:160%;height:160%;max-width:none;object-fit:contain;transform:translate(-50%,-50%)"></span> VéNè</a><p class="role">QUẢN TRỊ VIÊN</p>
<nav aria-label="Menu quản trị viên">
<?php foreach ([['overview', 'tong-quan.php', 'Tổng quan'], ['accounts', 'quan-ly-tai-khoan.php', 'Tài khoản'], ['organizer-requests', 'yeu-cau-btc.php', 'Yêu cầu BTC'], ['types', 'quan-ly-loai-su-kien.php', 'Loại sự kiện'], ['stats', 'thong-ke.php', 'Thống kê']] as [$key, $href, $label]): ?>
<a href="<?= e(url('qtv/' . $href)) ?>" class="nav-item <?= $active === $key ? 'active' : '' ?>" <?= $active === $key ? 'aria-current="page"' : '' ?>><?= e($label) ?></a>
<?php endforeach; ?></nav>
<form class="logout" action="<?= e(url('auth/dang-xuat.php')) ?>" method="post"><?= csrf_field() ?><button type="submit">Đăng xuất</button></form></aside>
