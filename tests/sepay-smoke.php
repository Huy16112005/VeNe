<?php
declare(strict_types=1);

/**
 * Dependency-free regression checks for SePay checkout.
 * Run: php tests/sepay-smoke.php
 * No database, merchant credentials or live payment required.
 */
require_once __DIR__.'/../app/core/SepayService.php';

function expectTrue(bool $value, string $message): void {
    if (!$value) {
        fwrite(STDERR, "FAIL: {$message}\n");
        exit(1);
    }
}

expectTrue(sepayInvoice(3)==='VENE-000003', 'Invoice ID is padded correctly');
expectTrue(sepayInvoice(93003)==='VENE-093003', 'Existing invoice ID format is stable');

$config=[
    'merchant_id'=>'SP-TEST-DUMMY',
    'secret_key'=>'test-secret-not-a-merchant-key',
    'return_base_url'=>'http://localhost/VeNe/public/ntg/ket-qua-thanh-toan.php',
];
$person=['MaNguoiThamGia'=>12];
$order=['MaHoaDon'=>93003,'TrangThaiThanhToan'=>'CHO_THANH_TOAN','TongTien'=>'299000.00'];
$fields=sepayFields($order,$config,$person);
expectTrue($fields['order_invoice_number']==='VENE-093003', 'Gateway invoice matches local order');
expectTrue($fields['order_amount']==='299000', 'Amount uses integer VND without decimals');
expectTrue($fields['currency']==='VND', 'Payment currency is VND');
expectTrue($fields['payment_method']==='BANK_TRANSFER', 'Payment method remains bank transfer');
expectTrue($fields['customer_id']==='12', 'Gateway customer ID matches participant');
expectTrue(str_contains($fields['success_url'],'don=93003'), 'Return includes invoice ID');
expectTrue($fields['success_url']===$fields['error_url'] && $fields['error_url']===$fields['cancel_url'],
    'Gateway navigation URLs do not alter the payment status');
$signature=$fields['signature'];
unset($fields['signature']);
expectTrue(hash_equals($signature,sepaySign($fields,$config['secret_key'])), 'Checkout signature is stable');
$changed=$fields;$changed['order_amount']='1';
expectTrue(!hash_equals($signature,sepaySign($changed,$config['secret_key'])),
    'Checkout signature changes when the amount changes');

foreach([
    ['MaHoaDon'=>93003,'TrangThaiThanhToan'=>'DA_THANH_TOAN','TongTien'=>'299000.00'],
    ['MaHoaDon'=>93003,'TrangThaiThanhToan'=>'CHO_THANH_TOAN','TongTien'=>'0'],
    ['MaHoaDon'=>93003,'TrangThaiThanhToan'=>'CHO_THANH_TOAN','TongTien'=>'299000.50'],
] as $invalid){
    $rejected=false;
    try { sepayFields($invalid,$config,$person); }
    catch(DomainException $exception) { $rejected=true; }
    expectTrue($rejected, 'Invalid checkout state or amount must be rejected');
}
$expiredCheckout=$order;
$expiredCheckout['NgayLap']='2020-01-01 00:00:00';
$checkoutRejected=false;
try { sepayFields($expiredCheckout,$config,$person); }
catch(DomainException $exception) { $checkoutRejected=true; }
expectTrue($checkoutRejected, 'Expired orders must not produce a signed checkout form');

require_once __DIR__.'/../app/core/ReservationService.php';
$createdAt='2026-11-17 10:00:00';
$start=strtotime($createdAt);
expectTrue(reservationDeadline($createdAt)===$start+900,'Ticket hold lasts exactly 15 minutes');
expectTrue(!reservationExpired($createdAt,$start+899),'Ticket hold remains valid at 14m59s');
expectTrue(reservationExpired($createdAt,$start+900),'Ticket hold expires at 15m00s');

echo "SePay smoke tests passed.\n";
