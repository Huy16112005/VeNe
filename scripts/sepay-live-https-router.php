<?php
declare(strict_types=1);

/**
 * Temporary SePay Live HTTPS tunnel router for local development.
 *
 * Start from the VeNe repository root:
 *   /Applications/XAMPP/xamppfiles/bin/php -S 127.0.0.1:8787 -t public scripts/sepay-live-https-router.php
 * Then in a second Terminal:
 *   cloudflared tunnel --url http://127.0.0.1:8787
 *
 * Only /api/sepay-qr-live-webhook.php is reachable through this server.
 * Never point cloudflared at the entire XAMPP web root for live bank webhooks.
 * Quick Tunnels are temporary testing infrastructure, NOT production.
 */

if (PHP_SAPI !== 'cli-server') {
    http_response_code(404);
    exit;
}

$path = parse_url((string)($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);

if ($path !== '/api/sepay-qr-live-webhook.php') {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    header('Cache-Control: no-store');
    echo 'Not found';
    return;
}

require __DIR__ . '/../public/api/sepay-qr-live-webhook.php';
