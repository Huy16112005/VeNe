<?php
declare(strict_types=1);
// Chạy trên Terminal: php database/tao-quan-tri-vien.php
// File này bị chặn khi truy cập qua trình duyệt; chỉ tạo QTV đầu tiên.
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require_once dirname(__DIR__).'/app/core/database.php';
$pdo=db();
$exists=(int)$pdo->query("SELECT COUNT(*) FROM taikhoandangnhap WHERE VaiTro='QUAN_TRI_VIEN'")->fetchColumn();
if($exists>0){fwrite(STDERR,"Đã có tài khoản quản trị viên. Không tạo thêm bằng script này.\n");exit(1);}
echo "Tên đăng nhập QTV (4-100 ký tự, chữ/số/._): ";
$name=trim((string)fgets(STDIN));
if(!preg_match('/^[a-zA-Z0-9_.]{4,100}$/D',$name)){fwrite(STDERR,"Tên đăng nhập không hợp lệ.\n");exit(1);}
echo "Mật khẩu QTV (tối thiểu 8, tối đa 72 ký tự): ";
$password=rtrim((string)fgets(STDIN),"\r\n");
if(strlen($password)<8||strlen($password)>72){fwrite(STDERR,"Mật khẩu không hợp lệ.\n");exit(1);}
$pdo->beginTransaction();
try{
  $s=$pdo->prepare("INSERT INTO taikhoandangnhap (TenDangNhap,MatKhau,VaiTro) VALUES (?,?,'QUAN_TRI_VIEN')");
  $s->execute([$name,password_hash($password,PASSWORD_DEFAULT)]);
  $id=(int)$pdo->lastInsertId();
  $s=$pdo->prepare('INSERT INTO quantrivien (MaTaiKhoan) VALUES (?)');$s->execute([$id]);
  $pdo->commit();echo "\nĐã tạo QTV: ".$name.". Hãy đăng nhập tại /VeNe/public/auth/dang-nhap.php\n";
}catch(Throwable $e){
  if($pdo->inTransaction())$pdo->rollBack();
  fwrite(STDERR,"Không tạo được tài khoản QTV: ".$e->getMessage()."\n");exit(1);
}
