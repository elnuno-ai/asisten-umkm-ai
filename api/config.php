<?php
declare(strict_types=1);

$config = [
    'db' => [
        'host' => '127.0.0.1',
        'port' => 3306,
        'name' => 'umkm_ai',
        'user' => 'root',
        'pass' => '',
        'charset' => 'utf8mb4',
    ],
    'license_code' => 'UMKM2026',
    'affiliate_commission' => 20000,
    'app_url' => getenv('APP_URL') ?: '',
    'api_url' => getenv('API_URL') ?: '',
    'email_verification_ttl' => 86400,
    'password_reset_ttl' => 3600,
    'auth_token_cooldown' => 60,
    'security' => [
        'secret_key' => getenv('UMKM_AI_SECRET') ?: 'bisnisasisten-local-secret-key-2026',
        'cors_allowed_origins' => array_values(array_filter(array_map('trim', explode(',', getenv('UMKM_CORS_ORIGINS') ?: 'https://www.bisnisasisten.com,https://bisnisasisten.com')))),
    ],
    'mail' => [
        'mode' => 'log',
        'host' => 'smtp.gmail.com',
        'port' => 587,
        'secure' => 'tls',
        'username' => '',
        'password' => '',
        'from_email' => 'no-reply@umkm-ai.local',
        'from_name' => 'Asisten UMKM AI',
        'log_file' => __DIR__ . '/mail.log',
    ],
    'payment' => [
        'provider' => getenv('PAYMENT_PROVIDER') ?: 'lynk',
        'environment' => getenv('PAYMENT_ENV') ?: getenv('WIJAYAPAY_ENV') ?: 'production',
        'base_url' => getenv('WIJAYAPAY_BASE_URL') ?: 'https://gateway.wijayapay.com/api',
        'code_merchant' => getenv('WIJAYAPAY_CODE_MERCHANT') ?: '',
        'api_key' => getenv('WIJAYAPAY_API_KEY') ?: '',
        'callback_url' => getenv('WIJAYAPAY_CALLBACK_URL') ?: '',
        'premium_price' => 59000,
        'lynk' => [
            'base_url' => getenv('LYNK_BASE_URL') ?: 'https://api.lynk.id',
            'api_key' => getenv('LYNK_API_KEY') ?: '',
            'merchant_key' => getenv('LYNK_MERCHANT_KEY') ?: '',
            'block_id' => getenv('LYNK_BLOCK_ID') ?: '',
        ],
    ],
    'ai' => [
        'max_per_hour' => 30,
        'providers' => [
            'gemini' => [
                'enabled' => true,
                'label' => 'Gemini',
                'model' => 'gemini-2.5-flash',
                'api_key' => getenv('GEMINI_API_KEY') ?: '',
            ],
        ],
    ],
];

$localConfigFile = __DIR__ . '/config.local.php';
if (is_file($localConfigFile)) {
    $localConfig = require $localConfigFile;
    if (is_array($localConfig)) {
        $isList = static function (array $value): bool {
            return $value === [] || array_keys($value) === range(0, count($value) - 1);
        };
        $mergeConfig = static function (array $base, array $override) use (&$mergeConfig, $isList): array {
            foreach ($override as $key => $value) {
                if (is_array($value) && isset($base[$key]) && is_array($base[$key]) && !$isList($value)) {
                    $base[$key] = $mergeConfig($base[$key], $value);
                } else {
                    $base[$key] = $value;
                }
            }
            return $base;
        };
        $config = $mergeConfig($config, $localConfig);
    }
}

return $config;
