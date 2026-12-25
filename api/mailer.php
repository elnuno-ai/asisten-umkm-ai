<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli' && isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === realpath(__FILE__)) {
    http_response_code(404);
    exit;
}

if (!function_exists('app_config')) {
    require_once __DIR__ . '/bootstrap.php';
}

function smtp_read_response($stream): string {
    $response = '';
    while (($line = fgets($stream, 515)) !== false) {
        $response .= $line;
        if (preg_match('/^\d{3} /', $line)) {
            break;
        }
    }
    return $response;
}

function smtp_expect($stream, array $codes, string $context): string {
    $response = smtp_read_response($stream);
    $code = (int) substr($response, 0, 3);
    if (!in_array($code, $codes, true)) {
        throw new RuntimeException($context . ' gagal: ' . trim($response));
    }
    return $response;
}

function smtp_command($stream, string $command, array $codes, string $context): string {
    fwrite($stream, $command . "\r\n");
    return smtp_expect($stream, $codes, $context);
}

function smtp_send_mail(array $cfg, string $to, string $subject, string $htmlBody): void {
    $host = trim((string) ($cfg['host'] ?? ''));
    $port = (int) ($cfg['port'] ?? 587);
    $secure = strtolower(trim((string) ($cfg['secure'] ?? 'tls')));
    $username = trim((string) ($cfg['username'] ?? ''));
    $password = (string) ($cfg['password'] ?? '');
    $fromEmail = trim((string) ($cfg['from_email'] ?? ''));
    $fromName = trim((string) ($cfg['from_name'] ?? 'Asisten UMKM AI'));

    if ($host === '' || $port <= 0 || $fromEmail === '' || strpos($fromEmail, '@') === false) {
        throw new RuntimeException('Konfigurasi SMTP belum lengkap.');
    }
    if ($username !== '' && $password === '') {
        throw new RuntimeException('Password SMTP belum diisi.');
    }

    $remote = ($secure === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $port;
    $stream = @stream_socket_client($remote, $errno, $errstr, 20, STREAM_CLIENT_CONNECT);
    if (!$stream) {
        throw new RuntimeException('Koneksi SMTP gagal: ' . $errstr);
    }
    stream_set_timeout($stream, 20);

    try {
        smtp_expect($stream, [220], 'Sapaan server SMTP');
        $ehloHost = gethostname() ?: 'localhost';
        smtp_command($stream, 'EHLO ' . $ehloHost, [250], 'EHLO');

        if ($secure === 'tls') {
            smtp_command($stream, 'STARTTLS', [220], 'STARTTLS');
            if (!stream_socket_enable_crypto($stream, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                throw new RuntimeException('Gagal mengaktifkan STARTTLS.');
            }
            smtp_command($stream, 'EHLO ' . $ehloHost, [250], 'EHLO setelah STARTTLS');
        }

        if ($username !== '') {
            smtp_command($stream, 'AUTH LOGIN', [334], 'AUTH LOGIN');
            smtp_command($stream, base64_encode($username), [334], 'Username SMTP');
            smtp_command($stream, base64_encode($password), [235], 'Password SMTP');
        }

        smtp_command($stream, 'MAIL FROM:<' . $fromEmail . '>', [250], 'MAIL FROM');
        smtp_command($stream, 'RCPT TO:<' . $to . '>', [250, 251], 'RCPT TO');
        smtp_command($stream, 'DATA', [354], 'DATA');

        $headers = [
            'From: =?UTF-8?B?' . base64_encode($fromName) . '?= <' . $fromEmail . '>',
            'To: <' . $to . '>',
            'Subject: =?UTF-8?B?' . base64_encode($subject) . '?=',
            'Date: ' . date('r'),
            'MIME-Version: 1.0',
            'Content-Type: text/html; charset=UTF-8',
            'Content-Transfer-Encoding: base64',
        ];
        $encodedBody = chunk_split(base64_encode($htmlBody), 76, "\r\n");
        $message = implode("\r\n", $headers) . "\r\n\r\n" . rtrim($encodedBody, "\r\n") . "\r\n.\r\n";
        fwrite($stream, $message);
        smtp_expect($stream, [250], 'Kirim DATA');
        smtp_command($stream, 'QUIT', [221], 'QUIT');
    } finally {
        fclose($stream);
    }
}

function send_mail(string $to, string $subject, string $htmlBody, string $textBody = ''): array {
    $cfg = app_config()['mail'] ?? [];
    $mode = strtolower(trim((string) ($cfg['mode'] ?? 'log')));

    if ($mode === 'smtp') {
        try {
            smtp_send_mail($cfg, $to, $subject, $htmlBody);
            return ['sent' => true, 'mode' => 'smtp'];
        } catch (Throwable $e) {
            error_log('[umkm-ai] SMTP mail error: ' . $e->getMessage());
            return ['sent' => false, 'mode' => 'smtp', 'error' => 'Email gagal dikirim.'];
        }
    }

    $logFile = (string) ($cfg['log_file'] ?? (__DIR__ . '/mail.log'));
    $entry = '[' . date('c') . "]\n"
        . 'To: ' . $to . "\n"
        . 'Subject: ' . $subject . "\n"
        . "--- TEXT ---\n" . $textBody . "\n"
        . "--- HTML ---\n" . $htmlBody . "\n"
        . "========================================\n\n";

    $written = @file_put_contents($logFile, $entry, FILE_APPEND | LOCK_EX);
    if ($written === false) {
        error_log('[umkm-ai] Gagal menulis mail.log');
        return ['sent' => false, 'mode' => 'log', 'error' => 'Gagal menulis file log email.'];
    }
    return ['sent' => true, 'mode' => 'log'];
}

function send_verification_email(array $user, string $rawToken): array {
    $link = app_base_url() . '/api/verify_email.php?token=' . rawurlencode($rawToken);
    $name = (string) ($user['name'] ?? 'Sahabat UMKM');
    $ttlHours = max(1, (int) round(((int) (app_config()['email_verification_ttl'] ?? 86400)) / 3600));
    $safeName = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
    $safeLink = htmlspecialchars($link, ENT_QUOTES, 'UTF-8');
    $subject = 'Verifikasi Email Akun Asisten UMKM AI';
    $html = '<div style="font-family:Arial,sans-serif;line-height:1.6;color:#1e293b">'
        . '<h2 style="color:#4338ca">Verifikasi Email Kamu</h2>'
        . '<p>Halo ' . $safeName . ',</p>'
        . '<p>Terima kasih sudah mendaftar di Asisten Bisnis UMKM AI. Klik tombol di bawah untuk memverifikasi email dan membuka semua fitur member:</p>'
        . '<p><a href="' . $safeLink . '" style="display:inline-block;padding:12px 20px;background:#4f46e5;color:#ffffff;text-decoration:none;border-radius:8px;font-weight:bold">Verifikasi Email</a></p>'
        . '<p>Atau salin link berikut ke browser:<br><span style="word-break:break-all">' . $safeLink . '</span></p>'
        . '<p>Link berlaku ' . $ttlHours . ' jam. Jika kamu tidak merasa mendaftar, abaikan email ini.</p>'
        . '</div>';
    $text = "Halo {$name},\n\nVerifikasi email kamu dengan membuka link berikut:\n{$link}\n\nLink berlaku {$ttlHours} jam.";
    return send_mail((string) $user['email'], $subject, $html, $text);
}

function send_password_reset_email(array $user, string $rawToken): array {
    $link = app_base_url() . '/?reset_password=' . rawurlencode($rawToken);
    $name = (string) ($user['name'] ?? 'Sahabat UMKM');
    $ttlMinutes = max(1, (int) round(((int) (app_config()['password_reset_ttl'] ?? 3600)) / 60));
    $safeName = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
    $safeLink = htmlspecialchars($link, ENT_QUOTES, 'UTF-8');
    $subject = 'Reset Password Akun Asisten UMKM AI';
    $html = '<div style="font-family:Arial,sans-serif;line-height:1.6;color:#1e293b">'
        . '<h2 style="color:#4338ca">Reset Password</h2>'
        . '<p>Halo ' . $safeName . ',</p>'
        . '<p>Kami menerima permintaan reset password untuk akunmu. Klik tombol di bawah untuk membuat password baru:</p>'
        . '<p><a href="' . $safeLink . '" style="display:inline-block;padding:12px 20px;background:#4f46e5;color:#ffffff;text-decoration:none;border-radius:8px;font-weight:bold">Buat Password Baru</a></p>'
        . '<p>Atau salin link berikut ke browser:<br><span style="word-break:break-all">' . $safeLink . '</span></p>'
        . '<p>Link berlaku ' . $ttlMinutes . ' menit dan hanya bisa dipakai sekali. Jika kamu tidak meminta reset password, abaikan email ini.</p>'
        . '</div>';
    $text = "Halo {$name},\n\nBuat password baru lewat link berikut:\n{$link}\n\nLink berlaku {$ttlMinutes} menit.";
    return send_mail((string) $user['email'], $subject, $html, $text);
}
