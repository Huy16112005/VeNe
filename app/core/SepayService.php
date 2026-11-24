<?php
declare(strict_types=1);
/**
 * SePay Payment Gateway Sandbox integration. Never commit merchant secrets.
 * Configure app/config/local.php -> ['sepay' => ['merchant_id'=>..., 'secret_key'=>..., 'ipn_secret'=>...]]
 */
require_once __DIR__.'/ParticipantService.php';

function sepayConfig(): ?array {
    $file=dirname(__DIR__).'/config/local.php';
    $config=is_file($file)?require $file:[];
    // Real bank transfer and sandbox gateway must not be offered together.
    if (($config['sepay_qr_live']['enabled'] ?? false) === true) return null;
    $sepay=$config['sepay']??[];
    if (!is_array($sepay) || empty($sepay['merchant_id']) || empty($sepay['secret_key'])) return null;
    if (!str_starts_with((string)$sepay['merchant_id'],'SP-TEST-')) return null; // Sandbox only.
    return $sepay;
}
function sepayInvoice(int $id): string { return 'VENE-'.str_pad((string)$id,6,'0',STR_PAD_LEFT); }
function sepaySign(array $fields,string $secret): string {
    // Order is defined by SePay's payment form documentation; do not alphabetically sort.
    $allowed=['order_amount','merchant','currency','operation','order_description','order_invoice_number',
        'customer_id','payment_method','success_url','error_url','cancel_url'];
    $pairs=[];
    foreach($allowed as $field) if(isset($fields[$field])) $pairs[]=$field.'='.$fields[$field];
    return base64_encode(hash_hmac('sha256',implode(',',$pairs),$secret,true));
}
function sepayFields(array $order,array $config,array $person): array {
    if($order['TrangThaiThanhToan']!=='CHO_THANH_TOAN' || (float)$order['TongTien']<=0)
        throw new DomainException('Đơn không cần thanh toán.');
    // Enforce checkout deadline on the server, not just in the browser UI.
    if(isset($order['NgayLap']) && strtotime((string)$order['NgayLap'])+900<=time())
        throw new DomainException('Đơn đã hết thời gian giữ vé 15 phút.');
    $amount=(float)$order['TongTien'];
    if($amount!=floor($amount))throw new DomainException('Số tiền thanh toán không hợp lệ.');
    $id=(int)$order['MaHoaDon'];
    // The callback is navigation only. The authenticated IPN is the sole source of paid status.
    $returnUrl=(string)($config['return_base_url']??'');
    if($returnUrl==='') $returnUrl=url('ntg/ket-qua-thanh-toan.php');
    $separator=str_contains($returnUrl,'?')?'&':'?';
    $callback=$returnUrl.$separator.'don='.$id;
    $fields=[
      'order_amount'=>(string)(int)$amount,
      'merchant'=>(string)$config['merchant_id'],
      'currency'=>'VND',
      'operation'=>'PURCHASE',
      'order_description'=>'Thanh toan ve VeNe '.sepayInvoice($id),
      'order_invoice_number'=>sepayInvoice($id),
      'customer_id'=>(string)(int)$person['MaNguoiThamGia'],
      'payment_method'=>'BANK_TRANSFER',
      'success_url'=>$callback,
      'error_url'=>$callback,
      'cancel_url'=>$callback,
    ];
    $fields['signature']=sepaySign($fields,(string)$config['secret_key']);
    return $fields;
}
