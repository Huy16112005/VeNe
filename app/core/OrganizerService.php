<?php
declare(strict_types=1);

final class FormValidationException extends DomainException
{
    private array $fieldErrors;
    public function __construct(string $field, string $message) {
        parent::__construct($message); $this->fieldErrors=[$field=>$message];
    }
    public function errors(): array { return $this->fieldErrors; }
}

final class OrganizerService
{
    private PDO $db;
    private int $owner;
    private $clock;
    public function __construct(PDO $db, int $owner, ?callable $clock = null) {
        $this->db = $db; $this->owner = $owner;
        $this->clock = $clock ?? fn() => new DateTimeImmutable('now');
    }
    private function query(string $sql, array $params = []): PDOStatement {
        $stmt = $this->db->prepare($sql); $stmt->execute($params); return $stmt;
    }
    private function lock(): string { return $this->db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql' ? ' FOR UPDATE' : ''; }
    private function transaction(callable $work) {
        $this->db->beginTransaction();
        try { $result = $work(); $this->db->commit(); return $result; }
        catch (Throwable $e) { if ($this->db->inTransaction()) $this->db->rollBack(); throw $e; }
    }
    public static function status(array $event, ?DateTimeImmutable $now = null): int {
        $now = $now ?? new DateTimeImmutable();
        if ($now >= new DateTimeImmutable($event['ThoiGianKetThuc'])) return 2;
        return $now >= new DateTimeImmutable($event['ThoiGianBatDau']) ? 1 : 0;
    }
    public static function statusLabel(int $status): string { return ['Sắp diễn ra', 'Đang diễn ra', 'Đã kết thúc'][$status] ?? ''; }
    public static function startWindow(?DateTimeImmutable $now = null): array {
        $today=($now ?? new DateTimeImmutable())->setTimezone(new DateTimeZone('Asia/Ho_Chi_Minh'))->setTime(0,0);
        return ['min'=>$today->modify('+3 days'),'max'=>$today->modify('+180 days')->setTime(23,59,59)];
    }
    public static function deletionReason(array $event, int $registrations, ?DateTimeImmutable $now = null): ?string {
        $now = $now ?? new DateTimeImmutable();
        if ((int)$event['DaDang'] === 1) return 'Sự kiện đã công khai không được xóa.';
        if ((int)$event['TrangThaiSuKien'] > 0 || new DateTimeImmutable($event['ThoiGianBatDau']) <= $now) return 'Sự kiện đã hoặc đang diễn ra không được xóa.';
        if ($registrations > 0) return 'Sự kiện đã có người đăng ký, không thể xóa.';
        if ((new DateTimeImmutable($event['ThoiGianBatDau']))->getTimestamp() - $now->getTimestamp() < 3 * 86400) return 'Chỉ được xóa khi còn ít nhất 72 giờ trước thời gian bắt đầu.';
        return null;
    }
    public function event(int $id, bool $lock = false): array {
        $event = $this->query('SELECT s.*, l.TenLoaiSuKien FROM sukien s JOIN loaisukien l ON l.MaLoaiSuKien=s.MaLoaiSuKien WHERE s.MaSuKien=? AND s.MaBanToChuc=?' . ($lock ? $this->lock() : ''), [$id, $this->owner])->fetch();
        if (!$event) throw new DomainException('Không tìm thấy sự kiện hoặc bạn không có quyền truy cập.');
        return $event;
    }
    public function categories(): array { return $this->query('SELECT * FROM loaisukien ORDER BY TenLoaiSuKien')->fetchAll(); }
    public function events(array $filters = []): array {
        $rows = $this->query('SELECT s.*, l.TenLoaiSuKien, (SELECT COUNT(*) FROM dangky d JOIN hoadon h ON h.MaHoaDon=d.MaHoaDon WHERE d.MaSuKien=s.MaSuKien AND h.TrangThaiThanhToan<>\'DA_HUY\') AS SoDangKy, (SELECT COUNT(DISTINCT d.MaNguoiThamGia) FROM dangky d JOIN hoadon h ON h.MaHoaDon=d.MaHoaDon WHERE d.MaSuKien=s.MaSuKien AND h.TrangThaiThanhToan<>\'DA_HUY\') AS SoNguoi FROM sukien s JOIN loaisukien l ON l.MaLoaiSuKien=s.MaLoaiSuKien WHERE s.MaBanToChuc=? ORDER BY s.ThoiGianBatDau DESC, s.MaSuKien DESC', [$this->owner])->fetchAll();
        $now = ($this->clock)();
        return array_values(array_filter(array_map(function ($r) use ($now) {
            $r['status'] = self::status($r, $now);
            $r['delete_reason'] = self::deletionReason($r, (int)$r['SoDangKy'], $now);
            return $r;
        }, $rows), function ($r) use ($filters) {
            if (isset($filters['q']) && $filters['q'] !== '' && mb_stripos($r['TenSuKien'], trim($filters['q'])) === false) return false;
            if (isset($filters['status']) && $filters['status'] !== '' && (string)$r['status'] !== (string)$filters['status']) return false;
            if (isset($filters['published']) && $filters['published'] !== '' && (string)$r['DaDang'] !== (string)$filters['published']) return false;
            if (!empty($filters['year']) && (int)substr($r['ThoiGianBatDau'], 0, 4) !== (int)$filters['year']) return false;
            if (!empty($filters['month']) && (int)substr($r['ThoiGianBatDau'], 5, 2) !== (int)$filters['month']) return false;
            return true;
        }));
    }
    private function text(array $data, string $key, int $max, bool $required = true): string {
        $value = trim((string)($data[$key] ?? ''));
        $labels=['TenSuKien'=>'tên sự kiện','NoiDungMoTa'=>'mô tả sự kiện','DiaDiemToChuc'=>'địa điểm','TenLoaiVe'=>'tên loại vé','MoTa'=>'mô tả loại vé'];
        if ($required && $value==='') throw new FormValidationException($key,'Vui lòng nhập '.($labels[$key]??'thông tin bắt buộc').'.');
        if (mb_strlen($value)>$max) throw new FormValidationException($key,'Thông tin ' . ($labels[$key]??'đã nhập') . ' không hợp lệ (tối đa ' . $max . ' ký tự).');
        return $value;
    }
    private function positive($value, string $name, string $field): int {
        if ((string)$value==='') throw new FormValidationException($field,'Vui lòng nhập '.mb_strtolower($name).'.');
        if (filter_var($value, FILTER_VALIDATE_INT) === false || (int)$value < 1 || (int)$value > 1000000) throw new FormValidationException($field,$name . ' phải là số nguyên từ 1 đến 1.000.000.');
        return (int)$value;
    }
    private function date(string $value, string $field): DateTimeImmutable {
        if (trim($value)==='') throw new FormValidationException($field,'Vui lòng chọn '.($field==='ThoiGianBatDau'?'thời gian bắt đầu.':'thời gian kết thúc.'));
        $date = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $value);
        if (!$date || $date->format('Y-m-d\TH:i') !== $value) throw new FormValidationException($field,'Ngày và giờ không hợp lệ.');
        return $date;
    }
    public function saveEvent(array $data, ?int $id = null, array $images = []): int {
        $name = $this->text($data, 'TenSuKien', 200);
        $description = $this->text($data, 'NoiDungMoTa', 30000);
        $venue = $this->text($data, 'DiaDiemToChuc', 255);
        $start = $this->date((string)($data['ThoiGianBatDau'] ?? ''),'ThoiGianBatDau');
        $end = $this->date((string)($data['ThoiGianKetThuc'] ?? ''),'ThoiGianKetThuc');
        $capacity = $this->positive($data['SoVeToiDa'] ?? '', 'Số người tối đa','SoVeToiDa');
        $category = (int)($data['MaLoaiSuKien'] ?? 0);
        if (!$this->query('SELECT MaLoaiSuKien FROM loaisukien WHERE MaLoaiSuKien=?', [$category])->fetch()) throw new FormValidationException('MaLoaiSuKien','Vui lòng chọn loại sự kiện hợp lệ.');
        if (!in_array((string)($data['CoMienPhi'] ?? ''), ['0','1'], true)) throw new DomainException('Vui lòng chọn hình thức vé.');
        $free = (int)$data['CoMienPhi'];
        return $this->transaction(function () use ($data, $id, $name, $description, $venue, $start, $end, $capacity, $category, $free, $images) {
            $now = ($this->clock)();
            $started=false;
            if ($id) {
                $old = $this->event($id, true);
                $oldStart=new DateTimeImmutable($old['ThoiGianBatDau']);$oldEnd=new DateTimeImmutable($old['ThoiGianKetThuc']);
                // datetime-local uses minutes; retain existing seconds when the user did not change that minute.
                if ($start->format('Y-m-d\TH:i')===$oldStart->format('Y-m-d\TH:i')) $start=$oldStart;
                if ($end->format('Y-m-d\TH:i')===$oldEnd->format('Y-m-d\TH:i')) $end=$oldEnd;
                $started = $oldStart <= $now || (int)$old['TrangThaiSuKien'] > 0;
                if ($started && ($start!=$oldStart || $end!=$oldEnd)) throw new FormValidationException($start!=$oldStart?'ThoiGianBatDau':'ThoiGianKetThuc','Không thể đổi lịch của sự kiện đã hoặc đang diễn ra.');
                $issued = (int)$this->query("SELECT COUNT(*) FROM ve v JOIN dangky d ON d.MaVe=v.MaVe JOIN hoadon h ON h.MaHoaDon=d.MaHoaDon WHERE v.MaSuKien=? AND h.TrangThaiThanhToan<>'DA_HUY'", [$id])->fetchColumn();
                $ticketCapacity = (int)$this->query('SELECT COALESCE(SUM(SoLuongVe),0) FROM loaive WHERE MaSuKien=?', [$id])->fetchColumn();
                if ($capacity < max($issued, $ticketCapacity)) throw new DomainException('Sức chứa không được nhỏ hơn tổng số lượng loại vé hoặc vé đã phát hành.');
                if ($free !== (int)$old['CoMienPhi'] && $issued) throw new DomainException('Không thể đổi hình thức miễn phí/có phí khi đã phát hành vé.');
                if ((int)$old['DaDang'] && $free !== (int)$old['CoMienPhi'])
                    throw new DomainException('Sự kiện đã công khai, không thể thay đổi hình thức vé.');
            }
            if ($end <= $start) throw new FormValidationException('ThoiGianKetThuc','Thời gian kết thúc phải lớn hơn thời gian bắt đầu.');
            if (!$started) {
                $window=self::startWindow($now);
                if ($start<$window['min'] || $start>$window['max']) throw new FormValidationException('ThoiGianBatDau','Ngày tổ chức phải từ '.$window['min']->format('d/m/Y').' đến '.$window['max']->format('d/m/Y').' (cách ngày hiện tại từ 3 đến 180 ngày).');
            }
            $status = self::status(['ThoiGianBatDau'=>$start->format('Y-m-d H:i:s'), 'ThoiGianKetThuc'=>$end->format('Y-m-d H:i:s')], $now);
            $values = [$name, $description, $start->format('Y-m-d H:i:s'), $end->format('Y-m-d H:i:s'), $capacity, $free, $venue, $status, $category];
            $poster = $images['poster'] ?? null;
            $seatmap = $images['seatmap'] ?? null;
            if ($id) {
                $this->query('UPDATE sukien SET TenSuKien=?,NoiDungMoTa=?,ThoiGianBatDau=?,ThoiGianKetThuc=?,SoVeToiDa=?,CoMienPhi=?,DiaDiemToChuc=?,TrangThaiSuKien=?,MaLoaiSuKien=?,AnhSuKien=COALESCE(?,AnhSuKien),AnhSoDoChonNgoi=COALESCE(?,AnhSoDoChonNgoi) WHERE MaSuKien=? AND MaBanToChuc=?', array_merge($values,[$poster,$seatmap,$id,$this->owner]));
            } else {
                $this->query('INSERT INTO sukien (TenSuKien,NoiDungMoTa,ThoiGianBatDau,ThoiGianKetThuc,SoVeToiDa,CoMienPhi,DiaDiemToChuc,TrangThaiSuKien,MaLoaiSuKien,MaBanToChuc,AnhSuKien,AnhSoDoChonNgoi,DaDang) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,0)', array_merge($values,[$this->owner,$poster,$seatmap]));
                $id = (int)$this->db->lastInsertId();
                $types = $free ? [['TenLoaiVe'=>'Vé miễn phí','GiaVe'=>'0','SoLuongVe'=>$data['free_quantity'] ?? '','MoTa'=>'']] : ($data['types'] ?? []);
                if (!$types || count($types) > 30) throw new DomainException('Cần từ 1 đến 30 loại vé cho sự kiện.');
                foreach ($types as $index=>$type) {
                    try { $this->writeTicketType($id, $type); }
                    catch(FormValidationException $error) {
                        $field=array_key_first($error->errors());
                        throw new FormValidationException($free?'free_quantity':'types['.$index.']['.$field.']',$error->getMessage());
                    }
                }
            }
            if ($id && isset($old) && !(int)$old['DaDang']) {
                $this->syncDraftTicketTypes($id, $data, $free, $capacity);
            }
            // Chỉ thông báo khi BTC thực sự thay đổi dữ liệu của sự kiện đã công khai.
            // Thông báo và cập nhật sự kiện được commit cùng giao dịch.
            if ($id && isset($old) && (int)$old['DaDang'] === 1) {
                require_once __DIR__ . '/NotificationService.php';
                $after = $this->event($id, true);
                veneNotifyEventChanged($this->db, $old, $after);
            }
            return $id;
        });
    }

