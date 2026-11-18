<?php
declare(strict_types=1);
/**
 * Fifteen-minute reservation expiry for SePay Sandbox.
 *
 * Never release inventory merely because the timer elapsed. First cancel the
 * remote SePay checkout if it has started. Expired unpaid orders are removed
 * from local storage only when no checkout was issued or cancellation was
 * confirmed by SePay. Unknown outcomes remain internally for reconciliation.
 */
require_once __DIR__.'/SepayService.php';

const VENE_RESERVATION_SECONDS = 900;

function reservationDeadline(string $createdAt): int {
    return strtotime($createdAt) + VENE_RESERVATION_SECONDS;
}
function reservationExpired(string $createdAt, ?int $now=null): bool {
    return ($now??time()) >= reservationDeadline($createdAt);
}

/**
 * Delete an unpaid order and its tickets inside an existing invoice-row lock.
 * Only call after verifying there was NO remote checkout or after SePay has
 * confirmed cancellation. The helper never deletes a recorded payment.
 */
function reservationDeleteUnpaidLocked(PDO $pdo, array $order): bool {
    if(!in_array((string)$order['TrangThaiThanhToan'],['CHO_THANH_TOAN','DA_HUY'],true)
        || $order['MaGiaoDich']!==null || $order['ThoiGianThanhToan']!==null){
        return false;
    }
    $invoiceId=(int)$order['MaHoaDon'];
    $stmt=$pdo->prepare('SELECT MaVe FROM dangky WHERE MaHoaDon=? FOR UPDATE');
    $stmt->execute([$invoiceId]);
    $ticketIds=array_map('intval',$stmt->fetchAll(PDO::FETCH_COLUMN));

    // Registration rows reference tickets, so delete registrations first.
    $deleteRegistrations=$pdo->prepare('DELETE FROM dangky WHERE MaHoaDon=?');
    $deleteRegistrations->execute([$invoiceId]);
    $deleteTicket=$pdo->prepare('DELETE FROM ve WHERE MaVe=?');
    foreach($ticketIds as $ticketId)$deleteTicket->execute([$ticketId]);

    $deleteInvoice=$pdo->prepare("DELETE FROM hoadon WHERE MaHoaDon=?
        AND TrangThaiThanhToan IN ('CHO_THANH_TOAN','DA_HUY')
        AND MaGiaoDich IS NULL AND ThoiGianThanhToan IS NULL");
    $deleteInvoice->execute([$invoiceId]);
    if($deleteInvoice->rowCount()!==1)throw new RuntimeException('Unable to remove unpaid invoice safely.');
    return true;
}

/** Return: 'canceled' (removed), 'paid', 'active', or 'reconcile'. */
function reservationExpireInvoice(int $invoiceId): string {
    if($invoiceId<1)return 'reconcile';
    $pdo=db();
    $pdo->beginTransaction();
    try {
        // Serialize against IPN's FOR UPDATE on this exact row.
        $stmt=$pdo->prepare('SELECT MaHoaDon,NgayLap,TrangThaiThanhToan,ThanhToanBatDauLuc,MaGiaoDich,ThoiGianThanhToan FROM hoadon WHERE MaHoaDon=? FOR UPDATE');
        $stmt->execute([$invoiceId]);
        $order=$stmt->fetch();
        if(!$order){$pdo->commit();return 'reconcile';}
        if($order['TrangThaiThanhToan']==='DA_THANH_TOAN'){$pdo->commit();return 'paid';}
        if($order['TrangThaiThanhToan']==='DA_HUY'){
            // Remove legacy canceled test orders with no recorded payment.
            if(!reservationDeleteUnpaidLocked($pdo,$order)){$pdo->commit();return 'reconcile';}
            $pdo->commit();return 'canceled';
        }
        if(!reservationExpired((string)$order['NgayLap'])){$pdo->commit();return 'active';}

        if($order['ThanhToanBatDauLuc']===null){
            // Never presented SePay checkout: safe to remove the whole draft.
            if(!reservationDeleteUnpaidLocked($pdo,$order)){$pdo->commit();return 'reconcile';}
            $pdo->commit();
            return 'canceled';
        }

        // A recorded payment or ambiguous local state must not be deleted.
        if($order['MaGiaoDich']!==null || $order['ThoiGianThanhToan']!==null){
            $pdo->commit();return 'reconcile';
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
        // SePay confirmed cancellation: local unpaid invoice and its ticket
        // records can now be discarded without consuming available capacity.
        if(!reservationDeleteUnpaidLocked($pdo,$order)){$pdo->commit();return 'reconcile';}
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

/**
 * Purge previously canceled unpaid invoices (e.g. test data made under older
 * versions) without touching completed payments or pending reconciliation.
 */
function reservationPurgeCanceledBatch(int $limit=50,?int $participantId=null): int {
    $limit=max(1,min(50,$limit));
    $args=[];
    $extra='';
    if($participantId!==null){
        $extra=' AND EXISTS (SELECT 1 FROM dangky d
            WHERE d.MaHoaDon=h.MaHoaDon AND d.MaNguoiThamGia=?)';
        $args[]=$participantId;
    }
    $stmt=db()->prepare("SELECT h.MaHoaDon FROM hoadon h
        WHERE h.TrangThaiThanhToan='DA_HUY'
          AND h.MaGiaoDich IS NULL AND h.ThoiGianThanhToan IS NULL"
        .$extra." ORDER BY h.MaHoaDon ASC LIMIT ".$limit);
    $stmt->execute($args);
    $purged=0;
    foreach($stmt->fetchAll(PDO::FETCH_COLUMN) as $invoiceId){
        if(reservationExpireInvoice((int)$invoiceId)==='canceled')$purged++;
    }
    return $purged;
}
