<?php
declare(strict_types=1);

/**
 * In-app notifications for registered participants of VéNè.
 * Uses database/migrations/005-participant-notifications.sql.
 * No external messages sent from this service.
 */

/** Meaningful, field-by-field event change details; no alerts on unchanged saves. */
function veneEventChangeDetails(array $before, array $after): array
{
    $changes = [];
    $preview = static function (?string $value, int $length = 150): string {
        $value = preg_replace('/\s+/u', ' ', trim((string)$value)) ?? '';
        if ($value === '') return '(chưa có)';
        return mb_strlen($value) > $length ? mb_substr($value, 0, $length) . '…' : $value;
    };
    $date = static function ($value): string {
        $time = strtotime((string)$value);
        return $time === false ? (string)$value : date('d/m/Y H:i', $time);
    };
    $fields = [
        'TenSuKien' => ['Tên sự kiện', $preview],
        'MaLoaiSuKien' => ['Loại sự kiện', static fn($v) => (string)$v],
        'ThoiGianBatDau' => ['Thời gian bắt đầu', $date],
        'ThoiGianKetThuc' => ['Thời gian kết thúc', $date],
        'DiaDiemToChuc' => ['Địa điểm tổ chức', $preview],
        'SoVeToiDa' => ['Số người tối đa', static fn($v) => number_format((int)$v, 0, ',', '.')],
        'CoMienPhi' => ['Hình thức vé', static fn($v) => (int)$v ? 'Miễn phí' : 'Có phí'],
        'NoiDungMoTa' => ['Thông tin/mô tả sự kiện', $preview],
    ];
    foreach ($fields as $field => [$label, $format]) {
        $old = (string)($before[$field] ?? '');
        $new = (string)($after[$field] ?? '');
        if ($old === $new) continue;
        if ($field === 'MaLoaiSuKien') {
            $old = (string)($before['TenLoaiSuKien'] ?? $old);
            $new = (string)($after['TenLoaiSuKien'] ?? $new);
        }
        $changes[] = $label . ': ' . $format($old) . ' → ' . $format($new);
    }
    if ((string)($before['AnhSuKien'] ?? '') !== (string)($after['AnhSuKien'] ?? '')) {
        $changes[] = 'Ảnh poster sự kiện đã được cập nhật.';
    }
    if ((string)($before['AnhSoDoChonNgoi'] ?? '') !== (string)($after['AnhSoDoChonNgoi'] ?? '')) {
        $changes[] = 'Sơ đồ khu vực vé đã được cập nhật.';
    }
    return $changes;
}

/**
 * Called in the SAME transaction as a successfully saved, previously public event.
 * One notification per participant (regardless of how many tickets they purchased).
 * Only confirmed ticket holders of that event are notified.
 */
