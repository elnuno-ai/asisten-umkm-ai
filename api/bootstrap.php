<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli' && isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === realpath(__FILE__)) {
    http_response_code(404);
    exit;
}

ini_set('display_errors', '0');
error_reporting(E_ALL);
if (PHP_SAPI !== 'cli' && ob_get_level() === 0) {
    ob_start();
}

function app_config(): array {
    static $config = null;
    if ($config === null) {
        $config = require __DIR__ . '/config.php';
    }
    return $config;
}

function json_response(array $data, int $status = 200): void {
    if (ob_get_level() > 0) {
        ob_clean();
    }
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function json_error(string $message, int $status = 400, array $extra = []): void {
    json_response(array_merge(['ok' => false, 'error' => $message], $extra), $status);
}

function require_method(string $method): void {
    $actual = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    if ($actual !== strtoupper($method)) {
        json_error('Metode tidak diizinkan.', 405);
    }
}

function request_json(): array {
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') {
        return [];
    }
    $data = json_decode($raw, true);
    if (!is_array($data)) {
        json_error('Format data tidak valid.', 400);
    }
    return $data;
}

function db(): PDO {
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    $cfg = app_config()['db'];
    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=%s',
        $cfg['host'],
        (int) $cfg['port'],
        $cfg['name'],
        $cfg['charset']
    );
    try {
        $pdo = new PDO($dsn, $cfg['user'], $cfg['pass'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    } catch (Throwable $e) {
        error_log('[umkm-ai] DB connection failed: ' . $e->getMessage());
        json_error('Database belum siap. Jalankan api/setup.php terlebih dahulu.', 500);
    }
    return $pdo;
}

function start_session(): void {
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_name('UMKM_AI_SESSION');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'secure' => $secure,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function limit_text(string $text, int $max): string {
    $text = trim($text);
    if (function_exists('mb_substr')) {
        return mb_substr($text, 0, $max, 'UTF-8');
    }
    return substr($text, 0, $max);
}

function app_base_url(): string {
    $configured = trim((string) (app_config()['app_url'] ?? ''));
    if ($configured !== '') {
        return rtrim($configured, '/');
    }
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $script = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? '/api/x.php'));
    $baseDir = str_replace('\\', '/', dirname(dirname($script)));
    if ($baseDir === '/' || $baseDir === '.' || $baseDir === '') {
        $baseDir = '';
    }
    return $scheme . '://' . $host . rtrim($baseDir, '/');
}

function api_base_url(): string {
    $configured = trim((string) (app_config()['api_url'] ?? ''));
    if ($configured !== '') {
        return rtrim($configured, '/');
    }
    return app_base_url() . '/api';
}

function apply_cors_policy(): void {
    if (PHP_SAPI === 'cli') {
        return;
    }
    $origin = trim((string) ($_SERVER['HTTP_ORIGIN'] ?? ''));
    if ($origin !== '') {
        header('Vary: Origin');
        $allowed = app_config()['security']['cors_allowed_origins'] ?? [];
        if (!is_array($allowed)) {
            $allowed = [];
        }
        $normalizedOrigin = rtrim($origin, '/');
        foreach ($allowed as $item) {
            if (rtrim(trim((string) $item), '/') === $normalizedOrigin) {
                header('Access-Control-Allow-Origin: ' . $normalizedOrigin);
                header('Access-Control-Allow-Credentials: true');
                header('Access-Control-Allow-Headers: Content-Type, X-CSRF-Token, Accept');
                header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
                header('Access-Control-Max-Age: 600');
                break;
            }
        }
    }
    if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) === 'OPTIONS') {
        http_response_code(204);
        exit;
    }
}

apply_cors_policy();

function map_user(array $row): array {
    $verifiedAt = $row['email_verified_at'] ?? null;
    return [
        'id' => (int) $row['id'],
        'name' => (string) $row['name'],
        'email' => (string) $row['email'],
        'plan' => $row['plan'] === 'premium' ? 'premium' : 'free',
        'referralCode' => (string) $row['referral_code'],
        'referredBy' => $row['referred_by_code'] !== null ? (string) $row['referred_by_code'] : null,
        'emailVerified' => !empty($verifiedAt),
        'emailVerifiedAt' => !empty($verifiedAt) ? (string) $verifiedAt : null,
        'createdAt' => (string) $row['created_at'],
    ];
}

function current_user(): ?array {
    start_session();
    $userId = $_SESSION['user_id'] ?? null;
    if (!$userId) {
        return null;
    }
    $stmt = db()->prepare("SELECT id, name, email, plan, referral_code, referred_by_code, email_verified_at, created_at FROM users WHERE id = ? AND status = 'active' LIMIT 1");
    $stmt->execute([(int) $userId]);
    $row = $stmt->fetch();
    if (!$row) {
        unset($_SESSION['user_id']);
        return null;
    }
    return map_user($row);
}

function require_user(): array {
    $user = current_user();
    if (!$user) {
        json_error('Silakan masuk terlebih dahulu.', 401);
    }
    return $user;
}

