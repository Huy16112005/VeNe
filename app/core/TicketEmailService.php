<?php
declare(strict_types=1);

/**
 * VéNè: deliver each paid/confirmed order's QR tickets via SMTP.
 * Paid means hoadon.TrangThaiThanhToan=DA_THANH_TOAN, including free orders.
 * Schema migration: database/migrations/011-normalize-database.sql.
 */
require_once __DIR__ . '/VeneMailer.php';
require_once dirname(__DIR__) . '/vendor/phpQRCode/QRCode.php';

/** Offline rasterization of our QR matrix as an RFC-compliant grayscale PNG. No GD needed. */
function veneTicketQrPng(string $code): string
{
    if ($code === '' || strlen($code) > 100) {
        throw new DomainException('Mã QR vé không hợp lệ.');
    }
    $svg = (new \splitbrain\phpQRCode\QRCode($code, ['s' => 'qrm']))->createSVG();
    if (!preg_match('/viewBox="0 0 (\d+) (\d+)"/', $svg, $dim)) {
        throw new RuntimeException('Không tạo được ma trận QR.');
    }
    $modules = (int)$dim[1];
    if ($modules < 21 || $modules > 177 || (int)$dim[2] !== $modules) {
        throw new RuntimeException('Kích thước ma trận QR không hợp lệ.');
    }
    $matrix = array_fill(0, $modules, array_fill(0, $modules, false));
    preg_match_all('/<rect x="(\d+)" y="(\d+)" width="1" height="1" \/>/', $svg, $rects, PREG_SET_ORDER);
    foreach ($rects as $rect) {
        $x = (int)$rect[1];
        $y = (int)$rect[2];
        if ($x < $modules && $y < $modules) $matrix[$y][$x] = true;
    }
    $scale = 6;
    $quietZone = 4;
    $width = ($modules + 2 * $quietZone) * $scale;
    $pixels = '';
    for ($y = 0; $y < $width; $y++) {
        $moduleY = intdiv($y, $scale) - $quietZone;
        $pixels .= "\x00"; // PNG filter type: None
        for ($x = 0; $x < $width; $x++) {
            $moduleX = intdiv($x, $scale) - $quietZone;
            $dark = $moduleY >= 0 && $moduleY < $modules
                && $moduleX >= 0 && $moduleX < $modules
                && $matrix[$moduleY][$moduleX];
            $pixels .= $dark ? "\x00" : "\xFF";
        }
    }
    $deflated = gzcompress($pixels, 8);
    if ($deflated === false) throw new RuntimeException('Không thể nén ảnh QR.');
    $chunk = static function (string $type, string $payload): string {
        return pack('N', strlen($payload)) . $type . $payload . pack('N', crc32($type . $payload));
    };
    return "\x89PNG\r\n\x1A\n"
        . $chunk('IHDR', pack('NNCCCCC', $width, $width, 8, 0, 0, 0, 0))
        . $chunk('IDAT', $deflated)
        . $chunk('IEND', '');
}

