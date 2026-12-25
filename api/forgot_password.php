<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';
require __DIR__ . '/mailer.php';

require_method('POST');
$data = request_json();

$email = strtolower(trim((string) ($data['email'] ?? '')));
$genericResponse = [
    'ok' => true,
    'message' => 'Jika email terdaftar, link reset password sudah dikirim.',
];

if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    json_response($genericResponse);
}

$pdo = db();
$stmt = $pdo->prepare('SELECT id, name, email FROM users WHERE email = ? LIMIT 1');
$stmt->execute([$email]);
$row = $stmt->fetch();

if ($row) {
    $remaining = auth_token_cooldown_remaining((int) $row['id'], 'reset_password');
    if ($remaining <= 0) {
        $rawToken = issue_auth_token((int) $row['id'], 'reset_password', (int) (app_config()['password_reset_ttl'] ?? 3600));
        send_password_reset_email(['name' => $row['name'], 'email' => $row['email']], $rawToken);
    }
}

json_response($genericResponse);
