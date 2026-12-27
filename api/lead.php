<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

require_method('POST');
$data = request_json();

$email = strtolower(trim((string) ($data['email'] ?? '')));
$source = limit_text((string) ($data['source'] ?? 'blog_lead_magnet'), 100);

if ($email === '' || strlen($email) > 190 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    json_error('Masukkan alamat email yang valid.', 422);
}
if ($source === '') {
    $source = 'blog_lead_magnet';
}

$pdo = db();
$stmt = $pdo->prepare('INSERT INTO blog_leads (email, source) VALUES (?, ?) ON DUPLICATE KEY UPDATE source = VALUES(source)');
$stmt->execute([$email, $source]);

json_response([
    'ok' => true,
    'stored' => true,
    'email' => $email,
]);
