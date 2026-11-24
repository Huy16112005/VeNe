<?php
declare(strict_types=1);

/**
 * SePay Live: bank-transfer VietQR + authenticated incoming bank webhook.
 * Deliberately independent of SePay Payment Gateway Sandbox and QR Test Mode.
 * Never place real bank/webhook secrets in tracked files.
 */
require_once __DIR__ . '/ReservationService.php';

function sepayQrLiveEnabled(): bool {
    $file = dirname(__DIR__) . '/config/local.php';
    $local = is_file($file) ? require $file : [];
    return is_array($local) && (($local['sepay_qr_live']['enabled'] ?? false) === true);
}

function sepayQrLiveConfig(): ?array {
    $file = dirname(__DIR__) . '/config/local.php';
    $local = is_file($file) ? require $file : [];
    $cfg = is_array($local) ? ($local['sepay_qr_live'] ?? null) : null;
    if (!is_array($cfg) || ($cfg['enabled'] ?? false) !== true) return null;
    // Never mix simulated deposits with real bank transactions.
    if (($local['sepay_qr_test']['enabled'] ?? false) === true) return null;

    $bank = trim((string)($cfg['bank'] ?? ''));
    $account = trim((string)($cfg['account_number'] ?? ''));
    $receiving = trim((string)($cfg['receiving_account_number'] ?? $account));
    $name = trim((string)($cfg['account_name'] ?? ''));
    $key = (string)($cfg['webhook_api_key'] ?? '');
    $webhookUrl = trim((string)($cfg['webhook_url'] ?? ''));
    $host = strtolower((string)parse_url($webhookUrl, PHP_URL_HOST));
    if (!preg_match('/^[A-Za-z0-9_-]{2,30}$/D', $bank)
        || !preg_match('/^[0-9]{6,30}$/D', $account)
        || !preg_match('/^[0-9]{6,30}$/D', $receiving)
        || $name === '' || mb_strlen($name) > 100
        || strlen($key) < 32 || strlen($key) > 255 || preg_match('/\s/', $key)
        || !filter_var($webhookUrl, FILTER_VALIDATE_URL)
        || !str_starts_with(strtolower($webhookUrl), 'https://')
        || $host === '' || $host === 'localhost' || $host === '127.0.0.1'
        || !str_ends_with(parse_url($webhookUrl, PHP_URL_PATH) ?: '', '/api/sepay-qr-live-webhook.php')) {
        return null;
    }
    return [
        'bank' => $bank,
        'account_number' => $account,
        'receiving_account_number' => $receiving,
        'account_name' => $name,
        'webhook_api_key' => $key,
    ];
}

function sepayQrLiveCode(int $invoiceId): string {
    return 'VENE' . str_pad((string)$invoiceId, 6, '0', STR_PAD_LEFT);
}

function sepayQrLiveImageUrl(array $order, array $cfg): string {
    $amount = (float)($order['TongTien'] ?? 0);
    if ($amount <= 0 || $amount !== floor($amount)) {
        throw new DomainException('Số tiền chuyển khoản không hợp lệ.');
    }
    return 'https://vietqr.app/img?' . http_build_query([
        'acc' => $cfg['account_number'],
        'bank' => $cfg['bank'],
        'amount' => (string)(int)$amount,
        'des' => sepayQrLiveCode((int)$order['MaHoaDon']),
        'template' => 'qronly',
    ], '', '&', PHP_QUERY_RFC3986);
}

/** Live webhook authentication documented by SePay: Authorization: Apikey <key>. */
function sepayQrLiveVerifyKey(string $authorization, string $key): bool {
    if (strlen($key) < 32 || !preg_match('/^Apikey\s+([^\s]+)$/iD', trim($authorization), $match)) {
        return false;
    }
    return hash_equals($key, $match[1]);
}

/** SePay may leave code blank if no extraction rule was configured. */
function sepayQrLiveExtractInvoice(array $payload): ?int {
    $values = [];
    if (is_string($payload['code'] ?? null)) $values[] = $payload['code'];
    if (is_string($payload['content'] ?? null)) $values[] = $payload['content'];
    foreach ($values as $candidate) {
        if (!preg_match('/(?:^|[^A-Za-z0-9])VENE([0-9]{6,})(?![A-Za-z0-9])/D', $candidate, $match)) {
            continue;
        }
        $id = (int)$match[1];
        if ($id > 0 && sepayQrLiveCode($id) === 'VENE' . $match[1]) return $id;
    }
    return null;
}

/**
 * Issue a real transfer QR only once and keep its order in reconciliation
 * instead of auto-canceling after 15 minutes (money could be in flight).
 */
function sepayQrLiveMarkCheckout(int $invoiceId): bool {
    if ($invoiceId < 1 || !sepayQrLiveConfig()) return false;
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare(
            'SELECT NgayLap, TrangThaiThanhToan, ThanhToanBatDauLuc, KenhThanhToan
             FROM hoadon WHERE MaHoaDon=? FOR UPDATE'
        );
        $stmt->execute([$invoiceId]);
        $order = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$order || $order['TrangThaiThanhToan'] !== 'CHO_THANH_TOAN'
            || reservationExpired((string)$order['NgayLap'])
            || ($order['KenhThanhToan'] !== null && $order['KenhThanhToan'] !== 'SEPAY_QR_LIVE')
            || ($order['KenhThanhToan'] === null && $order['ThanhToanBatDauLuc'] !== null)) {
            $pdo->commit();
            return false;
        }
        $pdo->prepare(
            "UPDATE hoadon SET KenhThanhToan='SEPAY_QR_LIVE',
             ThanhToanBatDauLuc=COALESCE(ThanhToanBatDauLuc,NOW())
             WHERE MaHoaDon=? AND TrangThaiThanhToan='CHO_THANH_TOAN'"
        )->execute([$invoiceId]);
        $pdo->commit();
        return true;
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $ex;
    }
}
