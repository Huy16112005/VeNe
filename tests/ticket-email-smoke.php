<?php
declare(strict_types=1);

/** Offline QR generation and PNG integrity; no DB, SMTP or secrets needed. */
require_once __DIR__ . '/../app/core/TicketEmailService.php';

function assertTicket(bool $ok, string $message): void
{
    if (!$ok) {
        fwrite(STDERR, "FAIL: " . $message . "\n");
        exit(1);
    }
}
$qr = 'VENE-VE-94034';
$png = veneTicketQrPng($qr);
assertTicket(str_starts_with($png, "\x89PNG\r\n\x1A\n"), 'PNG signature');
assertTicket(strlen($png) > 100, 'PNG length');
assertTicket($png === veneTicketQrPng($qr), 'QR deterministic');
assertTicket($png !== veneTicketQrPng('VENE-VE-94035'), 'Different code -> different image');
assertTicket(substr($png, 12, 4) === 'IHDR', 'IHDR chunk');
assertTicket(substr($png, -8, 4) === 'IEND', 'IEND chunk');

$offset = 8;
$compressed = '';
$width = 0;
$height = 0;
while ($offset < strlen($png)) {
    $size = unpack('N', substr($png, $offset, 4))[1];
    $type = substr($png, $offset + 4, 4);
    $data = substr($png, $offset + 8, $size);
    $crc = unpack('N', substr($png, $offset + 8 + $size, 4))[1];
    assertTicket($crc === (crc32($type . $data) & 0xffffffff), 'PNG CRC ' . $type);
    if ($type === 'IHDR') {
        $width = unpack('N', substr($data, 0, 4))[1];
        $height = unpack('N', substr($data, 4, 4))[1];
        assertTicket(ord($data[8]) === 8 && ord($data[9]) === 0, '8-bit grayscale');
    }
    if ($type === 'IDAT') $compressed .= $data;
    $offset += 12 + $size;
    if ($type === 'IEND') break;
}
assertTicket($width > 150 && $width === $height, 'QR square with quiet zone');
$pixels = gzuncompress($compressed);
assertTicket(is_string($pixels) && strlen($pixels) === ($width + 1) * $height, 'Valid PNG raster');
assertTicket($pixels[0] === "\x00" && $pixels[1] === "\xFF", 'White quiet zone');
assertTicket(str_contains($pixels, "\x00\x00\x00\x00\x00"), 'Black finder/module pattern');
echo "VéNè ticket PNG QR tests passed.\n";
