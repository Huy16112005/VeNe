<?php
require_once __DIR__ . '/../../app/core/bootstrap.php';
$svc=service();
if ($_SERVER['REQUEST_METHOD']==='POST') {
    try {
        verify_csrf(); $id=(int)($_POST['id']??0);
        if (($_POST['action']??'')==='delete') { $svc->deleteEvent($id); flash('Đã xóa sự kiện.'); }
        elseif (($_POST['action']??'')==='publish') { $svc->publish($id); flash('Sự kiện đã được đăng tải công khai trên nền tảng.'); }
        else throw new DomainException('Thao tác không hợp lệ.');
    } catch (DomainException $ex) { flash($ex->getMessage(),'error'); }
    redirect('btc/danh-sach-su-kien.php');
}
$events=$svc->events($_GET);
page_start('Quản lý sự kiện','events');
?>
<section class="panel page-heading"><div><h1>Quản lý sự kiện</h1><p>Tạo trải nghiệm mới, kết nối những người cùng đam mê.</p></div><a class="button" href="<?= e(url('btc/them-su-kien.php')) ?>">＋ Thêm sự kiện</a></section>
<form class="panel filters" method="get"><label class="search"><span>Tìm kiếm</span><input name="q" value="<?= e($_GET['q']??'') ?>" placeholder="Tìm tên sự kiện..."></label>
<label><span>Trạng thái sự kiện</span><select name="status"><option value="">Tất cả sự kiện</option><?php foreach([0,1,2] as $s): ?><option value="<?= $s ?>" <?= (string)($_GET['status']??'')===(string)$s?'selected':'' ?>><?= OrganizerService::statusLabel($s) ?></option><?php endforeach; ?></select></label>
<label><span>Trạng thái đăng</span><select name="published"><option value="">Tất cả trạng thái đăng</option><option value="0" <?= ($_GET['published']??'')==='0'?'selected':'' ?>>Chưa công khai</option><option value="1" <?= ($_GET['published']??'')==='1'?'selected':'' ?>>Đã công khai</option></select></label><button>Lọc</button><a class="button outline" href="<?= e(url('btc/danh-sach-su-kien.php')) ?>">Đặt lại</a></form>
<section class="panel"><h2 class="section-title">DANH SÁCH SỰ KIỆN <span class="count"><?= count($events) ?> sự kiện</span></h2>
<?php if (!$events): ?><div class="empty"><strong>Chưa có sự kiện phù hợp</strong>Thêm sự kiện đầu tiên hoặc thay đổi bộ lọc.</div><?php else: ?>
<div class="table-wrap"><table><thead><tr><th>Sự kiện</th><th>Thời gian</th><th>Trạng thái sự kiện</th><th>Trạng thái đăng</th><th>Thao tác</th></tr></thead><tbody>
<?php foreach ($events as $event): $id=(int)$event['MaSuKien']; ?>
<tr><td><a class="event-name" href="<?= e(url('btc/xem-su-kien.php?id='.$id)) ?>"><?= e($event['TenSuKien']) ?></a><small><?= e($event['TenLoaiSuKien']) ?> · <?= $event['CoMienPhi']?'Miễn phí':'Có phí' ?></small><small><?= (int)$event['SoNguoi'] ?> người đăng ký</small></td><td><?= e(date_vi($event['ThoiGianBatDau'])) ?><small><?= e($event['DiaDiemToChuc']) ?></small></td><td><span class="badge <?= ['purple','success','neutral'][$event['status']] ?>"><?= OrganizerService::statusLabel($event['status']) ?></span></td><td><span class="badge <?= $event['DaDang']?'success':'warning' ?>"><?= $event['DaDang']?'Đã công khai':'Chưa công khai' ?></span></td>
<td><div class="actions"><a class="button small secondary" href="<?= e(url('btc/xem-su-kien.php?id='.$id)) ?>">Xem</a><a class="button small outline" href="<?= e(url('btc/them-su-kien.php?id='.$id)) ?>">Sửa</a>
<?php if (!$event['DaDang']): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="action" value="publish"><button class="small" <?= $event['status']===2?'disabled':'' ?>>Đăng tải</button></form><?php endif; ?>
<form method="post" data-confirm="<?= e('Xóa sự kiện “'.$event['TenSuKien'].'”? Chỉ được xóa nếu chưa có đăng ký và còn ít nhất 72 giờ trước giờ bắt đầu.') ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="action" value="delete"><button class="small danger" <?= $event['delete_reason']?'disabled':'' ?> title="<?= e($event['delete_reason']??'Xóa sự kiện') ?>">Xóa</button></form></div><?php if ($event['delete_reason']): ?><small><?= e($event['delete_reason']) ?></small><?php endif; ?></td></tr>
<?php endforeach; ?></tbody></table></div><?php endif; ?></section>
<p class="hint">Sự kiện mới được lưu ở trạng thái chờ đăng tải. Chỉ sự kiện đã công khai mới xuất hiện trên nền tảng. Thời gian theo múi giờ Việt Nam (UTC+7).</p>
<?php page_end(); ?>
