<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

require_method('POST');
$data = request_json();
$refCode = strtoupper(trim((string) ($data['ref'] ?? '')));

if ($refCode === '' || !preg_match('/^[A-Z0-9]{3,32}$/', $refCode)) {
    json_response(['ok' => true, 'tracked' => false]);
}

$pdo = db();
$check = $pdo->prepare('SELECT referral_code FROM users WHERE referral_code = ? LIMIT 1');
$check->execute([$refCode]);
if (!$check->fetchColumn()) {
    json_response(['ok' => true, 'tracked' => false]);
}

$insert = $pdo->prepare('INSERT INTO affiliate_clicks (ref_code) VALUES (?)');
$insert->execute([$refCode]);

json_response(['ok' => true, 'tracked' => true]);