function require_verified_user(): array {
    $user = require_user();
    if (!$user['emailVerified']) {
        json_error('Verifikasi email terlebih dahulu.', 403, ['code' => 'email_unverified']);
    }
    return $user;
}

function require_premium(): array {
    $user = require_verified_user();
    if ($user['plan'] !== 'premium') {
        json_error('Fitur ini khusus pengguna Premium.', 403, ['code' => 'premium_required']);
    }
    return $user;
}

function ai_providers_public(): array {
    $providers = app_config()['ai']['providers'] ?? [];
    $result = [];
    foreach ($providers as $id => $provider) {
        if (empty($provider['enabled'])) {
            continue;
        }
        $result[] = [
            'id' => (string) $id,
            'label' => (string) ($provider['label'] ?? ucfirst((string) $id)),
            'model' => (string) ($provider['model'] ?? ''),
            'configured' => !empty($provider['api_key']),
        ];
    }
    return $result;
}

function app_secret_key(): string {
    $secret = trim((string) (app_config()['security']['secret_key'] ?? ''));
    if ($secret === '') {
        $secret = 'bisnisasisten-local-secret-key-2026';
    }
    return hash('sha256', $secret, true);
}

function encrypt_secret(string $plain): string {
    if (!function_exists('openssl_encrypt')) {
        throw new RuntimeException('Ekstensi OpenSSL PHP diperlukan untuk menyimpan API key.');
    }
    $iv = random_bytes(12);
    $tag = '';
    $cipher = openssl_encrypt($plain, 'aes-256-gcm', app_secret_key(), OPENSSL_RAW_DATA, $iv, $tag, '', 16);
    if ($cipher === false) {
        throw new RuntimeException('Gagal mengenkripsi API key.');
    }
    return base64_encode($iv . $tag . $cipher);
}

function decrypt_secret(string $encoded): string {
    if (!function_exists('openssl_decrypt')) {
        return '';
    }
    $raw = base64_decode($encoded, true);
    if ($raw === false || strlen($raw) < 28) {
        return '';
    }
    $iv = substr($raw, 0, 12);
    $tag = substr($raw, 12, 16);
    $cipher = substr($raw, 28);
    $plain = openssl_decrypt($cipher, 'aes-256-gcm', app_secret_key(), OPENSSL_RAW_DATA, $iv, $tag);
    return $plain === false ? '' : $plain;
}

function get_user_api_key(int $userId, string $provider): ?string {
    $stmt = db()->prepare('SELECT key_encrypted FROM user_api_keys WHERE user_id = ? AND provider = ? LIMIT 1');
    $stmt->execute([$userId, $provider]);
    $encrypted = $stmt->fetchColumn();
    if (!$encrypted) {
        return null;
    }
    $plain = decrypt_secret((string) $encrypted);
    return $plain !== '' ? $plain : null;
}

function ai_providers_for_user(?int $userId = null): array {
    $providers = app_config()['ai']['providers'] ?? [];
    $userKeys = [];
    if ($userId !== null) {
        $stmt = db()->prepare('SELECT provider, key_last4 FROM user_api_keys WHERE user_id = ?');
        $stmt->execute([$userId]);
        foreach ($stmt->fetchAll() as $row) {
            $userKeys[(string) $row['provider']] = (string) $row['key_last4'];
        }
    }
    $result = [];
    foreach ($providers as $id => $provider) {
        if (empty($provider['enabled'])) {
            continue;
        }
        $providerId = (string) $id;
        $serverConfigured = !empty($provider['api_key']);
        $hasUserKey = array_key_exists($providerId, $userKeys);
        $result[] = [
            'id' => $providerId,
            'label' => (string) ($provider['label'] ?? ucfirst($providerId)),
            'model' => (string) ($provider['model'] ?? ''),
            'configured' => $serverConfigured || $hasUserKey,
            'serverConfigured' => $serverConfigured,
            'userKeyConfigured' => $hasUserKey,
            'userKeyLast4' => $hasUserKey ? $userKeys[$providerId] : '',
        ];
    }
    return $result;
}

function profile_from_row(?array $row): array {
    if (!$row) {
        return [
            'namaBisnis' => '',
            'jenisUsaha' => '',
            'lokasi' => '',
            'targetPembeli' => '',
            'produkUtama' => '',
            'hargaJual' => '',
            'keunggulan' => '',
            'toneKomunikasi' => '',
            'channel' => '',
        ];
    }
    return [
        'namaBisnis' => (string) $row['nama_bisnis'],
        'jenisUsaha' => (string) $row['jenis_usaha'],
        'lokasi' => (string) $row['lokasi'],
        'targetPembeli' => (string) $row['target_pembeli'],
        'produkUtama' => (string) $row['produk_utama'],
        'hargaJual' => (string) ($row['harga_jual'] ?? ''),
        'keunggulan' => (string) ($row['keunggulan'] ?? ''),
        'toneKomunikasi' => (string) $row['tone_komunikasi'],
        'channel' => (string) ($row['channel'] ?? ''),
    ];
}

