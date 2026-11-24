<?php
declare(strict_types=1);

/**
 * Embedded VietQR for SePay *Test Mode*, isolated from SePay Payment Gateway.
 * The Test Mode bank account and HMAC secret must be configured locally.
 * Never enable this mode with a real bank account: its expiry policy is for
 * sandbox simulations only, not delayed real-world transfers.
 */
require_once __DIR__.'/SepayService.php';

function sepayQrTestConfig(): ?array {
    $file=dirname(__DIR__).'/config/local.php';
    $local=is_file($file)?require $file:[];
    // A simulated bank account must never be offered alongside real-money Live.
    if (is_array($local) && ($local['sepay_qr_live']['enabled'] ?? false) === true) return null;
    $cfg=is_array($local)?($local['sepay_qr_test']??null):null;
    if(!is_array($cfg) || ($cfg['enabled']??false)!==true) return null;

    $bank=trim((string)($cfg['bank']??''));
    $account=trim((string)($cfg['account_number']??''));
    $receiving=trim((string)($cfg['receiving_account_number']??$account));
    $secret=(string)($cfg['webhook_secret']??'');
    if(!preg_match('/^[A-Za-z0-9_-]{2,30}$/D',$bank)
        || !preg_match('/^[A-Za-z0-9]{6,40}$/D',$account)
        || !preg_match('/^[A-Za-z0-9]{6,40}$/D',$receiving)
        || strlen($secret)<32) return null;

    return [
        'bank'=>$bank,
        'account_number'=>$account,
        'receiving_account_number'=>$receiving,
        'account_name'=>substr(trim((string)($cfg['account_name']??'')),0,100),
        'webhook_secret'=>$secret,
    ];
}

function sepayQrTestCode(int $invoiceId): string {
    return 'VENE'.str_pad((string)$invoiceId,6,'0',STR_PAD_LEFT);
}

function sepayQrTestImageUrl(array $order,array $cfg): string {
    $amount=(float)$order['TongTien'];
    if($amount<=0 || $amount!==floor($amount)) {
        throw new DomainException('Số tiền QR không hợp lệ.');
    }
    return 'https://vietqr.app/img?'.http_build_query([
        'acc'=>$cfg['account_number'],
        'bank'=>$cfg['bank'],
        'amount'=>(string)(int)$amount,
        'des'=>sepayQrTestCode((int)$order['MaHoaDon']),
        'template'=>'qronly',
    ],'', '&',PHP_QUERY_RFC3986);
}

function sepayQrTestVerifySignature(string $raw,string $signature,string $timestamp,string $secret,?int $now=null): bool {
    if(!preg_match('/^\d{10}$/D',$timestamp) || !preg_match('/^sha256=[a-f0-9]{64}$/Di',$signature)) return false;
    if(abs(($now??time())-(int)$timestamp)>300) return false;
    $expected='sha256='.hash_hmac('sha256',$timestamp.'.'.$raw,$secret);
    return hash_equals($expected,strtolower($signature));
}

function sepayQrTestExtractInvoice(array $payload): ?int {
    $code=$payload['code']??null;
    if(is_string($code) && $code!=='') {
        if(!preg_match('/^VENE([0-9]{6,})$/D',$code,$match)) return null;
    }else{
        $content=(string)($payload['content']??'');
        if(!preg_match('/(?:^|[^A-Za-z0-9])VENE([0-9]{6,})(?![A-Za-z0-9])/D',$content,$match))return null;
    }
    $id=(int)$match[1];
    return $id>0 && sepayQrTestCode($id)==='VENE'.$match[1] ? $id : null;
}
