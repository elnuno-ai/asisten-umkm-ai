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

$price = payment_premium_price();
try {
    $methods = payment_get_methods();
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
    $response = payment_wijayapay_create($refId, (string) $selected['code'], $price);
} catch (Throwable $e) {
    json_error($e->getMessage(), 502, ['code' => 'payment_gateway']);
}

$gatewayData = $response['data'];
$totalBayar = (int) ($gatewayData['total_bayar'] ?? $price);
$totalFee = (int) ($gatewayData['total_fee'] ?? 0);
$methodName = (string) ($gatewayData['payment_name'] ?? $gatewayData['payment_method'] ?? $selected['name']);
$trxReference = (string) ($gatewayData['trx_reference'] ?? '');
$expiredRaw = trim((string) ($gatewayData['expired'] ?? ''));
$expiresAt = null;
if ($expiredRaw !== '') {
    $dt = DateTime::createFromFormat('Y-m-d H:i:s', $expiredRaw, new DateTimeZone('Asia/Jakarta'));
    if ($dt) {
        $dt->setTimezone(new DateTimeZone(date_default_timezone_get()));
        $expiresAt = $dt->format('Y-m-d H:i:s');
    }
}
$payload = [];
$allowedPayloadKeys = [
    'payment_name', 'payment_method', 'total_bayar', 'total_fee', 'total_diterima',
    'ref_id', 'trx_reference', 'expired', 'tutorial_pembayaran', 'callback_url',
    'qr_image', 'qr_string', 'nomor_va', 'nomor_pembayaran',
];
foreach ($allowedPayloadKeys as $key) {
    if (array_key_exists($key, $gatewayData)) {
        $payload[$key] = $gatewayData[$key];
    }
}

$pdo = db();
$insert = $pdo->prepare(
    "INSERT INTO payment_transactions
        (user_id, provider, ref_id, method_code, method_name, amount, total_bayar, total_fee, status, trx_reference, payment_payload, expires_at, raw_response)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending', ?, ?, ?, ?)"
);
$insert->execute([
    (int) $user['id'],
    (string) ($cfg['provider'] ?? 'wijayapay'),
    $refId,
    (string) $selected['code'],
    limit_text($methodName, 120),
    $price,
    $totalBayar,
    $totalFee,
    limit_text($trxReference, 120),
    json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
    $expiresAt,
    json_encode($response, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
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
