<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

$isCli = PHP_SAPI === 'cli';
$remote = $_SERVER['REMOTE_ADDR'] ?? '';
if (!$isCli && !in_array($remote, ['127.0.0.1', '::1'], true)) {
    json_error('Setup hanya dapat dijalankan dari localhost.', 403);
}

$cfg = app_config()['db'];
if (!preg_match('/^[A-Za-z0-9_]+$/', (string) $cfg['name'])) {
    json_error('Nama database pada api/config.php tidak valid.', 500);
}

try {
    $serverDsn = sprintf('mysql:host=%s;port=%d;charset=%s', $cfg['host'], (int) $cfg['port'], $cfg['charset']);
    $serverPdo = new PDO($serverDsn, $cfg['user'], $cfg['pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $dbName = '`' . $cfg['name'] . '`';
    $serverPdo->exec("CREATE DATABASE IF NOT EXISTS {$dbName} CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
} catch (Throwable $e) {
    error_log('[umkm-ai] Setup database failed: ' . $e->getMessage());
    $detail = $isCli ? ': ' . $e->getMessage() : '';
    json_error('Gagal membuat database. Pastikan MySQL XAMPP aktif dan kredensial api/config.php benar' . $detail, 500);
}

$pdo = db();
$schema = file_get_contents(__DIR__ . '/schema.sql');
if ($schema === false) {
    json_error('File api/schema.sql tidak ditemukan.', 500);
}

$schema = preg_replace('/^\s*--.*$/m', '', $schema) ?? $schema;
$statements = array_filter(array_map('trim', explode(';', $schema)));
foreach ($statements as $statement) {
    if ($statement !== '') {
        $pdo->exec($statement);
    }
}

$emailVerifiedColumn = $pdo->query("SHOW COLUMNS FROM users LIKE 'email_verified_at'")->fetch();
if (!$emailVerifiedColumn) {
    $pdo->exec('ALTER TABLE users ADD COLUMN email_verified_at TIMESTAMP NULL DEFAULT NULL AFTER referred_by_code');
    $pdo->exec('UPDATE users SET email_verified_at = created_at WHERE email_verified_at IS NULL');
}

$tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
json_response([
    'ok' => true,
    'database' => $cfg['name'],
    'tables' => $tables,
    'message' => 'Database siap digunakan.',
]);