    /** Synchronize all draft event ticket types atomically. */
    private function syncDraftTicketTypes(int $eventId, array $data, int $free, int $capacity): void {
        $rows=$this->query('SELECT * FROM loaive WHERE MaSuKien=?'.$this->lock(),[$eventId])->fetchAll();
        $existing=[];
        foreach ($rows as $row) $existing[(int)$row['MaLoaiVe']]=$row;
        $types=$free
            ? [['MaLoaiVe'=>count($existing)===1?(string)array_key_first($existing):'',
                'TenLoaiVe'=>'Vé miễn phí','GiaVe'=>'0','SoLuongVe'=>$data['free_quantity']??'','MoTa'=>'']]
            : ($data['types']??[]);
        if (!is_array($types) || count($types)<1 || count($types)>30)
            throw new DomainException('Cần từ 1 đến 30 loại vé cho sự kiện.');
        $validated=[]; $seen=[]; $total=0;
        foreach ($types as $type) {
            if (!is_array($type)) throw new DomainException('Thông tin loại vé không hợp lệ.');
            $ticketId=(int)($type['MaLoaiVe']??0);
            if ($ticketId && (!isset($existing[$ticketId]) || isset($seen[$ticketId])))
                throw new DomainException('Loại vé không thuộc sự kiện hoặc bị trùng.');
            if ($ticketId) $seen[$ticketId]=true;
            $name=$this->text($type,'TenLoaiVe',100);
            $description=$this->text($type,'MoTa',10000,false);
            $quantity=$this->positive($type['SoLuongVe']??'','Số lượng vé','SoLuongVe');
            $price=(string)($type['GiaVe']??'');
            if (!preg_match('/^\\d{1,10}(?:\\.\\d{1,2})?$/D',$price))
                throw new DomainException('Giá vé không hợp lệ.');
            if ($free && (float)$price!==0.0) throw new DomainException('Vé miễn phí phải có giá bằng 0.');
            if (!$free && (float)$price<=0.0) throw new DomainException('Loại vé có phí phải có giá lớn hơn 0.');
            $total+=$quantity;
            if ($total>$capacity)throw new DomainException('Tổng số lượng các loại vé vượt quá sức chứa sự kiện.');
            $validated[]=['id'=>$ticketId,'name'=>$name,'description'=>$description,'quantity'=>$quantity,'price'=>$price];
        }
        // Never change a ticket type with historical tickets, including canceled ones.
        foreach ($existing as $ticketId=>$oldType) {
            $hasTickets=(int)$this->query('SELECT COUNT(*) FROM ve WHERE MaLoaiVe=?',[$ticketId])->fetchColumn()>0;
            $newType=null;
            foreach($validated as $item)if($item['id']===$ticketId){$newType=$item;break;}
            if ($hasTickets && (!$newType || $newType['name']!==(string)$oldType['TenLoaiVe']
                || $newType['description']!==(string)$oldType['MoTa']
                || (float)$newType['price']!==(float)$oldType['GiaVe']
                || $newType['quantity']!==(int)$oldType['SoLuongVe']))
                throw new DomainException('Loại vé đã phát hành không thể thay đổi hoặc xóa.');
        }
        foreach ($existing as $ticketId=>$row) {
            if (!isset($seen[$ticketId])) $this->query('DELETE FROM loaive WHERE MaLoaiVe=? AND MaSuKien=?',[$ticketId,$eventId]);
        }
        foreach ($validated as $item) {
            if ($item['id']) {
                $this->query('UPDATE loaive SET TenLoaiVe=?,MoTa=?,GiaVe=?,SoLuongVe=? WHERE MaLoaiVe=? AND MaSuKien=?',
                    [$item['name'],$item['description'],$item['price'],$item['quantity'],$item['id'],$eventId]);
            } else {
                $this->query('INSERT INTO loaive (TenLoaiVe,MoTa,GiaVe,SoLuongVe,MaSuKien) VALUES (?,?,?,?,?)',
                    [$item['name'],$item['description'],$item['price'],$item['quantity'],$eventId]);
            }
        }
    }
    public function publish(int $id): void {
        $this->transaction(function () use ($id) {
            $event = $this->event($id, true);
            if (self::status($event, ($this->clock)()) === 2) throw new DomainException('Không thể đăng tải sự kiện đã kết thúc.');
            if (!$this->ticketTypes($id)) throw new DomainException('Cần ít nhất một loại vé trước khi đăng tải.');
            $this->query('UPDATE sukien SET DaDang=1 WHERE MaSuKien=? AND MaBanToChuc=?', [$id,$this->owner]);
        });
    }
    public function deleteEvent(int $id): void {
        $this->transaction(function () use ($id) {
            $event = $this->event($id, true);
            $count = (int)$this->query('SELECT COUNT(*) FROM dangky WHERE MaSuKien=? OR MaVe IN (SELECT MaVe FROM ve WHERE MaSuKien=?)', [$id,$id])->fetchColumn();
            $reason = self::deletionReason($event, $count, ($this->clock)());
            if ($reason) throw new DomainException($reason);
            $this->query('DELETE FROM ve WHERE MaSuKien=?',[$id]);
            $this->query('DELETE FROM loaive WHERE MaSuKien=?',[$id]);
            $this->query('DELETE FROM sukien WHERE MaSuKien=? AND MaBanToChuc=?',[$id,$this->owner]);
        });
    }
    public function ticketTypes(int $event): array {
        $this->event($event);
        return $this->query('SELECT l.*, (SELECT COUNT(*) FROM ve v JOIN dangky d ON d.MaVe=v.MaVe JOIN hoadon h ON h.MaHoaDon=d.MaHoaDon WHERE v.MaLoaiVe=l.MaLoaiVe AND h.TrangThaiThanhToan<>\'DA_HUY\') AS DaPhatHanh FROM loaive l WHERE l.MaSuKien=? ORDER BY l.MaLoaiVe',[$event])->fetchAll();
    }
    private function writeTicketType(int $eventId, array $data, ?int $id = null): void {
        $event = $this->event($eventId, true);
        if ((int)$event['DaDang']) throw new DomainException('Sự kiện đã công khai, không thể thay đổi loại vé.');
        $name = $this->text($data,'TenLoaiVe',100);
        $description = $this->text($data,'MoTa',10000,false);
        $quantity = $this->positive($data['SoLuongVe'] ?? '','Số lượng vé','SoLuongVe');
        $price = (string)($data['GiaVe'] ?? '');
        if ($price==='') throw new FormValidationException('GiaVe','Vui lòng nhập giá vé.');
        if (!preg_match('/^\d{1,10}(?:\.\d{1,2})?$/D', $price)) throw new FormValidationException('GiaVe','Giá vé phải là số không âm, tối đa 10 chữ số và 2 chữ số thập phân.');
        if ((int)$event['CoMienPhi'] && (float)$price !== 0.0) throw new DomainException('Loại vé của sự kiện miễn phí phải có giá 0 đồng.');
        if (!(int)$event['CoMienPhi'] && (float)$price <= 0) throw new DomainException('Sự kiện có phí phải có giá vé lớn hơn 0.');
        if ($id) {
            $old = $this->query('SELECT * FROM loaive WHERE MaLoaiVe=? AND MaSuKien=?',[$id,$eventId])->fetch();
            if (!$old) throw new DomainException('Loại vé không thuộc sự kiện này.');
            $issued = (int)$this->query("SELECT COUNT(*) FROM ve v JOIN dangky d ON d.MaVe=v.MaVe JOIN hoadon h ON h.MaHoaDon=d.MaHoaDon WHERE v.MaLoaiVe=? AND h.TrangThaiThanhToan<>'DA_HUY'",[$id])->fetchColumn();
            if ($quantity < $issued) throw new DomainException('Số lượng vé không được nhỏ hơn số vé đã phát hành.');
            if ($issued && (float)$price !== (float)$old['GiaVe']) throw new DomainException('Không thể đổi giá loại vé đã phát hành để giữ đúng dữ liệu thanh toán.');
        }
        $other = (int)$this->query('SELECT COALESCE(SUM(SoLuongVe),0) FROM loaive WHERE MaSuKien=? AND MaLoaiVe<>?',[$eventId,$id ?? 0])->fetchColumn();
        if ($other+$quantity > (int)$event['SoVeToiDa']) throw new DomainException('Tổng số lượng các loại vé vượt quá sức chứa sự kiện.');
        if ($id) $this->query('UPDATE loaive SET TenLoaiVe=?,MoTa=?,GiaVe=?,SoLuongVe=? WHERE MaLoaiVe=? AND MaSuKien=?',[$name,$description,$price,$quantity,$id,$eventId]);
        else $this->query('INSERT INTO loaive (TenLoaiVe,MoTa,GiaVe,SoLuongVe,MaSuKien) VALUES (?,?,?,?,?)',[$name,$description,$price,$quantity,$eventId]);
    }
    public function saveTicketType(int $event, array $data, ?int $id = null): void { $this->transaction(fn() => $this->writeTicketType($event,$data,$id)); }
    public function deleteTicketType(int $eventId, int $id): void {
        $this->transaction(function () use ($eventId,$id) {
            $event = $this->event($eventId,true);
            if ((int)$event['DaDang']) throw new DomainException('Sự kiện đã công khai, không thể thay đổi loại vé.');
            $type = $this->query('SELECT * FROM loaive WHERE MaLoaiVe=? AND MaSuKien=?',[$id,$eventId])->fetch();
            if (!$type) throw new DomainException('Không tìm thấy loại vé.');
            // Preserve historical canceled tickets and their invoice references as well.
            if ($this->query('SELECT COUNT(*) FROM ve WHERE MaLoaiVe=?',[$id])->fetchColumn()) throw new DomainException('Loại vé đã phát hành, không thể xóa.');
            if ((int)$event['DaDang'] && count($this->ticketTypes($eventId)) <= 1) throw new DomainException('Sự kiện công khai cần giữ ít nhất một loại vé.');
            $this->query('DELETE FROM loaive WHERE MaLoaiVe=? AND MaSuKien=?',[$id,$eventId]);
        });
    }
    public function registrations(int $event, array $filters = []): array {
        $this->event($event);
        $rows = $this->query('SELECT d.*, n.TenNguoiThamGia,n.Email,n.SoDienThoai,v.TenVe,v.MaLoaiVe,v.MaQR,v.TrangThaiCheckin,v.ThoiGianCheckin,l.TenLoaiVe,l.GiaVe,h.TrangThaiThanhToan,h.TongTien FROM dangky d JOIN nguoithamgia n ON n.MaNguoiThamGia=d.MaNguoiThamGia JOIN ve v ON v.MaVe=d.MaVe AND v.MaSuKien=d.MaSuKien JOIN loaive l ON l.MaLoaiVe=v.MaLoaiVe JOIN hoadon h ON h.MaHoaDon=d.MaHoaDon WHERE d.MaSuKien=? AND h.TrangThaiThanhToan<>\'DA_HUY\' ORDER BY d.ThoiGianDangKy DESC,d.MaDangKy DESC',[$event])->fetchAll();
        return array_values(array_filter($rows,function ($r) use ($filters) {
            $q=trim((string)($filters['q']??''));
            if ($q!=='' && mb_stripos(implode(' ',[$r['TenNguoiThamGia'],$r['Email'],$r['SoDienThoai'],self::ticketCode((int)$r['MaVe']),$r['TenVe']]),$q)===false) return false;
            if (isset($filters['checkin']) && $filters['checkin']!=='' && (string)$r['TrangThaiCheckin']!==(string)$filters['checkin']) return false;
            if (!empty($filters['payment']) && $r['TrangThaiThanhToan']!==$filters['payment']) return false;
            return true;
        }));
    }
    public static function ticketCode(int $id): string { return 'VENE-VE-' . str_pad((string)$id,3,'0',STR_PAD_LEFT); }
    public function checkin(int $eventId, string $code): array {
        return $this->transaction(function () use ($eventId,$code) {
            $event = $this->event($eventId,true);
            $code=trim($code);
            if ($code==='' || strlen($code)>255) throw new DomainException('Vui lòng nhập mã vé hoặc quét mã QR hợp lệ.');
            $ticketId = preg_match('/^VENE-VE-([0-9]+)$/D',$code,$m) ? (int)$m[1] : -1;
            $rows=$this->query('SELECT v.*,n.TenNguoiThamGia,n.Email,l.TenLoaiVe,h.TrangThaiThanhToan FROM ve v JOIN dangky d ON d.MaVe=v.MaVe AND d.MaSuKien=v.MaSuKien JOIN nguoithamgia n ON n.MaNguoiThamGia=d.MaNguoiThamGia JOIN loaive l ON l.MaLoaiVe=v.MaLoaiVe JOIN hoadon h ON h.MaHoaDon=d.MaHoaDon WHERE v.MaSuKien=? AND (v.MaQR=? OR v.MaVe=?)' . $this->lock(),[$eventId,$code,$ticketId])->fetchAll();
            if (count($rows)!==1) throw new DomainException('Vé không hợp lệ hoặc không thuộc sự kiện đang chọn.');
            $ticket=$rows[0];
            $info=['code'=>self::ticketCode((int)$ticket['MaVe']),'name'=>$ticket['TenNguoiThamGia'],'event'=>$event['TenSuKien'],'type'=>$ticket['TenLoaiVe'],'time'=>$ticket['ThoiGianCheckin']];
            if ((int)$ticket['TrangThaiCheckin']) return ['ok'=>false,'message'=>'Vé đã được check-in trước đó. Không ghi nhận lần hai.','ticket'=>$info,'checked'=>true];
            if ($ticket['TrangThaiThanhToan']!=='DA_THANH_TOAN') return ['ok'=>false,'message'=>'Vé chưa thanh toán, không thể check-in.','ticket'=>$info,'checked'=>false];
            $time=($this->clock)()->format('Y-m-d H:i:s');
            $changed=$this->query('UPDATE ve SET TrangThaiCheckin=1,ThoiGianCheckin=? WHERE MaVe=? AND MaSuKien=? AND TrangThaiCheckin=0',[$time,$ticket['MaVe'],$eventId])->rowCount();
            if ($changed!==1) throw new DomainException('Vé đã được check-in. Vui lòng kiểm tra lại.');
            $info['time']=$time;
            return ['ok'=>true,'message'=>'Check-in thành công!','ticket'=>$info,'checked'=>true];
        });
    }
    public function report(array $filters = [], ?int $eventId = null): array {
        if ($eventId) $this->event($eventId);
        $events=$eventId ? [$this->event($eventId)] : $this->events($filters);
        $ids=array_map(fn($e)=>(int)$e['MaSuKien'],$events);
        $totals=['events'=>count($events),'people'=>0,'tickets'=>0,'checked'=>0,'paid'=>0,'revenue'=>0.0,'capacity'=>array_sum(array_column($events,'SoVeToiDa'))];
        $people=[]; $perEvent=[]; $types=[]; $months=[];
        foreach ($events as $event) {
            $eid=(int)$event['MaSuKien']; $participants=[];
            $item=['id'=>$eid,'name'=>$event['TenSuKien'],'free'=>(bool)$event['CoMienPhi'],'tickets'=>0,'people'=>0,'checked'=>0,'revenue'=>0.0];
            $key=substr($event['ThoiGianBatDau'],0,7);
            if (!isset($months[$key])) $months[$key]=['label'=>$key,'events'=>0,'people'=>0];
            $months[$key]['events']++;
            foreach ($this->ticketTypes($eid) as $type) $types[(int)$type['MaLoaiVe']]=['name'=>$type['TenLoaiVe'],'quantity'=>(int)$type['SoLuongVe'],'issued'=>(int)$type['DaPhatHanh'],'registered'=>0,'paid'=>0,'checked'=>0,'revenue'=>0.0,'event'=>$eid];
            $invoices=[];
            foreach ($this->registrations($eid) as $r) {
                $pid=(int)$r['MaNguoiThamGia']; $participants[$pid]=true; $people[$pid]=true;
                $item['tickets']++; $item['checked']+=(int)$r['TrangThaiCheckin'];
                $typeId=(int)$r['MaLoaiVe'];
                $types[$typeId]['registered']++; $types[$typeId]['checked']+=(int)$r['TrangThaiCheckin'];
                if ($r['TrangThaiThanhToan']==='DA_THANH_TOAN') {
                    $totals['paid']++; $types[$typeId]['paid']++;
                    // Allocate each invoice across its registered tickets, including tickets in other events.
                    if (!isset($invoices[$r['MaHoaDon']])) {
                        $invoices[$r['MaHoaDon']]=$this->query('SELECT COALESCE(SUM(l.GiaVe),0) AS weight,COUNT(*) AS quantity FROM dangky d JOIN ve v ON v.MaVe=d.MaVe JOIN loaive l ON l.MaLoaiVe=v.MaLoaiVe WHERE d.MaHoaDon=?',[$r['MaHoaDon']])->fetch();
                    }
                    $invoice=$invoices[$r['MaHoaDon']];
                    $share=(float)$invoice['weight']>0 ? (float)$r['GiaVe']/(float)$invoice['weight'] : 1/max(1,(int)$invoice['quantity']);
                    $revenue=$event['CoMienPhi'] ? 0 : (float)$r['TongTien']*$share;
                    $item['revenue']+=$revenue; $types[$typeId]['revenue']+=$revenue;
                }
            }
            $item['people']=count($participants); $months[$key]['people']+=count($participants);
            $totals['tickets']+=$item['tickets'];$totals['checked']+=$item['checked'];$totals['revenue']+=$item['revenue'];
            $perEvent[]=$item;
        }
        $totals['people']=count($people); ksort($months);
        return ['totals'=>$totals,'events'=>$perEvent,'types'=>array_values($types),'months'=>array_values($months)];
    }
}
