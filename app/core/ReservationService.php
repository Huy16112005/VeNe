<?php
declare(strict_types=1);
/**
 * Fifteen-minute reservation expiry for SePay Sandbox.
 *
 * Never release inventory merely because the timer elapsed. First cancel the
 * remote SePay checkout; a confirmed cancellation is the sole permission to
 * mark the local order DA_HUY. Network errors, 404, unknown responses and
 * captured payments leave the reservation untouched for reconciliation.
 */
require_once __DIR__.'/SepayService.php';

const VENE_RESERVATION_SECONDS = 900;

function reservationDeadline(string $createdAt): int {
    return strtotime($createdAt) + VENE_RESERVATION_SECONDS;
}
function reservationExpired(string $createdAt, ?int $now=null): bool {
    return ($now??time()) >= reservationDeadline($createdAt);
}

/** Return: 'canceled', 'paid', 'active', or 'reconcile'. */
function reservationExpireInvoice(int $invoiceId): string {
    if($invoiceId<1)return 'reconcile';
    $pdo=db();
    $pdo->beginTransaction();
    try {
        // Serialize against IPN's FOR UPDATE on this exact row.
        $stmt=$pdo->prepare('SELECT MaHoaDon,NgayLap,TrangThaiThanhToan,ThanhToanBatDauLuc FROM hoadon WHERE MaHoaDon=? FOR UPDATE');
        $stmt->execute([$invoiceId]);
        $order=$stmt->fetch();
        if(!$order){$pdo->commit();return 'reconcile';}
        if($order['TrangThaiThanhToan']==='DA_THANH_TOAN'){$pdo->commit();return 'paid';}
        if($order['TrangThaiThanhToan']==='DA_HUY'){$pdo->commit();return 'canceled';}
        if(!reservationExpired((string)$order['NgayLap'])){$pdo->commit();return 'active';}

        if($order['ThanhToanBatDauLuc']===null){
            // No checkout form was ever issued, so SePay cannot have a signed
            // payment initiated through this version of the application.
            $update=$pdo->prepare("UPDATE hoadon SET TrangThaiThanhToan='DA_HUY'
                WHERE MaHoaDon=? AND TrangThaiThanhToan='CHO_THANH_TOAN'");
            $update->execute([$invoiceId]);
            $pdo->commit();
            return 'canceled';
        }

        // Live QR represents REAL money in flight. Never call the Sandbox
        // cancellation endpoint or release its tickets on the timer alone.
        // Keep compatibility with old Test Mode databases before migration 009.
        try {
            $channelQuery=$pdo->prepare('SELECT KenhThanhToan FROM hoadon WHERE MaHoaDon=?');
            $channelQuery->execute([$invoiceId]);
            if($channelQuery->fetchColumn()==='SEPAY_QR_LIVE'){
                $pdo->commit();
                return 'reconcile';
            }
        } catch(PDOException $ex){
            // The column is introduced by migration 009. Before it is installed,
            // Live QR cannot be issued, and older Sandbox orders still work.
            if($ex->getCode()!=='42S22')throw $ex;
        }
        $cfg=sepayConfig();
        if(!$cfg || !function_exists('curl_init')){
            $pdo->commit();return 'reconcile';
        }
        $request=json_encode(['order_invoice_number'=>sepayInvoice($invoiceId)],JSON_THROW_ON_ERROR);
        // The hostname is fixed; never accept a configurable arbitrary API host.
        $ch=curl_init('https://pgapi-sandbox.sepay.vn/v1/order/cancel');
        if($ch===false){$pdo->commit();return 'reconcile';}
        curl_setopt_array($ch,[
            CURLOPT_POST=>true,
            CURLOPT_POSTFIELDS=>$request,
            CURLOPT_HTTPHEADER=>[
                'Authorization: Basic '.base64_encode((string)$cfg['merchant_id'].':'.(string)$cfg['secret_key']),
                'Content-Type: application/json',
                'Accept: application/json'
            ],
            CURLOPT_RETURNTRANSFER=>true,
            CURLOPT_CONNECTTIMEOUT=>3,
            CURLOPT_TIMEOUT=>8,
            CURLOPT_FOLLOWLOCATION=>false,
            CURLOPT_SSL_VERIFYPEER=>true,
            CURLOPT_SSL_VERIFYHOST=>2
        ]);
        $response=curl_exec($ch);
        $status=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);
        curl_close($ch);
        if($response===false || $status!==200){
            // Unknown outcome: keep the hold, do not risk selling an already-paid ticket.
            $pdo->commit();return 'reconcile';
        }

        $payload=json_decode((string)$response,true);
        // SePay documents this exact 200 response for a completed cancellation.
        // Do not release inventory merely because the server returned any message.
        if(!is_array($payload) || ($payload['message']??null)!=='Đã hủy đơn hàng thành công'){
            $pdo->commit();return 'reconcile';
        }
        $update=$pdo->prepare("UPDATE hoadon SET TrangThaiThanhToan='DA_HUY'
            WHERE MaHoaDon=? AND TrangThaiThanhToan='CHO_THANH_TOAN'");
        $update->execute([$invoiceId]);
        $pdo->commit();
        return 'canceled';
    }catch(Throwable $error){
        if($pdo->inTransaction())$pdo->rollBack();
        error_log('VéNè reservation expiry: '.$error->getMessage());
        return 'reconcile';
    }
}

/**
 * Mark an invoice before a signed SePay form can be shown to the browser.
 * Taking the same invoice lock as expiry/IPN prevents stale checkout forms
 * being generated concurrently with a confirmed cancellation.
 */
function reservationMarkCheckout(int $invoiceId): bool {
    if($invoiceId<1)return false;
    $pdo=db();$pdo->beginTransaction();
    try{
        $s=$pdo->prepare('SELECT NgayLap,TrangThaiThanhToan FROM hoadon WHERE MaHoaDon=? FOR UPDATE');
        $s->execute([$invoiceId]);$order=$s->fetch();
        if(!$order || $order['TrangThaiThanhToan']!=='CHO_THANH_TOAN'
            || reservationExpired((string)$order['NgayLap'])){
            $pdo->commit();return false;
        }
        $u=$pdo->prepare('UPDATE hoadon SET ThanhToanBatDauLuc=COALESCE(ThanhToanBatDauLuc,NOW()) WHERE MaHoaDon=?');
        $u->execute([$invoiceId]);$pdo->commit();return true;
    }catch(Throwable $error){
        if($pdo->inTransaction())$pdo->rollBack();
        error_log('VéNè checkout reservation: '.$error->getMessage());
        return false;
    }
}

/**
 * Opportunistic expiry on requests; also used by the optional scheduled CLI.
 * Query and cancel sequentially, with a cap to avoid long page loads.
 */
function reservationExpireBatch(int $limit=3,?int $eventId=null,?int $participantId=null): array {
    $limit=max(1,min(50,$limit));
    $where="h.TrangThaiThanhToan='CHO_THANH_TOAN'
        AND h.NgayLap<=DATE_SUB(NOW(), INTERVAL 15 MINUTE)";
    $args=[];
    $registrationWhere='d.MaHoaDon=h.MaHoaDon';
    if($eventId!==null){$registrationWhere.=' AND d.MaSuKien=?';$args[]=$eventId;}
    if($participantId!==null){$registrationWhere.=' AND d.MaNguoiThamGia=?';$args[]=$participantId;}
    // Prefer invoices never sent to checkout, which can safely be released.
    // Correlated EXISTS avoids DISTINCT + ORDER BY issues on MySQL/MariaDB.
    $stmt=db()->prepare("SELECT h.MaHoaDon FROM hoadon h
        WHERE ".$where." AND EXISTS (SELECT 1 FROM dangky d WHERE ".$registrationWhere.")
        ORDER BY (h.ThanhToanBatDauLuc IS NOT NULL),h.MaHoaDon DESC LIMIT ".$limit);
    $stmt->execute($args);
    $results=[];
    foreach($stmt->fetchAll(PDO::FETCH_COLUMN) as $id){
        $results[(int)$id]=reservationExpireInvoice((int)$id);
    }
    return $results;
}
