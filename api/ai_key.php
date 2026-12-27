<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
if ($method === 'GET') {
    $user = require_premium();
    json_response([
        'ok' => true,
        'providers' => ai_providers_for_user((int) $user['id']),
    ]);
}
if ($method !== 'POST') {
    json_error('Metode tidak diizinkan.', 405);
}

$user = require_premium();
$data = request_json();
$action = strtolower(trim((string) ($data['action'] ?? '')));
$providerId = strtolower(trim((string) ($data['provider'] ?? 'gemini')));
if ($providerId === '') {
    $providerId = 'gemini';
}
$providers = app_config()['ai']['providers'] ?? [];
if (!isset($providers[$providerId]) || empty($providers[$providerId]['enabled'])) {
    json_error('Provider AI tidak tersedia.', 422);
}
$label = (string) ($providers[$providerId]['label'] ?? ucfirst($providerId));
$pdo = db();

if ($action === 'save') {
    $apiKey = trim((string) ($data['apiKey'] ?? ''));
    $apiKey = preg_replace('/\s+/', '', $apiKey) ?? '';
    if (strlen($apiKey) < 8 || strlen($apiKey) > 500 || !preg_match('/^[A-Za-z0-9._-]+$/', $apiKey)) {
        json_error('Format API key tidak valid.', 422);
    }
    try {
        $encrypted = encrypt_secret($apiKey);
    } catch (Throwable $e) {
        json_error($e->getMessage(), 500);
    }
    $last4 = substr($apiKey, -4);
    $stmt = $pdo->prepare(
        'INSERT INTO user_api_keys (user_id, provider, key_encrypted, key_last4)
         VALUES (?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE
            key_encrypted = VALUES(key_encrypted),
            key_last4 = VALUES(key_last4)'
    );
    $stmt->execute([(int) $user['id'], $providerId, $encrypted, $last4]);
    json_response([
        'ok' => true,
        'message' => 'API key ' . $label . ' berhasil disimpan.',
        'providers' => ai_providers_for_user((int) $user['id']),
    ]);
}

if ($action === 'delete') {
    $stmt = $pdo->prepare('DELETE FROM user_api_keys WHERE user_id = ? AND provider = ?');
    $stmt->execute([(int) $user['id'], $providerId]);
    json_response([
        'ok' => true,
        'message' => 'API key ' . $label . ' dihapus.',
        'providers' => ai_providers_for_user((int) $user['id']),
    ]);
}

json_error('Aksi tidak dikenal.', 422);
