<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

require_method('POST');
start_session();
require_admin_csrf();

$lockedUntil = (int) ($_SESSION['admin_login_locked_until'] ?? 0);
if ($lockedUntil > time()) {
    json_error('Terlalu banyak percobaan login. Coba lagi beberapa menit lagi.', 429);
}

$data = request_json();
$email = strtolower(trim((string) ($data['email'] ?? '')));
$password = (string) ($data['password'] ?? '');

if ($email === '' || $password === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    json_error('Email dan password admin wajib diisi.', 422);
}

$pdo = db();
$stmt = $pdo->prepare('SELECT id, name, email, password_hash, plan, role, status, email_verified_at, last_login_at, created_at FROM users WHERE email = ? LIMIT 1');
$stmt->execute([$email]);
$row = $stmt->fetch();

$valid = $row && password_verify($password, (string) $row['password_hash']) && ($row['role'] ?? '') === 'admin' && ($row['status'] ?? '') === 'active';
if (!$valid) {
    $attempts = (int) ($_SESSION['admin_login_attempts'] ?? 0) + 1;
    $_SESSION['admin_login_attempts'] = $attempts;
    if ($attempts >= 5) {
        $_SESSION['admin_login_locked_until'] = time() + 300;
        $_SESSION['admin_login_attempts'] = 0;
    }
    json_error('Email atau password admin salah.', 401);
}

unset($_SESSION['admin_login_attempts'], $_SESSION['admin_login_locked_until']);
session_regenerate_id(true);
$_SESSION['admin_id'] = (int) $row['id'];
$csrfToken = rotate_admin_csrf_token();

$touch = $pdo->prepare('UPDATE users SET last_login_at = NOW() WHERE id = ?');
$touch->execute([(int) $row['id']]);
$row['last_login_at'] = date('Y-m-d H:i:s');

admin_audit((int) $row['id'], 'admin_login', 'admin', (string) $row['id'], ['email' => (string) $row['email']]);

json_response([
    'ok' => true,
    'admin' => map_admin_user($row),
    'csrfToken' => $csrfToken,
]);
