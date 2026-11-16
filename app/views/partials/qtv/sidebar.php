<aside class="qtv-sidebar">
<a class="qtv-brand" href="<?=e(url('qtv/tong-quan.php'))?>"><span>V</span> VéNè</a>
<div class="qtv-role">QUẢN TRỊ VIÊN</div>
<nav aria-label="Menu quản trị viên">
<?php foreach ([
 ['overview','tong-quan.php','Tổng quan'],
 ['accounts','quan-ly-tai-khoan.php','Tài khoản'],
 ['categories','quan-ly-loai-su-kien.php','Loại sự kiện'],
 ['stats','thong-ke.php','Thống kê']
] as [$key,$href,$label]): ?>
<a class="qtv-nav-link <?=($qtvActive??'')===$key?'active':''?>" href="<?=e(url('qtv/'.$href))?>"
<?=($qtvActive??'')===$key?'aria-current="page"':''?>><?=e($label)?></a>
<?php endforeach;?>
</nav>
<form class="qtv-logout" method="post" action="<?=e(url('auth/dang-xuat.php'))?>">
<?=csrf_field()?><button type="submit">Đăng xuất</button>
</form>
</aside>
