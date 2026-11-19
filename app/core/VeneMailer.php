<?php
declare(strict_types=1);

/**
 * SMTP mailer for one-time account credentials.
 * Uses PHP streams (no Composer dependencies). Credentials must be stored
 * only in app/config/local.php, which must never be committed to Git.
 */
final class VeneMailer
{
    private array $settings;

    public function __construct()
    {
        $path = dirname(__DIR__) . '/config/local.php';
        $config = is_file($path) ? require $path : [];
        $smtp = is_array($config['smtp'] ?? null) ? $config['smtp'] : [];
        $host = trim((string)($smtp['host'] ?? ''));
        $port = (int)($smtp['port'] ?? 587);
        $encryption = strtolower(trim((string)($smtp['encryption'] ?? 'tls')));
        $username = trim((string)($smtp['username'] ?? ''));
        $password = (string)($smtp['password'] ?? '');
        $from = trim((string)($smtp['from_email'] ?? $username));

        if ($host === '' || preg_match('/[^a-zA-Z0-9.-]/', $host)
            || $port < 1 || $port > 65535
            || !in_array($encryption, ['tls', 'ssl'], true)
            || !filter_var($username, FILTER_VALIDATE_EMAIL)
            || $password === '' || !filter_var($from, FILTER_VALIDATE_EMAIL)) {
            throw new DomainException('Chưa cấu hình SMTP hợp lệ trong app/config/local.php. Vui lòng cấu hình email gửi trước khi tạo tài khoản.');
        }
        $this->settings = compact('host', 'port', 'encryption', 'username', 'password', 'from');
    }

    private static function write($stream, string $data): void
    {
        $offset = 0;
        $length = strlen($data);
        while ($offset < $length) {
            $sent = fwrite($stream, substr($data, $offset));
            if ($sent === false || $sent === 0) {
                throw new DomainException('Không thể gửi email: kết nối máy chủ SMTP bị gián đoạn.');
            }
            $offset += $sent;
        }
    }

    private static function response($stream, array $expected): string
    {
        $result = '';
        for ($lineCount = 0; $lineCount < 80; $lineCount++) {
            $line = fgets($stream, 4096);
            if ($line === false) throw new DomainException('Không nhận được phản hồi từ máy chủ email.');
            $result .= $line;
            if (!preg_match('/^(\d{3})([ -])/', $line, $m)) {
                throw new DomainException('Máy chủ SMTP trả về phản hồi không hợp lệ.');
            }
            if ($m[2] === '-') continue;
            if (!in_array((int)$m[1], $expected, true)) {
                throw new DomainException('Không gửi được email: máy chủ SMTP từ chối thao tác (mã ' . $m[1] . '). Kiểm tra cấu hình và địa chỉ email.');
            }
            return $result;
        }
        throw new DomainException('Máy chủ SMTP phản hồi quá dài.');
    }

    private static function command($stream, string $command, array $expected): string
    {
        self::write($stream, $command . "\r\n");
        return self::response($stream, $expected);
    }

    public function send(string $to, string $subject, string $body): void
    {
        if (!filter_var($to, FILTER_VALIDATE_EMAIL) || preg_match('/[\r\n]/', $to)) {
            throw new DomainException('Email người nhận không hợp lệ.');
        }
        $smtp = $this->settings;
        $scheme = $smtp['encryption'] === 'ssl' ? 'ssl' : 'tcp';
        $context = stream_context_create(['ssl' => [
            'verify_peer' => true,
            'verify_peer_name' => true,
            'allow_self_signed' => false,
            'peer_name' => $smtp['host'],
        ]]);
        $errorCode = 0;
        $errorMessage = '';
        $stream = @stream_socket_client(
            $scheme . '://' . $smtp['host'] . ':' . $smtp['port'],
            $errorCode, $errorMessage, 10, STREAM_CLIENT_CONNECT, $context
        );
        if ($stream === false) {
            throw new DomainException('Không kết nối được máy chủ SMTP. Kiểm tra mạng, host và cổng gửi email.');
        }
        stream_set_timeout($stream, 12);
        try {
            self::response($stream, [220]);
            self::command($stream, 'EHLO vene.local', [250]);

            if ($smtp['encryption'] === 'tls') {
                self::command($stream, 'STARTTLS', [220]);
                if (@stream_socket_enable_crypto($stream, true, STREAM_CRYPTO_METHOD_TLS_CLIENT) !== true) {
                    throw new DomainException('Không thiết lập được kết nối SMTP bảo mật TLS.');
                }
                self::command($stream, 'EHLO vene.local', [250]);
            }

            self::command($stream, 'AUTH LOGIN', [334]);
            self::command($stream, base64_encode($smtp['username']), [334]);
            self::command($stream, base64_encode($smtp['password']), [235]);

            self::command($stream, 'MAIL FROM:<' . $smtp['from'] . '>', [250]);
            self::command($stream, 'RCPT TO:<' . $to . '>', [250, 251]);
            self::command($stream, 'DATA', [354]);

            $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
            $encodedFrom = '=?UTF-8?B?' . base64_encode('VéNè') . '?=';
            $headers = [
                'From: ' . $encodedFrom . ' <' . $smtp['from'] . '>',
                'To: <' . $to . '>',
                'Subject: ' . $encodedSubject,
                'MIME-Version: 1.0',
                'Content-Type: text/plain; charset=UTF-8',
                'Content-Transfer-Encoding: base64',
                'X-Auto-Response-Suppress: All',
            ];
            $message = implode("\r\n", $headers) . "\r\n\r\n"
                . rtrim(chunk_split(base64_encode($body), 76, "\r\n"));
            // SMTP dot-stuff lines beginning with a period.
            $lines = explode("\r\n", $message);
            $message = implode("\r\n", array_map(
                static fn(string $line): string => str_starts_with($line, '.') ? '.' . $line : $line,
                $lines
            ));
            self::write($stream, $message . "\r\n.\r\n");
            self::response($stream, [250]);
            // Once SMTP returns 250 for DATA, the message is accepted.
            // QUIT is best effort: a closed connection must not make a successfully
            // accepted message appear undelivered to the database transaction.
            try {
                self::command($stream, 'QUIT', [221]);
            } catch (DomainException $ignored) {
                // DATA has already been accepted by the SMTP server.
            }
        } finally {
            fclose($stream);
        }
    }
}

/** Send a newly generated temporary password only to the supplied recipient. */
function veneEmailNewAccount(string $to, string $username, string $temporaryPassword, string $role, string $name): void
{
    $roleName = $role === 'BAN_TO_CHUC' ? 'Ban tổ chức' : 'Quản trị viên';
    $greeting = $name !== '' ? $name : 'bạn';
    $subject = 'VéNè - Thông tin tài khoản ' . $roleName;
    $body = "Xin chào {$greeting},\n\n"
        . "Tài khoản {$roleName} của bạn trên hệ thống VéNè vừa được tạo.\n\n"
        . "Tên đăng nhập: {$username}\n"
        . "Mật khẩu tạm thời: {$temporaryPassword}\n\n"
        . "Vui lòng truy cập VéNè để đăng nhập và đổi mật khẩu ngay tại trang Tài khoản.\n"
        . "Không chuyển tiếp email này hoặc chia sẻ thông tin đăng nhập với người khác.\n\n"
        . "Trân trọng,\nVéNè\n";
    (new VeneMailer())->send($to, $subject, $body);
}
