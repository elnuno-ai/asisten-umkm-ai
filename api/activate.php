<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

require_method('POST');
$user = require_verified_user();
$data = request_json();

$code = strtoupper(trim((string) ($data['code'] ?? '')));
$expected = strtoupper((string) (app_config()['license_code'] ?? ''));

if ($code === '' || $expected === '' || !hash_equals($expected, $code)) {
    json_error('Kode aktivasi salah atau tidak valid.', 422);
}

$pdo = db();
$stmt = $pdo->prepare("UPDATE users SET plan = 'premium' WHERE id = ?");
$stmt->execute([$user['id']]);

$fetch = $pdo->prepare('SELECT id, name, email, plan, referral_code, referred_by_code, email_verified_at, created_at FROM users WHERE id = ? LIMIT 1');
$fetch->execute([$user['id']]);
$row = $fetch->fetch();

json_response([
    'ok' => true,
    'user' => map_user($row),
]);
