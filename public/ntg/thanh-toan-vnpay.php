<?php
declare(strict_types=1);
// Legacy bookmark: all paid ticket checkouts now use SePay Sandbox.
require_once __DIR__.'/../../app/core/ParticipantService.php';
ntgLoginRequired();
$id=(int)($_GET['don']??$_POST['don']??0);
redirect('ntg/thanh-toan-sepay.php?don='.$id);
