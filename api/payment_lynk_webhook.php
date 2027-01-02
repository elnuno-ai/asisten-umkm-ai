<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';
require __DIR__ . '/payments_lib.php';

require_method('POST');

function payment_lynk_webhook_respond(int $status, array $body): void {
    if (ob_get_level() > 0) {
        ob_clean();
    }
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

$rawBody = file_get_contents('php://input');
if (!is_string($rawBody)) {
    $rawBody = '';
}

$cfg = payment_lynk_config();
$merchantKey = trim((string) ($cfg['merchant_key'] ?? ''));
if ($merchantKey === '' || !payment_is_configured()) {
    payment_lynk_webhook_respond(503, ['status' => false, 'message' => 'Pembayaran Lynk.id belum dikonfigurasi.']);
}

$timestamp = trim((string) ($_SERVER['HTTP_X_LYNK_TIMESTAMP'] ?? ''));
$signature = strtolower(trim((string) ($_SERVER['HTTP_X_LYNK_SIGNATURE_V2'] ?? '')));
if (!ctype_digit($timestamp) || abs(time() - (int) $timestamp) > 300) {
    payment_lynk_webhook_respond(401, ['status' => false, 'message' => 'Timestamp webhook tidak valid.']);
}
$expected = payment_lynk_webhook_signature($timestamp, $rawBody, $merchantKey);
if ($signature === '' || !hash_equals($expected, $signature)) {
    payment_lynk_webhook_respond(401, ['status' => false, 'message' => 'Signature webhook tidak valid.']);
}

$payload = json_decode($rawBody, true);
if (!is_array($payload)) {
    payment_lynk_webhook_respond(400, ['status' => false, 'message' => 'Payload webhook tidak valid.']);
}

$root = is_array($payload['data'] ?? null) ? $payload['data'] : [];
$messageData = is_array($root['message_data'] ?? null) ? $root['message_data'] : $root;

$testTitles = [
    $payload['message_title'] ?? '',
    $root['message_title'] ?? '',
    $messageData['message_title'] ?? '',
];
foreach ($testTitles as $title) {
    if (strtoupper(trim((string) $title)) === 'TEST WEBHOOK POST') {
        payment_lynk_webhook_respond(200, ['status' => true, 'ignored' => true, 'reason' => 'test_webhook']);
    }
}

$event = strtolower(trim((string) ($payload['event'] ?? '')));
$refId = trim((string) ($messageData['refId'] ?? $messageData['ref_id'] ?? $root['refId'] ?? ''));
if ($refId === '') {
    payment_lynk_webhook_respond(400, ['status' => false, 'message' => 'refId tidak ditemukan pada webhook.']);
}

$pdo = db();
$stmt = $pdo->prepare("SELECT * FROM payment_transactions WHERE provider = 'lynk' AND trx_reference = ? LIMIT 1");
$stmt->execute([$refId]);
$row = $stmt->fetch();
if (!$row) {
    error_log('[umkm-ai] Lynk webhook: transaksi belum ditemukan untuk refId ' . $refId);
    payment_lynk_webhook_respond(500, ['status' => false, 'message' => 'Transaksi belum tersedia.']);
}

if ($event === 'payment.received') {
    $totals = is_array($messageData['totals'] ?? null)
        ? $messageData['totals']
        : (is_array($root['totals'] ?? null) ? $root['totals'] : []);
    $grandTotal = (int) ($totals['grandTotal'] ?? $totals['grand_total'] ?? $messageData['grandTotal'] ?? $messageData['grand_total'] ?? 0);

    try {
        $orderResponse = payment_lynk_get_order($refId);
        $orderData = is_array($orderResponse['data'] ?? null) ? $orderResponse['data'] : [];
        $orderStatus = strtoupper(trim((string) ($orderData['status'] ?? '')));
        if ($orderStatus !== '' && $orderStatus !== 'PAID') {
            payment_lynk_webhook_respond(409, ['status' => false, 'message' => 'Pesanan Lynk.id belum berstatus PAID.']);
        }
        if ($grandTotal <= 0) {
            $grandTotal = payment_lynk_extract_total($orderData);
        }
    } catch (Throwable $e) {
        error_log('[umkm-ai] Lynk webhook order verify warning: ' . $e->getMessage());
    }

    if ($grandTotal <= 0) {
        payment_lynk_webhook_respond(422, ['status' => false, 'message' => 'Nominal pembayaran tidak ditemukan.']);
    }
    if ((int) $row['total_bayar'] > 0 && $grandTotal !== (int) $row['total_bayar']) {
        payment_lynk_webhook_respond(422, ['status' => false, 'message' => 'Nominal pembayaran tidak sesuai.']);
    }

    try {
        $updated = payment_apply_status(
            (string) $row['ref_id'],
            'paid',
            ['total_dibayar' => $grandTotal],
            $payload,
            true
        );
    } catch (DomainException $e) {
        payment_lynk_webhook_respond(422, ['status' => false, 'message' => $e->getMessage()]);
    } catch (Throwable $e) {
        error_log('[umkm-ai] Lynk webhook failed: ' . $e->getMessage());
        payment_lynk_webhook_respond(500, ['status' => false, 'message' => 'Gagal memproses webhook.']);
    }
    if (!$updated) {
        payment_lynk_webhook_respond(404, ['status' => false, 'message' => 'Transaksi pembayaran tidak ditemukan.']);
    }
    payment_lynk_webhook_respond(200, ['status' => true]);
}

if ($event === 'payment.expired') {
    try {
        payment_apply_status((string) $row['ref_id'], 'expired', [], $payload, false);
    } catch (Throwable $e) {
        error_log('[umkm-ai] Lynk webhook expired failed: ' . $e->getMessage());
        payment_lynk_webhook_respond(500, ['status' => false, 'message' => 'Gagal memproses webhook.']);
    }
    payment_lynk_webhook_respond(200, ['status' => true]);
}

payment_lynk_webhook_respond(200, ['status' => true, 'ignored' => true]);