function veneNotifyEventChanged(PDO $pdo, array $before, array $after): int
{
    if (!(int)($before['DaDang'] ?? 0)) return 0;
    $eventId = (int)($after['MaSuKien'] ?? 0);
    if ($eventId < 1 || $eventId !== (int)($before['MaSuKien'] ?? 0)) return 0;
    $details = veneEventChangeDetails($before, $after);
    if (!$details) return 0;
    $title = 'Sự kiện "' . (string)$after['TenSuKien'] . '" đã cập nhật';
    $body = implode("\n", $details);
    $stmt = $pdo->prepare("INSERT INTO thongbao_ntg
        (MaNguoiThamGia, MaSuKien, MaHoaDon, Loai, TieuDe, NoiDung)
        SELECT DISTINCT d.MaNguoiThamGia, ?, NULL, 'SU_KIEN_CAP_NHAT', ?, ?
        FROM dangky d JOIN hoadon h ON h.MaHoaDon=d.MaHoaDon
        WHERE d.MaSuKien=? AND h.TrangThaiThanhToan='DA_THANH_TOAN'");
    $stmt->execute([$eventId, mb_substr($title, 0, 255), $body, $eventId]);
    return $stmt->rowCount();
}

/** Create only once for an accepted SMTP ticket email. */
function veneNotifyTicketEmailSent(
    PDO $pdo, int $participantId, int $eventId, int $invoiceId, string $eventName
): void {
    if ($participantId < 1 || $eventId < 1 || $invoiceId < 1) return;
    $code = 'VENE-' . str_pad((string)$invoiceId, 6, '0', STR_PAD_LEFT);
    $title = 'Vé đã gửi qua email';
    $body = 'Sự kiện: ' . $eventName . ' · Đơn: ' . $code;
    $stmt = $pdo->prepare("INSERT IGNORE INTO thongbao_ntg
        (MaNguoiThamGia, MaSuKien, MaHoaDon, Loai, TieuDe, NoiDung)
        VALUES (?, ?, ?, 'VE_EMAIL', ?, ?)");
    $stmt->execute([$participantId, $eventId, $invoiceId, $title, $body]);
}

/** Confirm receipt of a BTC application, exactly once per request and attendee. */
function veneNotifyOrganizerRequestSubmitted(
    PDO $pdo, int $participantId, int $requestId, string $organizerName
): void {
    if ($participantId < 1 || $requestId < 1) return;
    $title = 'Đã gửi yêu cầu cấp tài khoản BTC';
    $body = 'Đơn vị: ' . $organizerName . ' · Trạng thái: Chờ QTV xác minh.';
    $stmt = $pdo->prepare(
        "INSERT IGNORE INTO thongbao_ntg
         (MaNguoiThamGia, MaYeuCau, Loai, TieuDe, NoiDung)
         VALUES (?, ?, 'YEU_CAU_BTC', ?, ?)"
    );
    $stmt->execute([$participantId, $requestId, $title, $body]);
}

/** Fail softly in page headers if the migration hasn't been installed yet. */
/**
 * Rút gọn thông báo email vé cũ khi hiển thị; không đổi nội dung thông báo
 * thay đổi sự kiện để NTG vẫn thấy đầy đủ những trường đã được chỉnh.
 */
function veneNotificationDisplayText(array $notification): string
{
    $body = (string)($notification['NoiDung'] ?? '');
    if (($notification['Loai'] ?? '') !== 'VE_EMAIL') return $body;
    if (preg_match('/^Vé của sự kiện "(.+)" \\(đơn (VENE-[0-9]+)\\)/u', $body, $matches)) {
        return 'Sự kiện: ' . $matches[1] . ' · Đơn: ' . $matches[2];
    }
    return $body;
}

function veneNotificationDisplayTitle(array $notification): string
{
    return ($notification['Loai'] ?? '') === 'VE_EMAIL'
        ? 'Vé đã gửi qua email'
        : (string)($notification['TieuDe'] ?? '');
}

function veneNotificationUnreadCount(int $participantId): int
{
    if ($participantId < 1) return 0;
    try {
        $stmt = db()->prepare('SELECT COUNT(*) FROM thongbao_ntg WHERE MaNguoiThamGia=? AND DaDoc=0');
        $stmt->execute([$participantId]);
        return (int)$stmt->fetchColumn();
    } catch (PDOException $e) {
        error_log('VéNè notifications: ' . $e->getMessage());
        return 0;
    }
}
function veneNotificationList(int $participantId, int $limit = 30): array
{
    if ($participantId < 1) return [];
    $limit = max(1, min(100, $limit));
    try {
        $stmt = db()->prepare("SELECT MaThongBao, MaSuKien, MaHoaDon, MaYeuCau, Loai, TieuDe, NoiDung, DaDoc, TaoLuc
            FROM thongbao_ntg WHERE MaNguoiThamGia=?
            ORDER BY TaoLuc DESC, MaThongBao DESC LIMIT " . $limit);
        $stmt->execute([$participantId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log('VéNè notification list: ' . $e->getMessage());
        return [];
    }
}
function veneNotificationOpen(int $participantId, int $notificationId): ?string
{
    if ($participantId < 1 || $notificationId < 1) return null;
    $stmt = db()->prepare('SELECT Loai, MaSuKien, MaHoaDon, MaYeuCau FROM thongbao_ntg
        WHERE MaThongBao=? AND MaNguoiThamGia=?');
    $stmt->execute([$notificationId, $participantId]);
    $item = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$item) return null;
    db()->prepare('UPDATE thongbao_ntg SET DaDoc=1, DocLuc=COALESCE(DocLuc, NOW())
        WHERE MaThongBao=? AND MaNguoiThamGia=?')->execute([$notificationId, $participantId]);
    if ($item['Loai'] === 'VE_EMAIL' && (int)$item['MaHoaDon'] > 0) {
        return 'ntg/ve-cua-toi.php?don=' . (int)$item['MaHoaDon'];
    }
    if ($item['Loai'] === 'SU_KIEN_CAP_NHAT' && (int)$item['MaSuKien'] > 0) {
        return 'ntg/chi-tiet-su-kien.php?id=' . (int)$item['MaSuKien'];
    }
    if ($item['Loai'] === 'YEU_CAU_BTC' && (int)$item['MaYeuCau'] > 0) {
        return 'ntg/dang-ky-ban-to-chuc.php?yeucau=' . (int)$item['MaYeuCau'];
    }
    return 'ntg/thong-bao.php';
}
function veneNotificationReadAll(int $participantId): void
{
    if ($participantId < 1) return;
    db()->prepare('UPDATE thongbao_ntg SET DaDoc=1, DocLuc=COALESCE(DocLuc, NOW())
        WHERE MaNguoiThamGia=? AND DaDoc=0')->execute([$participantId]);
}
