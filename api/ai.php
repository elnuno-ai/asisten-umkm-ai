<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

function call_gemini_provider(array $provider, string $prompt, string $profileContext): array {
    $model = (string) ($provider['model'] ?? 'gemini-2.5-flash');
    $apiKey = (string) ($provider['api_key'] ?? '');
    $url = 'https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode($model) . ':generateContent?key=' . rawurlencode($apiKey);

    $body = [
        'contents' => [
            ['role' => 'user', 'parts' => [['text' => $prompt]]],
        ],
        'generationConfig' => [
            'temperature' => 0.7,
            'maxOutputTokens' => 2048,
        ],
    ];
    if ($profileContext !== '') {
        $body['systemInstruction'] = ['parts' => [['text' => $profileContext]]];
    }

    $ch = curl_init($url);
    if ($ch === false) {
        throw new RuntimeException('Layanan AI tidak dapat dihubungi.');
    }
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        CURLOPT_POSTFIELDS => json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 60,
        CURLOPT_CONNECTTIMEOUT => 15,
    ]);

    $response = curl_exec($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);

    if ($response === false) {
        throw new RuntimeException('Gagal menghubungi layanan AI. Coba lagi beberapa saat.');
    }

    $decoded = json_decode((string) $response, true);
    if ($httpCode === 429) {
        throw new RuntimeException('Kuota layanan AI sedang penuh. Coba beberapa saat lagi.');
    }
    if ($httpCode === 401 || $httpCode === 403) {
        throw new RuntimeException('API key layanan AI tidak valid atau tidak memiliki akses.');
    }
    if ($httpCode < 200 || $httpCode >= 300) {
        $message = is_array($decoded) ? (string) ($decoded['error']['message'] ?? '') : '';
        if ($message !== '') {
            throw new RuntimeException('Layanan AI menolak permintaan: ' . limit_text($message, 300));
        }
        throw new RuntimeException('Layanan AI sedang bermasalah. Coba lagi beberapa saat.');
    }

    $candidates = is_array($decoded) ? ($decoded['candidates'] ?? []) : [];
    $parts = $candidates[0]['content']['parts'] ?? [];
    $textParts = [];
    if (is_array($parts)) {
        foreach ($parts as $part) {
            if (isset($part['text'])) {
                $textParts[] = (string) $part['text'];
            }
        }
    }
    $text = trim(implode('', $textParts));
    if ($text === '') {
        throw new RuntimeException('Layanan AI tidak mengembalikan teks. Coba ubah prompt kamu.');
    }

    return ['text' => $text, 'model' => $model];
}

require_method('POST');
$user = require_premium();
$data = request_json();

$providerId = strtolower(trim((string) ($data['provider'] ?? 'gemini')));
$prompt = trim((string) ($data['prompt'] ?? ''));

if ($providerId === '') {
    $providerId = 'gemini';
}
if ($prompt === '') {
    json_error('Prompt tidak boleh kosong.', 422);
}
if (strlen($prompt) > 20000) {
    json_error('Prompt terlalu panjang. Ringkas isian terlebih dahulu.', 422);
}

$providers = app_config()['ai']['providers'] ?? [];
if (!isset($providers[$providerId]) || empty($providers[$providerId]['enabled'])) {
    json_error('Provider AI tidak tersedia.', 422);
}
$provider = $providers[$providerId];
$label = (string) ($provider['label'] ?? ucfirst($providerId));
$userApiKey = get_user_api_key((int) $user['id'], $providerId);
$serverApiKey = trim((string) ($provider['api_key'] ?? ''));
$apiKey = ($userApiKey !== null && $userApiKey !== '') ? $userApiKey : $serverApiKey;
if ($apiKey === '') {
    json_error('API key ' . $label . ' belum tersedia. Atur API Key AI kamu lewat tombol API Key (khusus Premium) atau isi api/config.php.', 503, ['code' => 'ai_key_missing']);
}
$provider['api_key'] = $apiKey;
$keySource = ($userApiKey !== null && $userApiKey !== '') ? 'user' : 'server';

$pdo = db();
$maxPerHour = (int) (app_config()['ai']['max_per_hour'] ?? 30);
$rateStmt = $pdo->prepare('SELECT COUNT(*) FROM ai_history WHERE user_id = ? AND created_at >= (NOW() - INTERVAL 1 HOUR)');
$rateStmt->execute([$user['id']]);
if ((int) $rateStmt->fetchColumn() >= $maxPerHour) {
    json_error('Batas penggunaan AI per jam tercapai. Coba lagi nanti.', 429);
}

$handlers = [
    'gemini' => 'call_gemini_provider',
];
if (!isset($handlers[$providerId])) {
    json_error('Provider AI belum didukung.', 501);
}

$profileContext = build_profile_context(get_profile($user['id']));
try {
    $result = $handlers[$providerId]($provider, $prompt, $profileContext);
} catch (RuntimeException $e) {
    json_error($e->getMessage(), 502);
}

$model = (string) ($result['model'] ?? $provider['model'] ?? '');
$text = (string) ($result['text'] ?? '');

$history = $pdo->prepare('INSERT INTO ai_history (user_id, provider, model, prompt, response) VALUES (?, ?, ?, ?, ?)');
$history->execute([$user['id'], $providerId, $model, $prompt, $text]);

json_response([
    'ok' => true,
    'provider' => $providerId,
    'model' => $model,
    'text' => $text,
    'keySource' => $keySource,
]);
