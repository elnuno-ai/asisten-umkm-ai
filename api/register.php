<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';
require __DIR__ . '/mailer.php';

require_method('POST');
$data = request_json();

$name = limit_text((string) ($data['name'] ?? ''), 100);
$email = strtolower(trim((string) ($data['email'] ?? '')));
$password = (string) ($data['password'] ?? '');
$referredBy = strtoupper(trim((string) ($data['referred_by'] ?? '')));

if (strlen($name) < 2) {
    json_error('Nama minimal 2 karakter.', 422);
}
if ($email === '' || strlen($email) > 190 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    json_error('Masukkan alamat email yang valid.', 422);
}
if (strlen($password) < 8) {
    json_error('Password minimal 8 karakter.', 422);
}

$pdo = db();

$check = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
$check->execute([$email]);
if ($check->fetchColumn()) {
    json_error('Email sudah terdaftar. Silakan masuk.', 409);
}

$referredByCode = null;
if ($referredBy !== '') {
    $refCheck = $pdo->prepare('SELECT referral_code FROM users WHERE referral_code = ? LIMIT 1');
    $refCheck->execute([$referredBy]);
    $validCode = $refCheck->fetchColumn();
    if ($validCode) {
        $referredByCode = (string) $validCode;
    }
}

$referralCode = generate_referral_code($name, $pdo);
$passwordHash = password_hash($password, PASSWORD_DEFAULT);

try {
    $insert = $pdo->prepare('INSERT INTO users (name, email, password_hash, plan, referral_code, referred_by_code) VALUES (?, ?, ?, ?, ?, ?)');
    $insert->execute([$name, $email, $passwordHash, 'free', $referralCode, $referredByCode]);
} catch (PDOException $e) {
    if ($e->getCode() === '23000') {
        json_error('Email sudah terdaftar. Silakan masuk.', 409);
    }
    throw $e;
}

$userId = (int) $pdo->lastInsertId();
$stmt = $pdo->prepare('SELECT id, name, email, plan, referral_code, referred_by_code, email_verified_at, created_at FROM users WHERE id = ? LIMIT 1');
$stmt->execute([$userId]);
$row = $stmt->fetch();
if (!$row) {
    json_error('Gagal membuat akun.', 500);
}

$userPayload = map_user($row);

start_session();
session_regenerate_id(true);
$_SESSION['user_id'] = $userId;

$rawToken = issue_auth_token($userId, 'verify_email', (int) (app_config()['email_verification_ttl'] ?? 86400));
$mailResult = send_verification_email($userPayload, $rawToken);

json_response([
    'ok' => true,
    'user' => $userPayload,
    'verificationEmailSent' => !empty($mailResult['sent']),
    'mailMode' => $mailResult['mode'] ?? 'log',
], 201);
