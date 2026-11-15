<?php
require_once __DIR__ . '/../../app/core/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');
try {
    if ($_SERVER['REQUEST_METHOD']!=='POST') { http_response_code(405);header('Allow: POST');echo json_encode(['ok'=>false,'message'=>'Chỉ chấp nhận POST.']);exit; }
    if (empty($_SESSION['account_id'])) { http_response_code(401);echo json_encode(['ok'=>false,'message'=>'Phiên đăng nhập đã hết hạn. Vui lòng đăng nhập lại.']);exit; }
    verify_csrf();
    $result=service()->checkin((int)($_POST['event']??0),(string)($_POST['code']??''));
    if (!$result['ok']) http_response_code(409);
    echo json_encode($result,JSON_UNESCAPED_UNICODE);
} catch (DomainException $ex) { http_response_code(422);echo json_encode(['ok'=>false,'message'=>$ex->getMessage()],JSON_UNESCAPED_UNICODE); }
catch (Throwable $ex) { error_log((string)$ex);http_response_code(500);echo json_encode(['ok'=>false,'message'=>'Không thể xử lý check-in. Vui lòng thử lại.']); }
