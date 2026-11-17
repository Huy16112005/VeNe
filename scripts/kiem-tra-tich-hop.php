<?php
declare(strict_types=1);
/**
 * VéNè deployment preflight and read-only business-data consistency checks.
 * Run: /Applications/XAMPP/xamppfiles/bin/php scripts/kiem-tra-tich-hop.php
 *
 * Does not modify any data; does not print secrets or individual customer rows.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}
require_once __DIR__.'/../app/core/database.php';

function auditCount(PDO $pdo, string $sql): int {
    return (int)$pdo->query($sql)->fetchColumn();
}
function auditLine(string $label, bool $ok, string $detail = ''): void {
    echo ($ok ? '[OK] ' : '[CAN KIEM TRA] ').$label.($detail === '' ? '' : ': '.$detail).PHP_EOL;
}
try {
    $pdo = db();
    if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) !== 'mysql') {
        throw new RuntimeException('Chương trình cần MySQL hoặc MariaDB.');
    }
    $schema = (string)$pdo->query('SELECT DATABASE()')->fetchColumn();
    if ($schema === '') throw new RuntimeException('Chưa chọn CSDL.');
    echo 'VéNè – kiểm tra tích hợp (chỉ đọc)'.PHP_EOL;
    echo 'CSDL: '.$schema.PHP_EOL;

    $columns = $pdo->prepare('SELECT COLUMN_NAME,COLUMN_TYPE FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?');
    $columns->execute(['hoadon']);
    $invoiceColumns = [];
    foreach ($columns->fetchAll() as $column) {
        $invoiceColumns[$column['COLUMN_NAME']]=$column['COLUMN_TYPE'];
    }

    $hasStart = isset($invoiceColumns['ThanhToanBatDauLuc']);
    $hasCancel = str_contains((string)($invoiceColumns['TrangThaiThanhToan']??''), "'DA_HUY'");
    auditLine('Migration 002: cot ThanhToanBatDauLuc', $hasStart);
    auditLine('Migration 002: trang thai DA_HUY', $hasCancel);
    if (!$hasStart || !$hasCancel) {
        echo 'Can sao luu CSDL va chay database/migrations/002-order-reservation-expiry.sql mot lan.'.PHP_EOL;
        exit(2);
    }

    $checks = [
        'Ma QR bi trung' => "SELECT COUNT(*) FROM
            (SELECT MaQR FROM ve WHERE MaQR IS NOT NULL AND MaQR<>''
             GROUP BY MaQR HAVING COUNT(*)>1) AS duplicates",
        'Mot ve co nhieu dang ky' => "SELECT COUNT(*) FROM
            (SELECT MaVe FROM dangky GROUP BY MaVe HAVING COUNT(*)>1) AS duplicates",
        'Dang ky khong khop su kien cua ve' => "SELECT COUNT(*)
            FROM dangky d JOIN ve v ON v.MaVe=d.MaVe
            WHERE d.MaSuKien<>v.MaSuKien",
        'Loai ve khong thuoc su kien cua ve' => "SELECT COUNT(*)
            FROM ve v JOIN loaive l ON l.MaLoaiVe=v.MaLoaiVe
            WHERE l.MaSuKien<>v.MaSuKien",
        'Ve da huy nhung van check-in' => "SELECT COUNT(*) FROM ve v
            JOIN dangky d ON d.MaVe=v.MaVe
            JOIN hoadon h ON h.MaHoaDon=d.MaHoaDon
            WHERE h.TrangThaiThanhToan='DA_HUY' AND v.TrangThaiCheckin=1",
        'Ve chua thanh toan nhung da check-in' => "SELECT COUNT(*) FROM ve v
            JOIN dangky d ON d.MaVe=v.MaVe
            JOIN hoadon h ON h.MaHoaDon=d.MaHoaDon
            WHERE h.TrangThaiThanhToan='CHO_THANH_TOAN' AND v.TrangThaiCheckin=1",
        'Su kien vuot tong suc chua' => "SELECT COUNT(*) FROM
            (SELECT s.MaSuKien,s.SoVeToiDa,COUNT(d.MaDangKy) AS SoVeDangGiu
             FROM sukien s
             LEFT JOIN dangky d ON d.MaSuKien=s.MaSuKien
             LEFT JOIN hoadon h ON h.MaHoaDon=d.MaHoaDon
             WHERE s.SoVeToiDa IS NOT NULL
             GROUP BY s.MaSuKien,s.SoVeToiDa
             HAVING SUM(CASE WHEN h.TrangThaiThanhToan<>'DA_HUY' THEN 1 ELSE 0 END)>s.SoVeToiDa
            ) AS over_capacity",
        'Loai ve vuot so luong' => "SELECT COUNT(*) FROM
            (SELECT l.MaLoaiVe,l.SoLuongVe
             FROM loaive l
             LEFT JOIN ve v ON v.MaLoaiVe=l.MaLoaiVe
             LEFT JOIN dangky d ON d.MaVe=v.MaVe
             LEFT JOIN hoadon h ON h.MaHoaDon=d.MaHoaDon
             WHERE l.SoLuongVe IS NOT NULL
             GROUP BY l.MaLoaiVe,l.SoLuongVe
             HAVING SUM(CASE WHEN h.TrangThaiThanhToan<>'DA_HUY' THEN 1 ELSE 0 END)>l.SoLuongVe
            ) AS over_capacity",
        'Giao dich SePay bi trung giua hoa don' => "SELECT COUNT(*) FROM
            (SELECT MaGiaoDich FROM hoadon
             WHERE MaGiaoDich LIKE 'SEPAY-%'
             GROUP BY MaGiaoDich HAVING COUNT(*)>1) AS duplicate_transactions",
    ];

    $problems=0;
    foreach ($checks as $label=>$sql) {
        $count=auditCount($pdo,$sql);
        auditLine($label,$count===0,(string)$count);
        if ($count!==0) $problems++;
    }
    echo 'Ket qua: '.($problems===0?'Khong phat hien bat nhat trong cac muc duoc kiem tra.'
        :$problems.' nhom can kiem tra thu cong.').PHP_EOL;
    exit($problems===0?0:1);
} catch (Throwable $error) {
    fwrite(STDERR,'Khong the kiem tra CSDL: '.$error->getMessage().PHP_EOL);
    exit(2);
}
