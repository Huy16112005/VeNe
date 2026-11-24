<?php
declare(strict_types=1);
/**
 * Optional scheduler entry point. Run once a minute from a trusted local cron:
 * /Applications/XAMPP/xamppfiles/bin/php scripts/expire-reservations.php
 * Can also be run manually; failed gateway cancellations remain held.
 */
if(PHP_SAPI!=='cli'){
    http_response_code(403);
    exit('CLI only');
}
require_once __DIR__.'/../app/core/ReservationService.php';
$results=reservationExpireBatch(50);
$counts=array_count_values(array_values($results));
echo json_encode([
    'checked'=>count($results),
    'canceled'=>(int)($counts['canceled']??0),
    'already_paid'=>(int)($counts['paid']??0),
    'awaiting_gateway'=>(int)($counts['reconcile']??0)
],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR).PHP_EOL;
