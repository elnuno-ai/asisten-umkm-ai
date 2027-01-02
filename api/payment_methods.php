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
$requiresPhone = false;
if (!$configured) {
    $error = payment_missing_config_message();
} else {
    try {
        $methods = payment_get_methods();
        $requiresPhone = payment_requires_phone();
        if (!$methods) {
            $error = 'Belum ada metode pembayaran aktif di akun ' . payment_provider_label() . '.';
        }
    } catch (DomainException $e) {
        $error = $e->getMessage();
    } catch (Throwable $e) {
        $error = $e->getMessage();
    }
}

json_response([
    'ok' => true,
    'provider' => payment_provider(),
    'providerLabel' => payment_provider_label(),
    'environment' => (string) ($cfg['environment'] ?? 'production'),
    'configured' => $configured,
    'premiumPrice' => payment_premium_price(),
    'requiresPhone' => $requiresPhone,
    'methods' => $methods,
    'error' => $error,
]);
