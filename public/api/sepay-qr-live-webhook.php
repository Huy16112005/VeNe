<?php
declare(strict_types=1);

/**
 * Real-money SePay bank webhook. NEVER call from browser or Test Mode.
 * Configure SePay Live: HTTP POST, JSON, API Key, incoming transactions.
 * The authenticated webhook (not a return URL or poll) confirms invoices.
 */
require_once __DIR__ . '/../../app/core/SePayQrLiveService.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function sepayLiveReply(int $status, array $data): never {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    sepayLiveReply(405, ['success' => false, 'error' => 'Method not allowed']);
}
$cfg = sepayQrLiveConfig();
if (!$cfg) {
    sepayLiveReply(503, ['success' => false, 'error' => 'SePay Live is disabled or incomplete']);
}
$authorization = (string)($_SERVER['HTTP_AUTHORIZATION']
    ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION']
    ?? '');
if ($authorization === '' && function_exists('getallheaders')) {
    foreach (getallheaders() as $name => $value) {
        if (strcasecmp($name, 'Authorization') === 0) {
            $authorization = (string)$value;
            break;
        }
    }
}
if (!sepayQrLiveVerifyKey($authorization, $cfg['webhook_api_key'])) {
    sepayLiveReply(401, ['success' => false, 'error' => 'Unauthorized webhook']);
}
if (!str_contains(strtolower((string)($_SERVER['CONTENT_TYPE'] ?? '')), 'application/json')) {
    sepayLiveReply(415, ['success' => false, 'error' => 'JSON required']);
}
$raw = file_get_contents('php://input');
if (!is_string($raw) || strlen($raw) > 32768) {
    sepayLiveReply(413, ['success' => false, 'error' => 'Invalid payload size']);
}
$data = json_decode($raw, true);
if (!is_array($data)) {
    sepayLiveReply(400, ['success' => false, 'error' => 'Invalid JSON']);
}
$invoiceId = sepayQrLiveExtractInvoice($data);
$txId = $data['id'] ?? null;
$amount = $data['transferAmount'] ?? null;
$transactionTime = (string)($data['transactionDate'] ?? '');
if ($invoiceId === null
    || !is_scalar($txId) || !ctype_digit((string)$txId)
    || strlen((string)$txId) > 80 || (int)$txId < 1
    || !is_scalar($amount) || !preg_match('/^[1-9][0-9]{0,14}$/D', (string)$amount)
    || ($data['transferType'] ?? null) !== 'in'
    || !is_string($data['accountNumber'] ?? null)
    || !hash_equals($cfg['receiving_account_number'], $data['accountNumber'])
    || !preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/D', $transactionTime)) {
    error_log('VéNè SePay Live: unmatched bank transfer webhook (validate bank, amount, code).');
    sepayLiveReply(422, ['success' => false, 'error' => 'Unmatched incoming transfer; manual review required']);
}
$paidAt = strtotime($transactionTime);
if ($paidAt === false || $paidAt > time() + 300) {
    sepayLiveReply(422, ['success' => false, 'error' => 'Invalid bank transaction time']);
}
$transactionRef = 'SEPAYLIVE-' . (string)$txId;

try {
    $pdo = db();
    $pdo->beginTransaction();
    $stmt = $pdo->prepare(
        'SELECT MaHoaDon, TongTien, NgayLap, TrangThaiThanhToan, ThanhToanBatDauLuc,
                KenhThanhToan, MaGiaoDich
         FROM hoadon WHERE MaHoaDon=? FOR UPDATE'
    );
    $stmt->execute([$invoiceId]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$order) {
        $pdo->rollBack();
        error_log('VéNè SePay Live: transfer references nonexistent invoice ' . $invoiceId);
        sepayLiveReply(404, ['success' => false, 'error' => 'Invoice not found; manual review required']);
    }
    if ($order['TrangThaiThanhToan'] === 'DA_THANH_TOAN') {
        $sameTransaction = hash_equals((string)$order['MaGiaoDich'], $transactionRef);
        $pdo->commit();
        if ($sameTransaction) sepayLiveReply(200, ['success' => true, 'already_paid' => true]);
        error_log('VéNè SePay Live: additional transfer on paid invoice ' . $invoiceId);
        sepayLiveReply(409, ['success' => false, 'error' => 'Invoice paid by another transaction; manual review required']);
    }

    $expected = (float)$order['TongTien'];
    $validPayment = $order['TrangThaiThanhToan'] === 'CHO_THANH_TOAN'
        && $order['KenhThanhToan'] === 'SEPAY_QR_LIVE'
        && $order['ThanhToanBatDauLuc'] !== null
        && $expected > 0 && $expected === floor($expected)
        && $expected === (float)$amount
        && $paidAt >= strtotime((string)$order['NgayLap'])
        && $paidAt <= reservationDeadline((string)$order['NgayLap']);
    if (!$validPayment) {
        $pdo->rollBack();
        error_log('VéNè SePay Live: manual reconciliation needed for invoice ' . $invoiceId .
            ' (late, canceled, wrong amount or wrong channel)');
        sepayLiveReply(409, ['success' => false, 'error' => 'Payment cannot be applied automatically; manual review required']);
    }
    // Both a row lock and a UNIQUE MaGiaoDich index (migration 009) protect
    // against duplicate/replayed transfers across different invoices.
    $duplicate = $pdo->prepare('SELECT MaHoaDon FROM hoadon WHERE MaGiaoDich=? AND MaHoaDon<>? LIMIT 1');
    $duplicate->execute([$transactionRef, $invoiceId]);
    if ($duplicate->fetchColumn()) {
        $pdo->rollBack();
        sepayLiveReply(409, ['success' => false, 'error' => 'Bank transaction already applied']);
    }
    $update = $pdo->prepare(
        "UPDATE hoadon SET TrangThaiThanhToan='DA_THANH_TOAN',
           ThoiGianThanhToan=?, MaGiaoDich=?
         WHERE MaHoaDon=? AND TrangThaiThanhToan='CHO_THANH_TOAN'
           AND KenhThanhToan='SEPAY_QR_LIVE'"
    );
    $update->execute([$transactionTime, $transactionRef, $invoiceId]);
    if ($update->rowCount() !== 1) throw new RuntimeException('Concurrent invoice payment update');
    $pdo->commit();

    // Ticket delivery is best-effort after payment commit. Never undo money
    // reconciliation or tell SePay to pay the same invoice again if SMTP fails.
    try {
        require_once __DIR__ . '/../../app/core/TicketEmailService.php';
        veneDispatchPaidTicketEmail($invoiceId);
    } catch (Throwable $emailError) {
        error_log('VéNè SePay Live: ticket email for invoice ' . $invoiceId . ': ' . $emailError->getMessage());
    }
    sepayLiveReply(200, ['success' => true]);
} catch (Throwable $exception) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    error_log('VéNè SePay Live webhook: ' . $exception->getMessage());
    sepayLiveReply(500, ['success' => false, 'error' => 'Internal payment processing error']);
}
