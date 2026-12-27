<?php
declare(strict_types=1);

return [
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
    'app_url' => '',
    'email_verification_ttl' => 86400,
    'password_reset_ttl' => 3600,
    'auth_token_cooldown' => 60,
    'security' => [
        'secret_key' => getenv('UMKM_AI_SECRET') ?: 'bisnisasisten-local-secret-key-2026',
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
        'provider' => 'wijayapay',
        'environment' => getenv('WIJAYAPAY_ENV') ?: 'sandbox',
        'base_url' => getenv('WIJAYAPAY_BASE_URL') ?: 'https://gateway.wijayapay.com/api',
        'code_merchant' => getenv('WIJAYAPAY_CODE_MERCHANT') ?: '',
        'api_key' => getenv('WIJAYAPAY_API_KEY') ?: '',
        'callback_url' => getenv('WIJAYAPAY_CALLBACK_URL') ?: '',
        'premium_price' => 59000,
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
