<?php
declare(strict_types=1);
require_once __DIR__.'/../../app/core/SepayService.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
function sepayReply(int $status, array $payload): void {
    http_response_code($status);
    echo json_encode($payload,JSON_UNESCAPED_UNICODE);
    exit;
}
if($_SERVER['REQUEST_METHOD']!=='POST')sepayReply(405,['success'=>false,'error'=>'Method not allowed']);
$config=sepayConfig();
// SePay IPN secret is INDEPENDENT of the merchant checkout secret.
$ipnSecret=is_array($config)?(string)($config['ipn_secret']??''):'';
if($ipnSecret==='' || strlen($ipnSecret)<16)sepayReply(503,['success'=>false,'error'=>'IPN not configured']);
$provided=(string)($_SERVER['HTTP_X_SECRET_KEY']??'');
if($provided==='' || !hash_equals($ipnSecret,$provided))sepayReply(401,['success'=>false,'error'=>'Unauthorized']);
$body=file_get_contents('php://input');
if(strlen($body)>65536)sepayReply(413,['success'=>false,'error'=>'Payload too large']);
$data=json_decode($body,true);
if(!is_array($data) || !is_array($data['order']??null))sepayReply(400,['success'=>false,'error'=>'Invalid payload']);
if(($data['notification_type']??'')!=='ORDER_PAID')sepayReply(200,['success'=>true,'ignored'=>true]);
$order=$data['order'];
$invoice=(string)($order['order_invoice_number']??'');
if(!preg_match('/^VENE-([0-9]{6,})$/D',$invoice,$match))sepayReply(422,['success'=>false,'error'=>'Unknown invoice']);
$id=(int)$match[1];
if($id<1 || $invoice!==sepayInvoice($id))sepayReply(422,['success'=>false,'error'=>'Invalid invoice']);
if(($order['order_status']??'')!=='CAPTURED' || ($order['order_currency']??'')!=='VND')
    sepayReply(422,['success'=>false,'error'=>'Payment not captured']);
if(($data['transaction']['transaction_status']??'')!=='APPROVED')
    sepayReply(422,['success'=>false,'error'=>'Transaction not approved']);
try {
  $pdo=db();
  $pdo->beginTransaction();
  $stmt=$pdo->prepare('SELECT MaHoaDon,TongTien,TrangThaiThanhToan,MaGiaoDich FROM hoadon WHERE MaHoaDon=? FOR UPDATE');
  $stmt->execute([$id]);$existing=$stmt->fetch();
  if(!$existing) { $pdo->rollBack();sepayReply(404,['success'=>false,'error'=>'Invoice not found']); }
  $amount=(string)($order['order_amount']??'');
  if(!preg_match('/^\d+(?:\.\d{1,2})?$/D',$amount) || (float)$amount!==(float)$existing['TongTien'] || (float)$amount<=0){
    $pdo->rollBack();sepayReply(422,['success'=>false,'error'=>'Amount mismatch']);
  }
  $txAmount=(string)($data['transaction']['transaction_amount']??'');
  if(!preg_match('/^\d+(?:\.\d{1,2})?$/D',$txAmount) || (float)$txAmount!==(float)$existing['TongTien']){
    $pdo->rollBack();sepayReply(422,['success'=>false,'error'=>'Transaction amount mismatch']);
  }
  $transactionId=(string)($data['transaction']['transaction_id']??'');
  if($transactionId==='' || strlen($transactionId)>94 || preg_match('/^[a-zA-Z0-9_.:-]+$/D',$transactionId)!==1){
    $pdo->rollBack();sepayReply(422,['success'=>false,'error'=>'Invalid transaction ID']);
  }
  // hoadon.MaGiaoDich is VARCHAR(100): 6-byte prefix + up to 94-byte ID.
  $reference='SEPAY-'.$transactionId;
  if($existing['TrangThaiThanhToan']==='DA_THANH_TOAN'){
    // A completed invoice must not accept a different transaction on replay.
    if((string)$existing['MaGiaoDich']!==$reference){
      $pdo->rollBack();sepayReply(409,['success'=>false,'error'=>'Invoice already paid by another transaction']);
    }
    $pdo->commit();sepayReply(200,['success'=>true,'already_paid'=>true]);
  }
  if($existing['TrangThaiThanhToan']!=='CHO_THANH_TOAN'){
    $pdo->rollBack();sepayReply(409,['success'=>false,'error'=>'Invalid order state']);
  }
  // Prevent a single SePay transaction being reused for two different invoices.
  $duplicate=$pdo->prepare('SELECT MaHoaDon FROM hoadon WHERE MaGiaoDich=? AND MaHoaDon<>? LIMIT 1');
  $duplicate->execute([$reference,$id]);
  if($duplicate->fetchColumn()){
    $pdo->rollBack();sepayReply(409,['success'=>false,'error'=>'Transaction already used by another invoice']);
  }
  $update=$pdo->prepare("UPDATE hoadon SET TrangThaiThanhToan='DA_THANH_TOAN',
    ThoiGianThanhToan=NOW(), MaGiaoDich=? WHERE MaHoaDon=? AND TrangThaiThanhToan='CHO_THANH_TOAN'");
  $update->execute([$reference,$id]);
  $pdo->commit();
  // Chỉ gửi vé sau khi xác minh IPN hợp lệ và commit thành công.
  // Hàm gửi ghi nhận lỗi riêng, không hoàn tác trạng thái đã thanh toán.
  require_once __DIR__.'/../../app/core/TicketEmailService.php';
  veneDispatchPaidTicketEmail($id);
  sepayReply(200,['success'=>true]);
}catch(Throwable $ex){
  if(isset($pdo) && $pdo->inTransaction())$pdo->rollBack();
  error_log('SePay IPN: '.$ex->getMessage());
  sepayReply(500,['success'=>false,'error'=>'Internal server error']);
}
