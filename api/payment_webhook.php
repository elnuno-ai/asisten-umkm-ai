<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';
require __DIR__ . '/payments_lib.php';

require_method('POST');

function payment_webhook_respond(int $status, array $body): void {
    if (ob_get_level() > 0) {
        ob_clean();
    }
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($body);
    exit;
}

$rawBody = file_get_contents('php://input');
$payload = is_string($rawBody) && trim($rawBody) !== '' ? json_decode($rawBody, true) : null;
if (!is_array($payload)) {
    payment_webhook_respond(400, ['status' => false, 'message' => 'Payload tidak valid.']);
}

$cfg = payment_config();
if (!payment_is_configured()) {
    payment_webhook_respond(503, ['status' => false, 'message' => 'Pembayaran belum dikonfigurasi.']);
}

$data = is_array($payload['data'] ?? null) ? $payload['data'] : [];
$refId = trim((string) ($data['ref_id'] ?? ''));
$received = trim((string) ($_SERVER['HTTP_X_SIGNATURE'] ?? ''));
$codeMerchant = trim((string) $cfg['code_merchant']);
$apiKey = trim((string) $cfg['api_key']);
$expected = payment_wijayapay_signature($codeMerchant, $apiKey, $refId);
if ($refId === '' || $received === '' || !hash_equals($expected, $received)) {
    payment_webhook_respond(401, ['status' => false, 'message' => 'Signature tidak valid.']);
}

$status = strtolower(trim((string) ($payload['status'] ?? '')));
try {
    $updated = payment_apply_status($refId, $status, $data, $payload, true);
} catch (DomainException $e) {
    payment_webhook_respond(422, ['status' => false, 'message' => $e->getMessage()]);
} catch (Throwable $e) {
    error_log('[umkm-ai] Payment webhook failed: ' . $e->getMessage());
    payment_webhook_respond(500, ['status' => false, 'message' => 'Gagal memproses webhook.']);
}
if (!$updated) {
    payment_webhook_respond(404, ['status' => false, 'message' => 'Transaksi tidak ditemukan.']);
}

payment_webhook_respond(200, ['status' => true]);
