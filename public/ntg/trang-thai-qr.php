<?php
declare(strict_types=1);
require_once __DIR__.'/../../app/core/ReservationService.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
if(($_SERVER['REQUEST_METHOD']??'')!=='GET'){
    http_response_code(405);
    echo json_encode(['error'=>'Method not allowed']);
    exit;
}
$person=ntgLoginRequired();
$id=(int)($_GET['don']??0);
$order=ntgOrder($id,$person);
if(!$order){
    http_response_code(404);
    echo json_encode(['error'=>'Không tìm thấy đơn vé'],JSON_UNESCAPED_UNICODE);
    exit;
}
// Synchronize expiry only after ownership has been verified.
if($order['TrangThaiThanhToan']==='CHO_THANH_TOAN' &&
    reservationExpired((string)$order['NgayLap'])){
    reservationExpireInvoice($id);
    $order=ntgOrder($id,$person);
}
$state=match($order['TrangThaiThanhToan']){
    'DA_THANH_TOAN'=>'paid',
    'DA_HUY'=>'canceled',
    default=>reservationExpired((string)$order['NgayLap'])?'expired':'waiting',
};
echo json_encode(['state'=>$state],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
