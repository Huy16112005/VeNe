<?php
// Copy to local.php and adjust for your MySQL installation. Never commit local.php.
return [
    'dsn' => 'mysql:host=127.0.0.1;port=3306;dbname=ql-su-kien;charset=utf8mb4',
    'username' => 'root',
    'password' => '',
    // URL prefix up to /public; empty when public is the document root.
    'base_url' => '',

    // Email gửi thông tin đăng nhập khi Quản trị viên tạo tài khoản.
    // Cần cấu hình app/config/local.php (không commit mật khẩu SMTP).
    // Gmail: bật xác minh 2 bước và dùng App Password, không dùng mật khẩu Gmail thường.
    // 'smtp' => [
    //     'host' => 'smtp.gmail.com',
    //     'port' => 587,
    //     'encryption' => 'tls',  // tls / 587 hoặc ssl / 465
    //     'username' => 'your-sender@gmail.com',
    //     'password' => 'YOUR-GMAIL-APP-PASSWORD',
    //     'from_email' => 'your-sender@gmail.com',
    // ],
    // SePay Sandbox credentials: never commit real values to GitHub.
    // Set IPN Auth Type = SECRET_KEY in SePay, with a separate random ipn_secret (at least 16 chars).
    // 'sepay' => [
    //     'merchant_id' => 'SP-TEST-YOUR-ID',
    //     'secret_key' => 'YOUR-SANDBOX-MERCHANT-SECRET',
    //     'ipn_secret' => 'YOUR-SEPARATE-LONG-RANDOM-IPN-SECRET',
    //     // 'return_base_url' => 'https://YOUR-PUBLIC-HOST/VeNe/public/ntg/ket-qua-thanh-toan.php',
    // ],

    // OPTIONAL: Embedded QR in VéNè using SePay Test Mode (NOT the gateway Sandbox above).
    // Enable only after creating a TEST bank account and HMAC webhook inside
    // my.sepay.vn → Test Mode. Never use a real bank account here.
    // Webhook URL: https://YOUR-TUNNEL/VeNe/public/api/sepay-qr-test-webhook.php
    // SePay webhook security type: HMAC-SHA256, JSON, incoming transactions.
    // No login secrets/tokens should be committed to GitHub.
    // 'sepay_qr_test' => [
    //     'enabled' => true,
    //     'bank' => 'Vietcombank', // Your TEST bank's VietQR code/alias
    //     'account_number' => 'TESTACCOUNT123', // TEST account or VA used in QR
    //     // 'receiving_account_number' => 'TESTACCOUNT123', // bank account in webhook (if different from VA)
    //     'account_name' => 'VENE TEST',
    //     'webhook_secret' => 'PASTE-AT-LEAST-32-CHARS-OF-TEST-MODE-HMAC-SECRET',
    // ],

    // SePay LIVE bank transfers: REAL MONEY. Follow docs/SEPAY_LIVE.md first.
    // Install migration 009, connect your REAL bank account to SePay Live,
    // create an HTTPS Live webhook with auth type API Key, JSON body, event In.
    // IMPORTANT: when enabled, disable 'sepay_qr_test'. Never commit local.php.
    // 'sepay_qr_live' => [
    //     'enabled' => false, // enable ONLY after webhook & bank checks are complete
    //     'bank' => 'MB', // actual receiving bank's VietQR code
    //     'account_number' => 'YOUR_REAL_BANK_ACCOUNT',
    //     // 'receiving_account_number' => 'YOUR_REAL_BANK_ACCOUNT', // if different
    //     'account_name' => 'YOUR_BANK_ACCOUNT_NAME',
    //     'webhook_url' => 'https://YOUR-PUBLIC-HOST/VeNe/public/api/sepay-qr-live-webhook.php',
    //     'webhook_api_key' => 'GENERATE_A_RANDOM_PRIVATE_KEY_AT_LEAST_32_CHARS',
    // ],
];
