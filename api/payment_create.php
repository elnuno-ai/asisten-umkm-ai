<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';
require __DIR__ . '/payments_lib.php';

require_method('POST');
$user = require_verified_user();

if ($user['plan'] === 'premium') {
    json_error('Akun kamu sudah Premium.', 409, ['code' => 'already_premium']);
}
$cfg = payment_config();
if (!payment_is_configured()) {
    json_error(payment_missing_config_message(), 503, ['code' => 'payment_unconfigured']);
}

$data = request_json();
$methodCode = trim((string) ($data['method'] ?? $data['code_payment'] ?? ''));
if ($methodCode === '') {
    json_error('Pilih metode pembayaran terlebih dahulu.', 422);
}
$phone = trim((string) ($data['phone'] ?? ''));

$price = payment_premium_price();
try {
    $methods = payment_get_methods();
} catch (DomainException $e) {
    json_error($e->getMessage(), 422, ['code' => 'payment_config']);
} catch (Throwable $e) {
    json_error($e->getMessage(), 502, ['code' => 'payment_gateway']);
}
$selected = null;
foreach ($methods as $method) {
    if (strcasecmp((string) $method['code'], $methodCode) === 0) {
        $selected = $method;
        break;
    }
}
if (!$selected) {
    json_error('Metode pembayaran tidak tersedia atau tidak aktif.', 422, ['code' => 'payment_method_invalid']);
}
if (!empty($selected['minTrx']) && $price < (int) $selected['minTrx']) {
    json_error('Nominal di bawah batas minimum metode pembayaran.', 422);
}
if (!empty($selected['maxTrx']) && $price > (int) $selected['maxTrx']) {
    json_error('Nominal di atas batas maksimum metode pembayaran.', 422);
}

$refId = 'INV-' . date('YmdHis') . '-' . strtoupper(bin2hex(random_bytes(3)));
try {
    $checkout = payment_create_checkout($refId, $selected, $price, $user, $phone);
} catch (DomainException $e) {
    json_error($e->getMessage(), 422, ['code' => 'payment_config']);
} catch (Throwable $e) {
    json_error($e->getMessage(), 502, ['code' => 'payment_gateway']);
}

$pdo = db();
$insert = $pdo->prepare(
    "INSERT INTO payment_transactions
        (user_id, provider, ref_id, method_code, method_name, amount, total_bayar, total_fee, status, trx_reference, payment_payload, expires_at, raw_response)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending', ?, ?, ?, ?)"
);
$insert->execute([
    (int) $user['id'],
    payment_provider(),
    $refId,
    (string) $selected['code'],
    limit_text((string) $checkout['method_name'], 120),
    $price,
    (int) $checkout['total_bayar'],
    (int) $checkout['total_fee'],
    limit_text((string) $checkout['trx_reference'], 120),
    json_encode($checkout['payment_payload'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
    $checkout['expires_at'],
    json_encode($checkout['raw_response'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
]);

$fetch = $pdo->prepare(
    'SELECT t.*, u.name AS user_name, u.email AS user_email
     FROM payment_transactions t JOIN users u ON u.id = t.user_id
     WHERE t.ref_id = ? LIMIT 1'
);
$fetch->execute([$refId]);
$row = $fetch->fetch();

json_response([
    'ok' => true,
    'message' => 'Tagihan pembayaran berhasil dibuat.',
    'transaction' => payment_map_transaction($row),
]);
