<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

require_method('POST');
$data = request_json();

$email = strtolower(trim((string) ($data['email'] ?? '')));
$password = (string) ($data['password'] ?? '');

if ($email === '' || $password === '') {
    json_error('Email dan password wajib diisi.', 422);
}

$pdo = db();
$stmt = $pdo->prepare('SELECT id, name, email, password_hash, plan, referral_code, referred_by_code, email_verified_at, created_at, status FROM users WHERE email = ? LIMIT 1');
$stmt->execute([$email]);
$row = $stmt->fetch();

if (!$row || !password_verify($password, (string) $row['password_hash'])) {
    json_error('Email atau password salah.', 401);
}
if (($row['status'] ?? 'active') !== 'active') {
    json_error('Akun kamu sedang ditangguhkan. Hubungi admin untuk bantuan.', 403);
}

start_session();
session_regenerate_id(true);
$_SESSION['user_id'] = (int) $row['id'];

$touch = $pdo->prepare('UPDATE users SET last_login_at = NOW() WHERE id = ?');
$touch->execute([(int) $row['id']]);

json_response(['ok' => true, 'user' => map_user($row)]);
