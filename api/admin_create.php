<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/bootstrap.php';

$args = array_slice($argv, 1);
$email = isset($args[0]) ? strtolower(trim((string) $args[0])) : '';
$password = isset($args[1]) ? (string) $args[1] : '';
$name = isset($args[2]) ? trim((string) $args[2]) : '';

if ($email === '' || $password === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8) {
    fwrite(STDERR, "Usage: php api/admin_create.php <inukertapw@gmail.com> <B1smill4h> [Inue]\n");
    exit(1);
}

if (!preg_match('/^[A-Za-z0-9_]+$/', (string) app_config()['db']['name'])) {
    fwrite(STDERR, "Konfigurasi database tidak valid.\n");
    exit(1);
}

if ($name === '') {
    $name = 'Administrator';
}
$name = limit_text($name, 100);

$pdo = db();
$check = $pdo->prepare('SELECT id, name, email, role FROM users WHERE email = ? LIMIT 1');
$check->execute([$email]);
$existing = $check->fetch();
$passwordHash = password_hash($password, PASSWORD_DEFAULT);

try {
    if ($existing) {
        $update = $pdo->prepare("UPDATE users SET password_hash = ?, role = 'admin', status = 'active', email_verified_at = IFNULL(email_verified_at, NOW()) WHERE id = ?");
        $update->execute([$passwordHash, (int) $existing['id']]);
        fwrite(STDOUT, "Akun {$email} berhasil dipromosikan menjadi admin (password diperbarui).\n");
    } else {
        $referralCode = generate_referral_code($name, $pdo);
        $insert = $pdo->prepare("INSERT INTO users (name, email, password_hash, plan, role, status, referral_code, email_verified_at) VALUES (?, ?, ?, 'free', 'admin', 'active', ?, NOW())");
        $insert->execute([$name, $email, $passwordHash, $referralCode]);
        fwrite(STDOUT, "Akun admin baru {$email} berhasil dibuat.\n");
    }
} catch (Throwable $e) {
    fwrite(STDERR, 'Gagal membuat admin: ' . $e->getMessage() . "\n");
    exit(1);
}

fwrite(STDOUT, "Silakan buka admin.html di server lokal (misal http://localhost/bisnisasisten/admin.html).\n");