function get_profile(int $userId): array {
    $stmt = db()->prepare('SELECT nama_bisnis, jenis_usaha, lokasi, target_pembeli, produk_utama, harga_jual, keunggulan, channel, tone_komunikasi FROM business_profiles WHERE user_id = ? LIMIT 1');
    $stmt->execute([$userId]);
    return profile_from_row($stmt->fetch() ?: null);
}

function build_profile_context(array $profile): string {
    $fields = [
        'Nama bisnis' => 'namaBisnis',
        'Jenis usaha' => 'jenisUsaha',
        'Lokasi/area' => 'lokasi',
        'Target pembeli' => 'targetPembeli',
        'Produk utama' => 'produkUtama',
        'Harga jual rata-rata' => 'hargaJual',
        'Keunggulan utama/USP' => 'keunggulan',
        'Tone komunikasi' => 'toneKomunikasi',
        'Channel utama/medsos' => 'channel',
    ];
    $lines = [];
    foreach ($fields as $label => $key) {
        $value = trim((string) ($profile[$key] ?? ''));
        if ($value !== '') {
            $lines[] = '- ' . $label . ': ' . $value;
        }
    }
    if (!$lines) {
        return '';
    }
    return "Profil bisnis pengguna (gunakan sebagai konteks agar jawaban lebih relevan dan spesifik):\n" . implode("\n", $lines);
}

function generate_referral_code(string $name, PDO $pdo): string {
    $base = strtoupper(preg_replace('/[^a-zA-Z0-9]/', '', $name) ?? '');
    $base = substr($base, 0, 6);
    if ($base === '') {
        $base = 'UMKM';
    }
    $stmt = $pdo->prepare('SELECT 1 FROM users WHERE referral_code = ? LIMIT 1');
    for ($i = 0; $i < 10; $i++) {
        $code = $base . random_int(100, 999);
        $stmt->execute([$code]);
        if (!$stmt->fetchColumn()) {
            return $code;
        }
    }
    return 'UMKM' . bin2hex(random_bytes(4));
}

function issue_auth_token(int $userId, string $type, int $ttlSeconds): string {
    $pdo = db();
    $rawToken = bin2hex(random_bytes(32));
    $tokenHash = hash('sha256', $rawToken);
    $ttl = max(60, $ttlSeconds);

    $markUsed = $pdo->prepare('UPDATE auth_tokens SET used_at = NOW() WHERE user_id = ? AND type = ? AND used_at IS NULL');
    $markUsed->execute([$userId, $type]);

    $cleanup = $pdo->prepare('DELETE FROM auth_tokens WHERE expires_at < (NOW() - INTERVAL 1 DAY)');
    $cleanup->execute();

    $insert = $pdo->prepare("INSERT INTO auth_tokens (user_id, type, token_hash, expires_at) VALUES (?, ?, ?, DATE_ADD(NOW(), INTERVAL {$ttl} SECOND))");
    $insert->execute([$userId, $type, $tokenHash]);

    return $rawToken;
}

function find_auth_token(string $rawToken, string $type): ?array {
    if ($rawToken === '') {
        return null;
    }
    $tokenHash = hash('sha256', $rawToken);
    $stmt = db()->prepare(
        'SELECT t.id, t.user_id, t.expires_at, u.name, u.email
         FROM auth_tokens t
         JOIN users u ON u.id = t.user_id
         WHERE t.token_hash = ? AND t.type = ? AND t.used_at IS NULL AND t.expires_at > NOW()
         LIMIT 1'
    );
    $stmt->execute([$tokenHash, $type]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function consume_auth_token(int $tokenId): void {
    $stmt = db()->prepare('UPDATE auth_tokens SET used_at = NOW() WHERE id = ? AND used_at IS NULL');
    $stmt->execute([$tokenId]);
}

function invalidate_auth_tokens(int $userId, string $type): void {
    $stmt = db()->prepare('UPDATE auth_tokens SET used_at = NOW() WHERE user_id = ? AND type = ? AND used_at IS NULL');
    $stmt->execute([$userId, $type]);
}

function auth_token_cooldown_remaining(int $userId, string $type): int {
    $cooldown = max(0, (int) (app_config()['auth_token_cooldown'] ?? 60));
    if ($cooldown === 0) {
        return 0;
    }
    $stmt = db()->prepare(
        'SELECT COALESCE(GREATEST(0, ? - TIMESTAMPDIFF(SECOND, MAX(created_at), NOW())), 0)
         FROM auth_tokens WHERE user_id = ? AND type = ?'
    );
    $stmt->execute([$cooldown, $userId, $type]);
    return (int) $stmt->fetchColumn();
}

set_exception_handler(function (Throwable $e): void {
    error_log('[umkm-ai] Unhandled: ' . $e->getMessage());
    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, '[umkm-ai] ' . $e->getMessage() . PHP_EOL);
        exit(1);
    }
    if (!headers_sent()) {
        json_error('Terjadi kesalahan pada server.', 500);
    }
    exit;
});

if (PHP_SAPI !== 'cli') {
    start_session();
}
