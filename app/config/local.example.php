<?php
// Copy to local.php and adjust for your MySQL installation. Never commit local.php.
return [
    'dsn' => 'mysql:host=127.0.0.1;port=3306;dbname=ql-su-kien;charset=utf8mb4',
    'username' => 'root',
    'password' => '',
    // URL prefix up to /public; empty when public is the document root.
    'base_url' => '',
    // SePay Sandbox credentials: never commit real values to GitHub.
    // Set IPN Auth Type = SECRET_KEY in SePay, with a separate random ipn_secret (at least 16 chars).
    // 'sepay' => [
    //     'merchant_id' => 'SP-TEST-YOUR-ID',
    //     'secret_key' => 'YOUR-SANDBOX-MERCHANT-SECRET',
    //     'ipn_secret' => 'YOUR-SEPARATE-LONG-RANDOM-IPN-SECRET',
    //     // 'return_base_url' => 'https://YOUR-PUBLIC-HOST/VeNe/public/ntg/ket-qua-thanh-toan.php',
    // ],
];
