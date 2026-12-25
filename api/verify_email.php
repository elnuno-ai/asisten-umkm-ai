<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

require_method('GET');

$rawToken = trim((string) ($_GET['token'] ?? ''));
$wantsJson = (($_GET['format'] ?? '') === 'json');

if ($rawToken === '') {
    if ($wantsJson) {
        json_error('Token verifikasi tidak ditemukan.', 422);
    }
    header('Location: ' . app_base_url() . '/?verify_error=1', true, 302);
    exit;
}

$token = find_auth_token($rawToken, 'verify_email');
if (!$token) {
    if ($wantsJson) {
        json_error('Link verifikasi tidak valid atau sudah kedaluwarsa.', 422);
    }
    header('Location: ' . app_base_url() . '/?verify_error=1', true, 302);
    exit;
}

$pdo = db();
$stmt = $pdo->prepare('UPDATE users SET email_verified_at = IFNULL(email_verified_at, NOW()) WHERE id = ?');
$stmt->execute([(int) $token['user_id']]);
consume_auth_token((int) $token['id']);
invalidate_auth_tokens((int) $token['user_id'], 'verify_email');

if ($wantsJson) {
    json_response(['ok' => true, 'verified' => true]);
}

header('Location: ' . app_base_url() . '/?verified=1', true, 302);
exit;
