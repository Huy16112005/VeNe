<?php
declare(strict_types=1);
require_once __DIR__ . '/../app/core/NotificationService.php';
function checkNotification(bool $pass, string $label): void {
    if (!$pass) { fwrite(STDERR, "FAIL: " . $label . "\n"); exit(1); }
}
$old = [
    'MaSuKien'=>100, 'DaDang'=>1, 'TenSuKien'=>'Ngày hội sách',
    'MaLoaiSuKien'=>2, 'TenLoaiSuKien'=>'Nghệ thuật',
    'ThoiGianBatDau'=>'2027-02-20 08:00:00',
    'ThoiGianKetThuc'=>'2027-02-20 18:00:00',
    'DiaDiemToChuc'=>'Địa điểm A', 'SoVeToiDa'=>100,
    'CoMienPhi'=>1, 'NoiDungMoTa'=>'Mô tả cũ',
    'AnhSuKien'=>'poster1.png', 'AnhSoDoChonNgoi'=>null,
];
checkNotification(veneEventChangeDetails($old, $old) === [], 'No alert for unchanged event');
$new = $old;
$new['ThoiGianBatDau'] = '2027-02-20 09:30:00';
$new['DiaDiemToChuc'] = 'Địa điểm B';
$new['NoiDungMoTa'] = 'Mô tả mới';
$new['AnhSuKien'] = 'poster2.png';
$changes = veneEventChangeDetails($old, $new);
checkNotification(count($changes) === 4, 'Four actual changed fields');
checkNotification(str_contains(implode("\n", $changes), 'Thời gian bắt đầu: 20/02/2027 08:00 → 20/02/2027 09:30'), 'Show actual old and new date');
checkNotification(str_contains(implode("\n", $changes), 'Địa điểm tổ chức: Địa điểm A → Địa điểm B'), 'Show actual old and new venue');
checkNotification(str_contains(implode("\n", $changes), 'Thông tin/mô tả sự kiện: Mô tả cũ → Mô tả mới'), 'Describe changed description');
checkNotification(str_contains(implode("\n", $changes), 'Ảnh poster sự kiện đã được cập nhật'), 'Poster changes included');
$new['MaLoaiSuKien']=3; $new['TenLoaiSuKien']='Hội thảo';
checkNotification(str_contains(implode("\n", veneEventChangeDetails($old, $new)), 'Loại sự kiện: Nghệ thuật → Hội thảo'), 'Category names shown');
$long = $new; $long['NoiDungMoTa']=str_repeat('X', 30000);
checkNotification(strlen(implode('',veneEventChangeDetails($old,$long))) < 2000, 'Long event description truncated');
$oldMail = [
    'Loai' => 'VE_EMAIL',
    'TieuDe' => 'Vé điện tử đã được gửi qua email',
    'NoiDung' => 'Vé của sự kiện "Triển lãm Sắc Màu" (đơn VENE-093016) đã được máy chủ email tiếp nhận. Bạn có thể mở email để xem mã QR hoặc xem vé ngay trên VéNè.',
];
checkNotification(
    veneNotificationDisplayText($oldMail) === 'Sự kiện: Triển lãm Sắc Màu · Đơn: VENE-093016',
    'Old email notification shortened in view'
);
checkNotification(veneNotificationDisplayTitle($oldMail) === 'Vé đã gửi qua email', 'Old email notification title shortened');
$eventUpdate = ['Loai' => 'SU_KIEN_CAP_NHAT', 'NoiDung' => implode("\\n", $changes), 'TieuDe' => 'Thay đổi sự kiện'];
checkNotification(veneNotificationDisplayText($eventUpdate) === $eventUpdate['NoiDung'], 'Event change details stay complete');
echo "VéNè NTG notification diff tests passed.\n";
