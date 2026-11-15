<?php
declare(strict_types=1);
require_once __DIR__.'/../../app/core/ParticipantService.php';
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);exit('Method not allowed');}
verify_csrf();
unset($_SESSION['ntg_account_id']);
session_regenerate_id(true);
redirect('ntg/kham-pha-su-kien.php');
