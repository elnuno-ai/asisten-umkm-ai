<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';
require __DIR__ . '/mailer.php';

require_method('POST');
$user = require_user();

if ($user['emailVerified']) {
    json_response([
        'ok' => true,
        'alreadyVerified' => true,
        'verificationEmailSent' => false,
        'message' => 'Email sudah terverifikasi.',
    ]);
}

$remaining = auth_token_cooldown_remaining($user['id'], 'verify_email');
if ($remaining > 0) {
    json_error('Tunggu ' . $remaining . ' detik sebelum mengirim ulang email verifikasi.', 429, ['retryAfter' => $remaining]);
}

$rawToken = issue_auth_token($user['id'], 'verify_email', (int) (app_config()['email_verification_ttl'] ?? 86400));
$mailResult = send_verification_email($user, $rawToken);

json_response([
    'ok' => true,
    'verificationEmailSent' => !empty($mailResult['sent']),
    'mailMode' => $mailResult['mode'] ?? 'log',
]);
