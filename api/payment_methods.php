<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';
require __DIR__ . '/payments_lib.php';

require_method('GET');
$user = require_verified_user();

$cfg = payment_config();
$configured = payment_is_configured();
$methods = [];
$error = '';
if (!$configured) {
    $error = payment_missing_config_message();
} else {
    try {
        $methods = payment_get_methods();
        if (!$methods) {
            $error = 'Belum ada metode pembayaran aktif di akun WijayaPay.';
        }
    } catch (Throwable $e) {
        $error = $e->getMessage();
    }
}

json_response([
    'ok' => true,
    'provider' => (string) ($cfg['provider'] ?? 'wijayapay'),
    'environment' => (string) ($cfg['environment'] ?? 'sandbox'),
    'configured' => $configured,
    'premiumPrice' => payment_premium_price(),
    'methods' => $methods,
    'error' => $error,
]);
