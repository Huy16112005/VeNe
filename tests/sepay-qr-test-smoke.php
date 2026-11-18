<?php
declare(strict_types=1);

/** Dependency-free checks; no database or SePay credentials required. */
require_once __DIR__.'/../app/core/SePayQrTestService.php';

function testQr(bool $condition,string $message): void {
    if(!$condition){fwrite(STDERR,"FAIL: ".$message.PHP_EOL);exit(1);}
}
$cfg=[
    'bank'=>'Vietcombank',
    'account_number'=>'TESTBANK987654',
    'receiving_account_number'=>'TESTBANK987654',
    'account_name'=>'VENE TEST',
    'webhook_secret'=>str_repeat('s',40),
];
$order=['MaHoaDon'=>93007,'TongTien'=>'1796000.00'];
$url=sepayQrTestImageUrl($order,$cfg);
testQr(str_starts_with($url,'https://vietqr.app/img?'),'Only documented QR image endpoint');
testQr(str_contains($url,'amount=1796000'),'Exact VND order amount');
testQr(str_contains($url,'des=VENE093007'),'Invoice-specific memo');
testQr(str_contains($url,'acc=TESTBANK987654'),'Correct test account');
testQr(sepayQrTestExtractInvoice(['code'=>'VENE093007'])===93007,'Parsed SePay code');
testQr(sepayQrTestExtractInvoice(['content'=>'CHUYEN KHOAN VENE093007'])===93007,'Parsed transfer memo');
testQr(sepayQrTestExtractInvoice(['content'=>'VENE093007X'])===null,'Reject unbounded code');
testQr(sepayQrTestExtractInvoice(['code'=>'VENE093008','content'=>'VENE093007'])===93008,'Prefer extracted payment code');
testQr(sepayQrTestExtractInvoice(['code'=>'OTHER093007','content'=>'VENE093007'])===null,'Reject mismatched code');
$body='{"id":123,"code":"VENE093007"}';
$timestamp='1763540000';
$signature='sha256='.hash_hmac('sha256',$timestamp.'.'.$body,$cfg['webhook_secret']);
testQr(sepayQrTestVerifySignature($body,$signature,$timestamp,$cfg['webhook_secret'],1763540000),'Valid HMAC');
testQr(!sepayQrTestVerifySignature($body.' ',$signature,$timestamp,$cfg['webhook_secret'],1763540000),'Tampered body rejected');
testQr(!sepayQrTestVerifySignature($body,$signature,$timestamp,$cfg['webhook_secret'],1763540400),'Expired signature rejected');
echo "SePay embedded QR Test Mode checks passed.".PHP_EOL;
