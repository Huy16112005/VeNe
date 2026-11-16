<?php
declare(strict_types=1);
require_once __DIR__.'/../../app/core/AuthService.php';
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);header('Allow: POST');exit('Chỉ chấp nhận POST.');}
verify_csrf();
$_SESSION=[];
session_regenerate_id(true);
redirect('ntg/kham-pha-su-kien.php');