/** Read current email status from the invoice. */
function veneTicketEmailStatus(int $invoiceId): ?array
{
    if ($invoiceId < 1) return null;
    try {
        $stmt = db()->prepare('SELECT TrangThaiGuiEmail AS TrangThai, SoLanThuGuiEmail AS SoLanThu, ThoiGianGuiEmail AS DaGuiLuc, LoiGuiEmail AS LoiCuoi FROM hoadon WHERE MaHoaDon=?');
        $stmt->execute([$invoiceId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    } catch (PDOException $ex) {
        error_log('VéNè ticket email migration missing / status error: ' . $ex->getMessage());
        return null;
    }
}

/**
 * Claim an invoice's mail send atomically. Safe under SePay retries.
 * Returns: sent | sending | failed | not_paid | unavailable.
 * Transport acceptance is not an inbox delivery guarantee. After a process crash
 * between SMTP acceptance and marking DA_GUI, a later retry can duplicate mail.
 */
function veneDispatchPaidTicketEmail(int $invoiceId): string
{
    if ($invoiceId <= 0) return 'not_paid';
    $pdo = db();
    try {
        // Only a confirmed invoice with real tickets can trigger an email.
        $stmt = $pdo->prepare("SELECT d.MaHoaDon, d.MaNguoiThamGia, n.Email, n.TenNguoiThamGia,
                   v.MaVe, v.MaQR, l.TenLoaiVe, l.GiaVe,
                   s.MaSuKien, s.TenSuKien, s.ThoiGianBatDau, s.DiaDiemToChuc
            FROM hoadon h
            JOIN dangky d ON d.MaHoaDon=h.MaHoaDon
            JOIN nguoithamgia n ON n.MaNguoiThamGia=d.MaNguoiThamGia
            JOIN ve v ON v.MaVe=d.MaVe
            JOIN loaive l ON l.MaLoaiVe=v.MaLoaiVe
            JOIN sukien s ON s.MaSuKien=v.MaSuKien
            WHERE h.MaHoaDon=? AND h.TrangThaiThanhToan='DA_THANH_TOAN'
            ORDER BY v.MaVe");
        $stmt->execute([$invoiceId]);
        $tickets = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if (!$tickets) return 'not_paid';

        $key = bin2hex(random_bytes(16));
        $claim = $pdo->prepare("UPDATE hoadon
            SET TrangThaiGuiEmail='DANG_GUI',
                SoLanThuGuiEmail=SoLanThuGuiEmail+1,
                KhoaGuiEmail=?,
                ThoiGianBatDauGuiEmail=NOW(),
                LoiGuiEmail=NULL
            WHERE MaHoaDon=?
              AND TrangThaiThanhToan='DA_THANH_TOAN'
              AND SoLanThuGuiEmail<6 AND (
                TrangThaiGuiEmail IN ('CHUA_GUI','LOI')
                OR (
                    TrangThaiGuiEmail='DANG_GUI'
                    AND ThoiGianBatDauGuiEmail<DATE_SUB(NOW(), INTERVAL 10 MINUTE)
                )
            )");
        $claim->execute([$key, $invoiceId]);
        if ($claim->rowCount() !== 1) {
            $status = veneTicketEmailStatus($invoiceId);
            if (($status['TrangThai'] ?? '') === 'DA_GUI') return 'sent';
            if ((int)($status['SoLanThu'] ?? 0) >= 6
                && ($status['TrangThai'] ?? '') !== 'DANG_GUI') return 'unavailable';
            return 'sending';
        }
    } catch (Throwable $ex) {
        error_log('VéNè ticket email cannot claim: ' . $ex->getMessage());
        return 'unavailable';
    }

    try {
        $first = $tickets[0];
        $to = trim((string)$first['Email']);
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
            throw new DomainException('Email của người tham gia không hợp lệ.');
        }
        $event = (string)$first['TenSuKien'];
        $name = (string)$first['TenNguoiThamGia'];
        $orderCode = 'VENE-' . str_pad((string)$invoiceId, 6, '0', STR_PAD_LEFT);
        $esc = static fn($v): string => htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $date = date('d/m/Y H:i', strtotime((string)$first['ThoiGianBatDau']));
        $place = (string)$first['DiaDiemToChuc'];

        $plain = "Xin chào {$name},\n\nĐơn {$orderCode} của bạn trên VéNè đã được xác nhận.\n"
            . "Sự kiện: {$event}\nThời gian: {$date}\nĐịa điểm: {$place}\n\n";
        $cards = '';
        $images = [];
        foreach ($tickets as $i => $ticket) {
            $id = (int)$ticket['MaVe'];
            $qr = trim((string)($ticket['MaQR'] ?: 'VENE-VE-' . str_pad((string)$id, 3, '0', STR_PAD_LEFT)));
            if (trim((string)$ticket['Email']) !== $to) {
                throw new RuntimeException('Đơn vé có nhiều địa chỉ email người tham gia.');
            }
            $cid = 've-' . $id . '@vene.local';
            $images[] = [
                'cid' => $cid,
                'filename' => 've-' . $id . '.png',
                'data' => veneTicketQrPng($qr),
            ];
            $number = $i + 1;
            $type = (string)$ticket['TenLoaiVe'];
            $plain .= "Vé {$number}/" . count($tickets) . " – {$type}\nMã QR: {$qr}\n"
                . "Ảnh QR đính kèm: ve-{$id}.png\n\n";
            $cards .= '<div style="background:#f8f7fd;border:1px solid #e7e2f5;border-radius:14px;padding:20px;margin:14px 0;text-align:center">'
                . '<div style="font-size:15px;font-weight:bold;color:#18223f">Vé ' . $number . '/' . count($tickets)
                . ' · ' . $esc($type) . '</div>'
                . '<div style="margin:16px 0"><img src="cid:' . $cid . '" width="198" height="198" alt="Mã QR ' . $esc($qr) . '" style="width:198px;height:198px" /></div>'
                . '<div style="font-size:13px;color:#3c4663">Mã vé: <strong>' . $esc($qr) . '</strong></div>'
                . '</div>';
        }
        $plain .= "Mỗi vé có một mã QR riêng. Vui lòng xuất trình đúng mã QR khi check-in.\n"
            . "Bạn cũng có thể đăng nhập VéNè và vào Lịch sử đặt vé để xem vé bất cứ lúc nào.\n\nTrân trọng,\nVéNè\n";
        $html = '<!doctype html><html lang="vi"><head><meta charset="UTF-8"></head><body style="margin:0;padding:24px;background:#f5f6fc;font-family:Arial,sans-serif;color:#192440">'
            . '<div style="max-width:600px;margin:0 auto;padding:28px;background:#fff;border-radius:18px">'
            . '<h1 style="font-size:25px;color:#7049e9;margin-top:0">VéNè</h1>'
            . '<h2 style="font-size:21px">Vé điện tử của bạn đã sẵn sàng</h2>'
            . '<p>Xin chào ' . $esc($name) . ',</p>'
            . '<p>Đơn <strong>' . $esc($orderCode) . '</strong> đã được xác nhận.</p>'
            . '<p><strong>Sự kiện:</strong> ' . $esc($event) . '<br>'
            . '<strong>Thời gian:</strong> ' . $esc($date) . '<br>'
            . '<strong>Địa điểm:</strong> ' . $esc($place) . '</p>'
            . $cards
            . '<p style="font-size:14px;color:#5f6880">Mỗi vé có một mã QR riêng. Xuất trình mã tương ứng khi check-in. '
            . 'Bạn vẫn có thể xem lại vé trong mục Lịch sử đặt vé trên VéNè.</p>'
            . '<p>Trân trọng,<br><strong>VéNè</strong></p></div></body></html>';

        (new VeneMailer())->sendWithInlineImages(
            $to,
            'VéNè - Vé điện tử ' . $orderCode . ' - ' . $event,
            $plain,
            $html,
            $images
        );

        $done = $pdo->prepare("UPDATE hoadon SET TrangThaiGuiEmail='DA_GUI',
            ThoiGianGuiEmail=NOW(),
            KhoaGuiEmail=NULL,
            LoiGuiEmail=NULL
            WHERE MaHoaDon=? AND KhoaGuiEmail=?
              AND TrangThaiGuiEmail='DANG_GUI'");
        $done->execute([$invoiceId, $key]);
        // Chỉ tạo thông báo khi mail đã được SMTP tiếp nhận và đã ghi DA_GUI.
        // Nếu thông báo bị lỗi, không gửi lại email và không đổi kết quả gửi.
        if ($done->rowCount() === 1) {
            try {
                require_once __DIR__ . '/NotificationService.php';
                veneNotifyTicketEmailSent(
                    $pdo,
                    (int)$first['MaNguoiThamGia'],
                    (int)$first['MaSuKien'],
                    $invoiceId,
                    (string)$first['TenSuKien']
                );
            } catch (Throwable $notifyError) {
                error_log('VéNè ticket email notification: ' . $notifyError->getMessage());
            }
        }
        return 'sent';
    } catch (Throwable $ex) {
        error_log('VéNè ticket email ' . $invoiceId . ': ' . $ex->getMessage());
        try {
            $fail = $pdo->prepare("UPDATE hoadon SET TrangThaiGuiEmail='LOI',
                KhoaGuiEmail=NULL, LoiGuiEmail=?
                WHERE MaHoaDon=? AND KhoaGuiEmail=?
                  AND TrangThaiGuiEmail='DANG_GUI'");
            $fail->execute([mb_substr($ex->getMessage(), 0, 480), $invoiceId, $key]);
        } catch (Throwable $storeError) {
            error_log('VéNè ticket email status write: ' . $storeError->getMessage());
        }
        return 'failed';
    }
}
