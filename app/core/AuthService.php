<?php
declare(strict_types=1);
require_once __DIR__ . '/bootstrap.php';

/** Unified authentication for NTG, BTC and QTV. Preserves the legacy account_id session. */
function authCurrent(): ?array {
    $id=(int)($_SESSION['account_id']??0);
    if($id<=0 && !empty($_SESSION['ntg_account_id'])) $id=(int)$_SESSION['ntg_account_id'];
    if($id<=0)return null;
    $q=db()->prepare('SELECT MaTaiKhoan,TenDangNhap,VaiTro FROM taikhoandangnhap WHERE MaTaiKhoan=?');
    $q->execute([$id]);
    $account=$q->fetch();
    if(!$account){unset($_SESSION['account_id'],$_SESSION['ntg_account_id']);return null;}
    // Keep legacy NTG session strictly aligned with the authenticated account.
    // Never allow an old NTG ID to outlive a switch to BTC/QTV.
    $_SESSION['account_id']=(int)$account['MaTaiKhoan'];
    if($account['VaiTro']==='NGUOI_THAM_GIA'){
        $_SESSION['ntg_account_id']=(int)$account['MaTaiKhoan'];
    }else{
        unset($_SESSION['ntg_account_id']);
    }
    return $account;
}
function authHome(string $role): string {
    return match($role){
        'QUAN_TRI_VIEN'=>'qtv/tong-quan.php',
        'BAN_TO_CHUC'=>'btc/tong-quan.php',
        default=>'ntg/kham-pha-su-kien.php'
    };
}
function authRequire(string $role): array {
    $a=authCurrent();
    if(!$a){redirect('auth/dang-nhap.php');}
    if($a['VaiTro']!==$role){http_response_code(403);exit('Bạn không có quyền truy cập khu vực này.');}
    return $a;
}
function authLogin(string $username,string $password): array {
    $q=db()->prepare('SELECT MaTaiKhoan,TenDangNhap,VaiTro,MatKhau FROM taikhoandangnhap WHERE TenDangNhap=?');
    $q->execute([trim($username)]);$a=$q->fetch();
    if(!$a||!password_verify($password,(string)$a['MatKhau']))
        throw new DomainException('Tên đăng nhập hoặc mật khẩu không đúng.');
    // Ensure role actually has a corresponding row in its profile table.
    $profile=match($a['VaiTro']){
        'QUAN_TRI_VIEN'=>'quantrivien',
        'BAN_TO_CHUC'=>'bantochuc',
        'NGUOI_THAM_GIA'=>'nguoithamgia',
        default=>null
    };
    if(!$profile)throw new DomainException('Vai trò tài khoản không hợp lệ.');
    $q=db()->prepare('SELECT 1 FROM '.$profile.' WHERE MaTaiKhoan=?');
    $q->execute([(int)$a['MaTaiKhoan']]);
    if(!$q->fetchColumn())throw new DomainException('Tài khoản chưa được hoàn tất hồ sơ. Liên hệ quản trị viên.');
    session_regenerate_id(true);
    unset($_SESSION['account_id'],$_SESSION['ntg_account_id']);
    $_SESSION['account_id']=(int)$a['MaTaiKhoan'];
    if($a['VaiTro']==='NGUOI_THAM_GIA')$_SESSION['ntg_account_id']=(int)$a['MaTaiKhoan'];
    $_SESSION['csrf']=bin2hex(random_bytes(32));
    return $a;
}
