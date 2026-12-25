<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

require_method('POST');
$data = request_json();

$rawToken = trim((string) ($data['token'] ?? ''));
$password = (string) ($data['password'] ?? '');

if (strlen($password) < 8) {
    json_error('Password minimal 8 karakter.', 422);
}

$token = find_auth_token($rawToken, 'reset_password');
if (!$token) {
    json_error('Link reset tidak valid atau sudah kedaluwarsa.', 422);
}

$pdo = db();
$passwordHash = password_hash($password, PASSWORD_DEFAULT);

$pdo->beginTransaction();
try {
    $stmt = $pdo->prepare('UPDATE users SET password_hash = ?, email_verified_at = IFNULL(email_verified_at, NOW()) WHERE id = ?');
    $stmt->execute([$passwordHash, (int) $token['user_id']]);
    consume_auth_token((int) $token['id']);
    invalidate_auth_tokens((int) $token['user_id'], 'reset_password');
    $pdo->commit();
} catch (Throwable $e) {
    $pdo->rollBack();
    throw $e;
}

json_response(['ok' => true, 'message' => 'Password berhasil diperbarui. Silakan masuk.']);
