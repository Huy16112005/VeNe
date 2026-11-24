<?php
declare(strict_types=1);
require_once __DIR__ . '/AuthService.php';

function qtv(): array { return authRequire('QUAN_TRI_VIEN'); }
function qtvQuery(string $sql,array $params=[]): PDOStatement {
    $stmt=db()->prepare($sql);$stmt->execute($params);return $stmt;
}
function qtvAccounts(): array {
    return qtvQuery("SELECT a.MaTaiKhoan,a.TenDangNhap,a.VaiTro,
      COALESCE(b.TenBanToChuc,n.TenNguoiThamGia,'Quản trị viên') AS TenHienThi,
      COALESCE(b.Email,n.Email,'') AS Email,
      (SELECT COUNT(*) FROM sukien s WHERE s.MaBanToChuc=b.MaBanToChuc) AS SuKien,
      (SELECT COUNT(*) FROM dangky d WHERE d.MaNguoiThamGia=n.MaNguoiThamGia) AS DangKy
      FROM taikhoandangnhap a
      LEFT JOIN bantochuc b ON b.MaTaiKhoan=a.MaTaiKhoan
      LEFT JOIN nguoithamgia n ON n.MaTaiKhoan=a.MaTaiKhoan
      ORDER BY a.MaTaiKhoan DESC")->fetchAll();
}
function qtvCheckName(string $name,int $max,string $label): string {
    $name=trim($name);
    if(mb_strlen($name)<2 || mb_strlen($name)>$max) throw new DomainException($label.' phải dài từ 2 đến '.$max.' ký tự.');
    return $name;
}
function qtvCreateAccount(array $d): void {
    qtv();
    $username=trim((string)($d['username']??''));
    $role=(string)($d['role']??'');
    $password=(string)($d['password']??'');
    if(!preg_match('/^[a-zA-Z0-9_.]{4,100}$/D',$username))throw new DomainException('Tên đăng nhập phải từ 4 ký tự, chỉ dùng chữ, số, dấu chấm và gạch dưới.');
    if(!in_array($role,['NGUOI_THAM_GIA','BAN_TO_CHUC','QUAN_TRI_VIEN'],true))throw new DomainException('Vai trò không hợp lệ.');
    if(strlen($password)<8 || strlen($password)>72)throw new DomainException('Mật khẩu phải có 8–72 ký tự.');
    $name=qtvCheckName((string)($d['name']??''),150,'Tên hiển thị');
    $email=trim((string)($d['email']??''));
    $phone=trim((string)($d['phone']??''));
    if($role!=='QUAN_TRI_VIEN'){
        if(!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($email)>150)throw new DomainException('Email không hợp lệ.');
        if($phone!==''&&!preg_match('/^[0-9+(). -]{8,20}$/D',$phone))throw new DomainException('Số điện thoại không hợp lệ.');
    }
    $pdo=db();$pdo->beginTransaction();
    try {
        qtvQuery('INSERT INTO taikhoandangnhap (TenDangNhap,MatKhau,VaiTro) VALUES (?,?,?)',
            [$username,password_hash($password,PASSWORD_DEFAULT),$role]);
        $id=(int)$pdo->lastInsertId();
        if($role==='BAN_TO_CHUC'){
            qtvQuery('INSERT INTO bantochuc (TenBanToChuc,Email,SoDienThoai,MaTaiKhoan) VALUES (?,?,?,?)',[$name,$email,$phone?:null,$id]);
        }elseif($role==='NGUOI_THAM_GIA'){
            qtvQuery('INSERT INTO nguoithamgia (TenNguoiThamGia,Email,SoDienThoai,MaTaiKhoan) VALUES (?,?,?,?)',[$name,$email,$phone?:null,$id]);
        }else{
            qtvQuery('INSERT INTO quantrivien (MaTaiKhoan) VALUES (?)',[$id]);
        }
        $pdo->commit();
    }catch(Throwable $ex){if($pdo->inTransaction())$pdo->rollBack();throw $ex;}
}
function qtvResetPassword(int $id,string $password): void {
    qtv();if($id<1)throw new DomainException('Tài khoản không hợp lệ.');
    if(strlen($password)<8||strlen($password)>72)throw new DomainException('Mật khẩu phải có 8–72 ký tự.');
    $stmt=qtvQuery('UPDATE taikhoandangnhap SET MatKhau=? WHERE MaTaiKhoan=?',[password_hash($password,PASSWORD_DEFAULT),$id]);
    if($stmt->rowCount()<1)throw new DomainException('Không tìm thấy tài khoản.');
}
function qtvDeleteAccount(int $id): void {
    $admin=qtv();if($id<1)throw new DomainException('Tài khoản không hợp lệ.');
    if($id===(int)$admin['MaTaiKhoan'])throw new DomainException('Không thể xóa chính tài khoản đang đăng nhập.');
    $pdo=db();$pdo->beginTransaction();
    try{
        $account=qtvQuery('SELECT * FROM taikhoandangnhap WHERE MaTaiKhoan=? FOR UPDATE',[$id])->fetch();
        if(!$account)throw new DomainException('Không tìm thấy tài khoản.');
        if($account['VaiTro']==='BAN_TO_CHUC'){
            $count=(int)qtvQuery('SELECT COUNT(*) FROM sukien s JOIN bantochuc b ON b.MaBanToChuc=s.MaBanToChuc WHERE b.MaTaiKhoan=?',[$id])->fetchColumn();
            if($count)throw new DomainException('BTC đã có sự kiện. Không thể xóa để tránh mất dữ liệu.');
            qtvQuery('DELETE FROM bantochuc WHERE MaTaiKhoan=?',[$id]);
        }elseif($account['VaiTro']==='NGUOI_THAM_GIA'){
            $count=(int)qtvQuery('SELECT COUNT(*) FROM dangky d JOIN nguoithamgia n ON n.MaNguoiThamGia=d.MaNguoiThamGia WHERE n.MaTaiKhoan=?',[$id])->fetchColumn();
            if($count)throw new DomainException('Người tham gia đã đặt vé. Không thể xóa để tránh mất dữ liệu.');
            qtvQuery('DELETE FROM nguoithamgia WHERE MaTaiKhoan=?',[$id]);
        }else{
            $count=(int)qtvQuery("SELECT COUNT(*) FROM taikhoandangnhap WHERE VaiTro='QUAN_TRI_VIEN'")->fetchColumn();
            if($count<=1)throw new DomainException('Phải giữ ít nhất một tài khoản quản trị viên.');
            qtvQuery('DELETE FROM quantrivien WHERE MaTaiKhoan=?',[$id]);
        }
        qtvQuery('DELETE FROM taikhoandangnhap WHERE MaTaiKhoan=?',[$id]);
        $pdo->commit();
    }catch(Throwable $ex){if($pdo->inTransaction())$pdo->rollBack();throw $ex;}
}
function qtvCategories(): array {
    return qtvQuery('SELECT l.*, (SELECT COUNT(*) FROM sukien s WHERE s.MaLoaiSuKien=l.MaLoaiSuKien) AS SoSuKien
      FROM loaisukien l ORDER BY l.MaLoaiSuKien')->fetchAll();
}
function qtvSaveCategory(int $id,array $post): void {
    qtv();$name=qtvCheckName((string)($post['name']??''),150,'Tên loại sự kiện');
    $description=trim((string)($post['description']??''));
    if(mb_strlen($description)>2000)throw new DomainException('Mô tả tối đa 2000 ký tự.');
    if($id){
        $s=qtvQuery('UPDATE loaisukien SET TenLoaiSuKien=?,MoTa=? WHERE MaLoaiSuKien=?',[$name,$description?:null,$id]);
        if($s->rowCount()===0 && !qtvQuery('SELECT 1 FROM loaisukien WHERE MaLoaiSuKien=?',[$id])->fetchColumn())throw new DomainException('Loại sự kiện không tồn tại.');
    }else{
        qtvQuery('INSERT INTO loaisukien (TenLoaiSuKien,MoTa) VALUES (?,?)',[$name,$description?:null]);
    }
}
function qtvDeleteCategory(int $id): void {
    qtv();if($id<1)throw new DomainException('Loại sự kiện không hợp lệ.');
    if((int)qtvQuery('SELECT COUNT(*) FROM sukien WHERE MaLoaiSuKien=?',[$id])->fetchColumn())
        throw new DomainException('Loại sự kiện đang được sử dụng; không thể xóa.');
    $s=qtvQuery('DELETE FROM loaisukien WHERE MaLoaiSuKien=?',[$id]);
    if(!$s->rowCount())throw new DomainException('Không tìm thấy loại sự kiện.');
}
function qtvStats(?string $from=null,?string $to=null,int $organizer=0,int $category=0): array {
    qtv();
    $condition='';$params=[];
    if($from){$condition.=' AND s.ThoiGianBatDau>=?';$params[]=$from.' 00:00:00';}
    if($to){$condition.=' AND s.ThoiGianBatDau<DATE_ADD(?,INTERVAL 1 DAY)';$params[]=$to;}
    if($organizer>0){$condition.=' AND s.MaBanToChuc=?';$params[]=$organizer;}
    if($category>0){$condition.=' AND s.MaLoaiSuKien=?';$params[]=$category;}
    $events=qtvQuery('SELECT s.MaSuKien,s.TenSuKien,s.ThoiGianBatDau,s.DaDang,s.SoVeToiDa,b.TenBanToChuc,l.TenLoaiSuKien,
       COUNT(DISTINCT CASE WHEN h.MaHoaDon IS NOT NULL THEN d.MaDangKy END) AS SoDangKy,
       COUNT(DISTINCT CASE WHEN v.TrangThaiCheckin=1 THEN v.MaVe END) AS DaCheckin
       FROM sukien s
       JOIN bantochuc b ON b.MaBanToChuc=s.MaBanToChuc
       JOIN loaisukien l ON l.MaLoaiSuKien=s.MaLoaiSuKien
       LEFT JOIN dangky d ON d.MaSuKien=s.MaSuKien
       LEFT JOIN hoadon h ON h.MaHoaDon=d.MaHoaDon AND h.TrangThaiThanhToan<>\'DA_HUY\'
       LEFT JOIN ve v ON v.MaVe=d.MaVe AND h.MaHoaDon IS NOT NULL
       WHERE 1=1'.$condition.'
       GROUP BY s.MaSuKien,s.TenSuKien,s.ThoiGianBatDau,s.DaDang,s.SoVeToiDa,b.TenBanToChuc,l.TenLoaiSuKien
       ORDER BY s.ThoiGianBatDau DESC',$params)->fetchAll();
    // Once per invoice, even if there are multiple tickets in the order.
    // The current NTG booking workflow creates one event per invoice.
    $revenueSql="SELECT COALESCE(SUM(h.TongTien),0) FROM hoadon h
       WHERE h.TrangThaiThanhToan='DA_THANH_TOAN'
       AND EXISTS (SELECT 1 FROM dangky d JOIN sukien s ON s.MaSuKien=d.MaSuKien
                   WHERE d.MaHoaDon=h.MaHoaDon".$condition.")";
    $revenue=(float)qtvQuery($revenueSql,$params)->fetchColumn();
    // In a filtered report the organizer KPI must use the same event filters
    // as the charts and revenue; unfiltered overview retains all organizers.
    $isFiltered=$from!==null || $to!==null || $organizer>0 || $category>0;
    if($isFiltered){
        $organizerSql='SELECT COUNT(DISTINCT s.MaBanToChuc) FROM sukien s WHERE 1=1'.$condition;
        $organizerCount=(int)qtvQuery($organizerSql,$params)->fetchColumn();
    }else{
        $organizerCount=(int)qtvQuery('SELECT COUNT(*) FROM bantochuc')->fetchColumn();
    }
    return ['events'=>$events,'events_count'=>count($events),
      'organizers'=>$organizerCount,
      'users'=>(int)qtvQuery('SELECT COUNT(*) FROM nguoithamgia')->fetchColumn(),
      'registrations'=>array_sum(array_column($events,'SoDangKy')),
      'checkins'=>array_sum(array_column($events,'DaCheckin')),
      'revenue'=>$revenue];
}
