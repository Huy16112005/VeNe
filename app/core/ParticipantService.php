<?php
declare(strict_types=1);

/** NTG shared domain logic. Does not alter organizer or global Auth code. */
require_once __DIR__ . '/bootstrap.php';

function ntgMoney(float $amount): string {
    return number_format($amount, 0, ',', '.') . 'đ';
}
function ntgPerson(): ?array {
    // account_id is authoritative for the unified login. Only fall back to the
    // legacy NTG session when no unified account is present.
    $accountId=(int)($_SESSION['account_id']??0);
    $legacyId=(int)($_SESSION['ntg_account_id']??0);
    if($accountId<=0)$accountId=$legacyId;
    if($accountId<=0)return null;
    $q=db()->prepare("SELECT n.*, a.TenDangNhap FROM nguoithamgia n
       JOIN taikhoandangnhap a ON a.MaTaiKhoan=n.MaTaiKhoan
       WHERE n.MaTaiKhoan=? AND a.VaiTro='NGUOI_THAM_GIA'");
    $q->execute([$accountId]);
    $person=$q->fetch() ?: null;
    if(!$person){
        unset($_SESSION['ntg_account_id']);
        return null;
    }
    $_SESSION['account_id']=$accountId;
    $_SESSION['ntg_account_id']=$accountId;
    return $person;
}
function ntgLoginRequired(): array {
    $me = ntgPerson();
    if (!$me) { redirect('ntg/dang-nhap.php'); }
    return $me;
}
function ntgEvent(int $id): ?array {
    if ($id < 1) return null;
    $stmt = db()->prepare("SELECT s.*, l.TenLoaiSuKien, b.TenBanToChuc, b.GioiThieu AS GioiThieuBanToChuc FROM sukien s
      JOIN loaisukien l ON l.MaLoaiSuKien=s.MaLoaiSuKien
      JOIN bantochuc b ON b.MaBanToChuc=s.MaBanToChuc
      WHERE s.MaSuKien=? AND s.DaDang=1");
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}
function ntgTicketTypes(int $id): array {
    $s = db()->prepare("SELECT l.*, (SELECT COUNT(*) FROM ve v
      JOIN dangky d ON d.MaVe=v.MaVe
      JOIN hoadon h ON h.MaHoaDon=d.MaHoaDon
      WHERE v.MaLoaiVe=l.MaLoaiVe AND h.TrangThaiThanhToan<>'DA_HUY') AS Issued
      FROM loaive l WHERE l.MaSuKien=? ORDER BY l.GiaVe DESC,l.MaLoaiVe");
    $s->execute([$id]);
    return $s->fetchAll();
}
function ntgImageUrl(?string $path): ?string {
    $path = trim(str_replace('\\', '/', (string)$path));
    if ($path === '' || str_contains($path, '..') || preg_match('~^(https?:|data:|//)~i', $path)) return null;
    $path = ltrim($path, '/');
    if (str_starts_with($path, 'public/')) $path = substr($path, 7);
    if (!str_starts_with($path, 'assets/images/')) return null;
    return is_file(dirname(__DIR__, 2) . '/public/' . $path) ? url($path) : null;
}
function ntgCreateOrder(int $eventId, array $requested, array $person): int {
    if (!$requested) throw new DomainException('Vui lòng chọn ít nhất một vé.');
    // Attempt verified cancellation of old reservations before checking stock.
    require_once __DIR__.'/ReservationService.php';
    reservationExpireBatch(3,$eventId);
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $st = $pdo->prepare("SELECT MaSuKien,TenSuKien,ThoiGianBatDau,ThoiGianKetThuc,DaDang,CoMienPhi,SoVeToiDa
            FROM sukien WHERE MaSuKien=? FOR UPDATE");
        $st->execute([$eventId]); $event=$st->fetch();
        if (!$event || !(int)$event['DaDang'] || strtotime($event['ThoiGianBatDau']) <= time()) {
            throw new DomainException('Sự kiện đã đóng đặt vé hoặc không còn công khai.');
        }
        $stmt = $pdo->prepare('SELECT * FROM loaive WHERE MaSuKien=? ORDER BY MaLoaiVe FOR UPDATE');
        $stmt->execute([$eventId]); $types=$stmt->fetchAll();
        $byId=[];foreach($types as $row)$byId[(int)$row['MaLoaiVe']]=$row;
        // Serialize orders for the same event through the locked sukien row above.
        // Only ACTIVE pending invoices block a second checkout. Expired invoices
        // still keep their own stock until safely reconciled, but must not trap this
        // participant in an unpayable invoice forever.
        $pendingStmt=$pdo->prepare("SELECT h.MaHoaDon FROM hoadon h
            JOIN dangky d ON d.MaHoaDon=h.MaHoaDon
            WHERE d.MaNguoiThamGia=? AND d.MaSuKien=?
              AND h.TrangThaiThanhToan='CHO_THANH_TOAN'
              AND h.NgayLap > DATE_SUB(NOW(), INTERVAL 15 MINUTE)
            GROUP BY h.MaHoaDon ORDER BY h.MaHoaDon DESC LIMIT 1");
        $pendingStmt->execute([(int)$person['MaNguoiThamGia'],$eventId]);
        $pendingId=(int)($pendingStmt->fetchColumn() ?: 0);
        if($pendingId>0){
            // A retry with the identical selection resumes the existing invoice,
            // rather than charging the user twice or reserving more tickets.
            $oldStmt=$pdo->prepare('SELECT v.MaLoaiVe,COUNT(*) AS SoVe
                FROM dangky d JOIN ve v ON v.MaVe=d.MaVe
                WHERE d.MaHoaDon=? AND d.MaNguoiThamGia=? AND d.MaSuKien=?
                GROUP BY v.MaLoaiVe');
            $oldStmt->execute([$pendingId,(int)$person['MaNguoiThamGia'],$eventId]);
            $old=[];
            foreach($oldStmt->fetchAll() as $line) $old[(int)$line['MaLoaiVe']]=(int)$line['SoVe'];
            $wanted=[];
            foreach($requested as $typeId=>$count){
                if(!ctype_digit((string)$typeId) || !ctype_digit((string)$count)
                    || (int)$count<0 || (int)$count>10 || !isset($byId[(int)$typeId]))
                    throw new DomainException('Lựa chọn vé không hợp lệ.');
                if((int)$count>0) $wanted[(int)$typeId]=(int)$count;
            }
            ksort($old);ksort($wanted);
            if($old!==$wanted)
                throw new DomainException('Bạn đang có đơn VENE-'.str_pad((string)$pendingId,6,'0',STR_PAD_LEFT).
                    ' chờ thanh toán cho sự kiện này. Vào Lịch sử đặt vé để hoàn tất đơn trước.');
            $pdo->commit();
            return $pendingId;
        }
        $counts = $pdo->prepare("SELECT v.MaLoaiVe,COUNT(*) FROM ve v
            JOIN dangky d ON d.MaVe=v.MaVe JOIN hoadon h ON h.MaHoaDon=d.MaHoaDon
            WHERE v.MaSuKien=? AND h.TrangThaiThanhToan<>'DA_HUY' GROUP BY v.MaLoaiVe");
        $counts->execute([$eventId]); $issued=$counts->fetchAll(PDO::FETCH_KEY_PAIR);
        $totalCount = array_sum(array_map('intval',$issued));
        $orderLines=[];$total=0.0;$qty=0;
        foreach ($requested as $id=>$count) {
            if (!ctype_digit((string)$id) || !ctype_digit((string)$count) || (int)$count < 0 || (int)$count > 10) {
                throw new DomainException('Số lượng vé không hợp lệ (tối đa 10 vé mỗi loại).');
            }
            $id=(int)$id;$count=(int)$count;
            if ($count===0) continue;
            if (!isset($byId[$id])) throw new DomainException('Loại vé không hợp lệ.');
            $remaining=(int)$byId[$id]['SoLuongVe']-(int)($issued[$id]??0);
            if ($count>$remaining) throw new DomainException('Loại vé '.$byId[$id]['TenLoaiVe'].' không còn đủ vé.');
            $orderLines[]=['type'=>$byId[$id],'count'=>$count];
            $qty+=$count;$total+=((float)$byId[$id]['GiaVe'])*$count;
        }
        if ($qty<1 || $qty>10) throw new DomainException('Một đơn được đặt từ 1 đến 10 vé.');
        if ($event['SoVeToiDa'] !== null && $totalCount+$qty>(int)$event['SoVeToiDa']) throw new DomainException('Sự kiện đã hết sức chứa.');
        $settled=$total<=0.0;
        $inv=$pdo->prepare('INSERT INTO hoadon (TongTien,TrangThaiThanhToan,NgayLap) VALUES (?,?,NOW())');
        $inv->execute([$total,$settled?'DA_THANH_TOAN':'CHO_THANH_TOAN']);
        $orderId=(int)$pdo->lastInsertId();
        $ticketStmt=$pdo->prepare('INSERT INTO ve (TenVe,MaLoaiVe,MaSuKien,MaQR,TrangThaiCheckin) VALUES (?,?,?,NULL,0)');
        $codeStmt=$pdo->prepare('UPDATE ve SET MaQR=? WHERE MaVe=?');
        $registration=$pdo->prepare('INSERT INTO dangky (MaNguoiThamGia,MaSuKien,MaVe,MaHoaDon) VALUES (?,?,?,?)');
        foreach($orderLines as $line)for($i=0;$i<$line['count'];$i++){
            $ticketStmt->execute([$line['type']['TenLoaiVe'],$line['type']['MaLoaiVe'],$eventId]);
            $ticketId=(int)$pdo->lastInsertId();
            $code='VENE-VE-'.str_pad((string)$ticketId,3,'0',STR_PAD_LEFT);
            $codeStmt->execute([$code,$ticketId]);
            $registration->execute([(int)$person['MaNguoiThamGia'],$eventId,$ticketId,$orderId]);
        }
        $pdo->commit();
        return $orderId;
    }catch(Throwable $ex){if($pdo->inTransaction())$pdo->rollBack();throw $ex;}
}
function ntgOrder(int $id, array $person): ?array {
    if($id<1)return null;
    $s=db()->prepare("SELECT h.MaHoaDon,
         MAX(h.TongTien) AS TongTien,
         MAX(h.TrangThaiThanhToan) AS TrangThaiThanhToan,
         MAX(h.NgayLap) AS NgayLap,
         MAX(h.MaGiaoDich) AS MaGiaoDich,
         MAX(h.ThoiGianThanhToan) AS ThoiGianThanhToan,
         MIN(s.TenSuKien) AS TenSuKien,
         MIN(s.ThoiGianBatDau) AS ThoiGianBatDau, MIN(s.ThoiGianKetThuc) AS ThoiGianKetThuc,
         MIN(s.DiaDiemToChuc) AS DiaDiemToChuc, MIN(s.CoMienPhi) AS CoMienPhi,
         MIN(b.TenBanToChuc) AS TenBanToChuc, MIN(s.MaSuKien) AS MaSuKien,
         COUNT(*) AS SoLuong
      FROM hoadon h JOIN dangky d ON d.MaHoaDon=h.MaHoaDon
      JOIN sukien s ON s.MaSuKien=d.MaSuKien
      JOIN bantochuc b ON b.MaBanToChuc=s.MaBanToChuc
      WHERE h.MaHoaDon=? AND d.MaNguoiThamGia=?
      GROUP BY h.MaHoaDon");
    $s->execute([$id,(int)$person['MaNguoiThamGia']]);
    return $s->fetch() ?: null;
}
function ntgOrderTickets(int $id, array $person): array {
    $s=db()->prepare("SELECT v.*,l.TenLoaiVe,l.GiaVe,s.TenSuKien,s.ThoiGianBatDau,
     s.DiaDiemToChuc,s.CoMienPhi,h.TrangThaiThanhToan,h.MaHoaDon
     FROM dangky d JOIN ve v ON v.MaVe=d.MaVe
     JOIN loaive l ON l.MaLoaiVe=v.MaLoaiVe
     JOIN sukien s ON s.MaSuKien=d.MaSuKien
     JOIN hoadon h ON h.MaHoaDon=d.MaHoaDon
     WHERE d.MaHoaDon=? AND d.MaNguoiThamGia=? ORDER BY v.MaVe");
    $s->execute([$id,(int)$person['MaNguoiThamGia']]);return $s->fetchAll();
}
function ntgVnpConfig(): ?array {
    $file=dirname(__DIR__).'/config/local.php';
    $c=is_file($file)?require $file:[];
    $v=$c['vnpay']??[];
    if(empty($v['tmn_code']) || empty($v['hash_secret']))return null;
    return $v;
}
function ntgVnpSign(array $fields,string $secret): string {
    unset($fields['vnp_SecureHash'],$fields['vnp_SecureHashType']);
    ksort($fields,SORT_STRING);
    $pairs=[];foreach($fields as $key=>$value)if($value!=='' && $value!==null)$pairs[]=urlencode((string)$key).'='.urlencode((string)$value);
    return hash_hmac('sha512',implode('&',$pairs),$secret);
}
function ntgVnpVerify(array $query, array $config): bool {
    $given=(string)($query['vnp_SecureHash']??'');
    return preg_match('/^[a-f0-9]{128}$/i',$given)===1 && hash_equals(strtolower(ntgVnpSign($query,$config['hash_secret'])),strtolower($given));
}
