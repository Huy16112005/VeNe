<?php
declare(strict_types=1);

/**
 * Dedicated SePay Test Mode bank-transaction webhook.
 * IMPORTANT: Not the Payment Gateway IPN endpoint. HMAC is mandatory.
 */
require_once __DIR__.'/../../app/core/SePayQrTestService.php';
require_once __DIR__.'/../../app/core/ReservationService.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function qrTestReply(int $http,array $json): never {
    http_response_code($http);
    echo json_encode($json,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
    exit;
}
if(($_SERVER['REQUEST_METHOD']??'')!=='POST')qrTestReply(405,['success'=>false]);
$cfg=sepayQrTestConfig();
if(!$cfg)qrTestReply(503,['success'=>false,'error'=>'Test Mode not configured']);
$raw=file_get_contents('php://input');
if(!is_string($raw) || strlen($raw)>32768)qrTestReply(413,['success'=>false]);
if(!sepayQrTestVerifySignature($raw,
    (string)($_SERVER['HTTP_X_SEPAY_SIGNATURE']??''),
    (string)($_SERVER['HTTP_X_SEPAY_TIMESTAMP']??''),
    $cfg['webhook_secret'])) {
    qrTestReply(401,['success'=>false,'error'=>'Invalid signature']);
}
$payload=json_decode($raw,true);
if(!is_array($payload))qrTestReply(400,['success'=>false]);
$invoiceId=sepayQrTestExtractInvoice($payload);
$transactionId=$payload['id']??null;
$amount=$payload['transferAmount']??null;
if($invoiceId===null || !is_scalar($transactionId) || !ctype_digit((string)$transactionId)
    || strlen((string)$transactionId)>80
    || !is_scalar($amount) || !ctype_digit((string)$amount)
    || ($payload['transferType']??'')!=='in'
    || !hash_equals($cfg['receiving_account_number'],(string)($payload['accountNumber']??''))) {
    qrTestReply(422,['success'=>false,'error'=>'Payment does not match this Test Mode account']);
}
$transactionTime=(string)($payload['transactionDate']??'');
if(!preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/D',$transactionTime)) {
    qrTestReply(422,['success'=>false,'error'=>'Invalid transaction date']);
}
$paidAt=strtotime($transactionTime);
if($paidAt===false || $paidAt>time()+300)qrTestReply(422,['success'=>false]);
$transactionRef='SEPAYTEST-'.$transactionId;
try{
    $pdo=db();
    $pdo->beginTransaction();
    $stmt=$pdo->prepare('SELECT MaHoaDon,TongTien,NgayLap,TrangThaiThanhToan,
        ThanhToanBatDauLuc,MaGiaoDich FROM hoadon WHERE MaHoaDon=? FOR UPDATE');
    $stmt->execute([$invoiceId]);
    $order=$stmt->fetch();
    if(!$order){$pdo->rollBack();qrTestReply(404,['success'=>false,'error'=>'Order not found']);}
    if($order['TrangThaiThanhToan']==='DA_THANH_TOAN'){
        if(!hash_equals((string)$order['MaGiaoDich'],$transactionRef)){
            $pdo->rollBack();qrTestReply(409,['success'=>false,'error'=>'Already paid by another transaction']);
        }
        $pdo->commit();
        qrTestReply(200,['success'=>true]);
    }
    // Do not accept bank webhook on invoices already sent to Payment Gateway.
    if($order['TrangThaiThanhToan']!=='CHO_THANH_TOAN'
       || $order['ThanhToanBatDauLuc']!==null
       || $paidAt<strtotime((string)$order['NgayLap'])
       || $paidAt>reservationDeadline((string)$order['NgayLap'])
       || (float)$order['TongTien']!==(float)$amount
       || (int)$amount<=0){
        $pdo->rollBack();
        qrTestReply(409,['success'=>false,'error'=>'Expired or mismatched payment']);
    }
    $other=$pdo->prepare('SELECT MaHoaDon FROM hoadon WHERE MaGiaoDich=? AND MaHoaDon<>? LIMIT 1');
    $other->execute([$transactionRef,$invoiceId]);
    if($other->fetchColumn()){
        $pdo->rollBack();qrTestReply(409,['success'=>false,'error'=>'Transaction already used']);
    }
    $update=$pdo->prepare("UPDATE hoadon
        SET TrangThaiThanhToan='DA_THANH_TOAN',ThoiGianThanhToan=?,MaGiaoDich=?
        WHERE MaHoaDon=? AND TrangThaiThanhToan='CHO_THANH_TOAN'");
    $update->execute([$transactionTime,$transactionRef,$invoiceId]);
    if($update->rowCount()!==1)throw new RuntimeException('Concurrent payment update.');
    $pdo->commit();
    // Sau khi SePay xác nhận thanh toán và DB commit, gửi vé. SMTP lỗi
    // không làm thay đổi thanh toán hoặc trả 500 cho webhook hợp lệ.
    require_once __DIR__.'/../../app/core/TicketEmailService.php';
    veneDispatchPaidTicketEmail($invoiceId);
    qrTestReply(200,['success'=>true]);
}catch(Throwable $exception){
    if(isset($pdo) && $pdo->inTransaction())$pdo->rollBack();
    error_log('VéNè QR Test Mode webhook: '.$exception->getMessage());
    qrTestReply(500,['success'=>false,'error'=>'Internal processing error']);
}
