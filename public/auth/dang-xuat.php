<?php
require_once __DIR__ . '/../../app/core/bootstrap.php';
if ($_SERVER['REQUEST_METHOD']!=='POST') { http_response_code(405);header('Allow: POST');exit('Chỉ chấp nhận POST.'); }
verify_csrf();$_SESSION=[];session_destroy();redirect('auth/dang-nhap.php');
