<?php
require_once __DIR__ . '/../../app/core/bootstrap.php';
$svc=service();$eventId=(int)($_GET['event']??0);$event=$eventId?$svc->event($eventId):null;
$rows=$event?$svc->registrations($eventId,$_GET):[];
$exportHeaders=['Mã vé','Họ tên','Email','Điện thoại','Loại vé','Ngày đăng ký','Thanh toán','Check-in','Thời gian check-in'];
$exportRow=static function(array $row) use ($event): array {
    return [
        OrganizerService::ticketCode((int)$row['MaVe']),
        $row['TenNguoiThamGia'],
        $row['Email'],
        $row['SoDienThoai'],
        $row['TenLoaiVe'],
        date_vi($row['ThoiGianDangKy']),
        $row['TrangThaiThanhToan']==='DA_THANH_TOAN'?($event['CoMienPhi']?'Miễn phí':'Đã thanh toán'):'Chờ thanh toán',
        $row['TrangThaiCheckin']?'Đã check-in':'Chưa check-in',
        date_vi($row['ThoiGianCheckin'])
    ];
};
if ($event && in_array((string)($_GET['export']??''),['csv','xlsx'],true)) {
    if ($_GET['export']==='xlsx') {
        require_once __DIR__ . '/../../app/core/ExcelExport.php';
        veneExportExcel($exportHeaders,array_map($exportRow,$rows),'dang-ky-su-kien-'.$eventId.'.xlsx');
    }
    // Keep standard UTF-8 CSV for interchange/importing into other tools.
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="dang-ky-su-kien-'.$eventId.'.csv"');
    header('Cache-Control: no-store');
    $out=fopen('php://output','w');
    fwrite($out,"\xEF\xBB\xBF");
    fputcsv($out,$exportHeaders);
    foreach($rows as $row) {
        $values=$exportRow($row);
        fputcsv($out,array_map(fn($v)=>preg_match('/^[\s]*[=+@\-]/u',(string)$v)?"'".$v:(string)$v,$values));
    }
    fclose($out);
    exit;
}
$events=$svc->events($_GET);page_start('Danh sách người đăng ký','registrations');
?>
<div class="btc-plain-page-heading"><div class="btc-registration-heading"><h1>Người đăng ký</h1><?php if($event): ?><p class="btc-registration-event">Sự kiện: <strong><?= e($event['TenSuKien']) ?></strong></p><?php endif; ?></div><?php if($event): ?><a class="button outline" href="<?= e(url('btc/danh-sach-dang-ky.php')) ?>">Đổi sự kiện</a><?php endif; ?></div>
<?php if(!$event): ?>
<form class="panel filters"><label class="search"><span>Tìm sự kiện</span><input name="q" value="<?= e($_GET['q']??'') ?>" placeholder="Nhập tên sự kiện..."></label><button>Tìm kiếm</button></form>
<?php $pickerTarget='danh-sach-dang-ky.php';$pickerText='Xem danh sách';require __DIR__.'/../../app/views/partials/btc/event-picker.php'; ?>
<?php else: ?>
<form class="panel filters btc-registration-filters"><input type="hidden" name="event" value="<?= $eventId ?>"><label class="search"><span>Tìm người đăng ký</span><input name="q" value="<?= e($_GET['q']??'') ?>" placeholder="Họ tên, email, điện thoại, mã vé..."></label><label><span>Check-in</span><select name="checkin"><option value="">Tất cả</option><option value="0" <?= ($_GET['checkin']??'')==='0'?'selected':'' ?>>Chưa check-in</option><option value="1" <?= ($_GET['checkin']??'')==='1'?'selected':'' ?>>Đã check-in</option></select></label><?php if(!$event['CoMienPhi']): ?><label><span>Thanh toán</span><select name="payment"><option value="">Tất cả</option><option value="CHO_THANH_TOAN" <?= ($_GET['payment']??'')==='CHO_THANH_TOAN'?'selected':'' ?>>Chờ thanh toán</option><option value="DA_THANH_TOAN" <?= ($_GET['payment']??'')==='DA_THANH_TOAN'?'selected':'' ?>>Đã thanh toán</option></select></label><?php endif; ?><button>Lọc</button><a class="button outline" href="<?= e(url('btc/danh-sach-dang-ky.php?event='.$eventId)) ?>">Đặt lại</a></form>
<section class="panel"><div class="page-heading"><div><h2 class="section-title">DANH SÁCH ĐĂNG KÝ</h2><p class="hint"><?= count(array_unique(array_column($rows,'MaNguoiThamGia'))) ?> người · <?= count($rows) ?> vé trong kết quả lọc</p></div><div class="actions"><a class="button secondary" href="<?= e(url('btc/danh-sach-dang-ky.php?'.http_build_query(array_merge($_GET,['export'=>'xlsx'])))) ?>">Xuất Excel</a></div></div>
<?php if(!$rows): ?><div class="empty"><strong>Chưa có đăng ký phù hợp</strong>Thử thay đổi bộ lọc hoặc quay lại khi có đăng ký mới.</div><?php else: ?><div class="table-wrap"><table><thead><tr><th>Người đăng ký</th><th>Liên hệ</th><th>Mã vé / loại vé</th><th>Đăng ký lúc</th><th>Thanh toán</th><th>Check-in</th></tr></thead><tbody><?php foreach($rows as $row): ?><tr><td><strong><?= e($row['TenNguoiThamGia']) ?></strong></td><td><?= e($row['Email']) ?><small><?= e($row['SoDienThoai']) ?></small></td><td><?= e(OrganizerService::ticketCode((int)$row['MaVe'])) ?><small><?= e($row['TenLoaiVe']) ?></small></td><td><?= e(date_vi($row['ThoiGianDangKy'])) ?></td><td><span class="badge <?= $row['TrangThaiThanhToan']==='DA_THANH_TOAN'?'success':'warning' ?>"><?= $row['TrangThaiThanhToan']==='DA_THANH_TOAN'?($event['CoMienPhi']?'Miễn phí':'Đã thanh toán'):'Chờ thanh toán' ?></span></td><td><span class="badge <?= $row['TrangThaiCheckin']?'success':'neutral' ?>"><?= $row['TrangThaiCheckin']?'Đã check-in':'Chưa check-in' ?></span><?php if($row['ThoiGianCheckin']): ?><small><?= e(date_vi($row['ThoiGianCheckin'])) ?></small><?php endif; ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></section><?php endif; page_end(); ?>
