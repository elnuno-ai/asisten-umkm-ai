<?php
declare(strict_types=1);

function payment_config(): array {
    return app_config()['payment'] ?? [];
}

function payment_premium_price(): int {
    return max(1, (int) (payment_config()['premium_price'] ?? 59000));
}

function payment_is_configured(): bool {
    $cfg = payment_config();
    return trim((string) ($cfg['code_merchant'] ?? '')) !== '' && trim((string) ($cfg['api_key'] ?? '')) !== '';
}

function payment_missing_config_message(): string {
    return 'Pembayaran online WijayaPay belum dikonfigurasi. Isi code_merchant dan api_key di api/config.php.';
}

function payment_wijayapay_signature(string $codeMerchant, string $apiKey, string $refId): string {
    return md5($codeMerchant . $apiKey . $refId);
}

function payment_wijayapay_request(string $endpoint, array $body, ?string $signature = null): array {
    if (!function_exists('curl_init')) {
        throw new RuntimeException('Ekstensi PHP cURL belum aktif di server. Aktifkan extension=curl di php.ini lalu restart Apache.');
    }
    $cfg = payment_config();
    $baseUrl = rtrim(trim((string) ($cfg['base_url'] ?? 'https://gateway.wijayapay.com/api')), '/');
    $url = $baseUrl . '/' . ltrim($endpoint, '/');
    $headers = ['Content-Type: application/json', 'Accept: application/json'];
    if ($signature !== null && $signature !== '') {
        $headers[] = 'X-Signature: ' . $signature;
    }
    $ch = curl_init($url);
    if ($ch === false) {
        throw new RuntimeException('Tidak dapat menghubungi gateway WijayaPay.');
    }
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_POSTFIELDS => json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_CONNECTTIMEOUT => 10,
    ]);
    $raw = curl_exec($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($raw === false) {
        throw new RuntimeException('Gagal terhubung ke gateway WijayaPay. Coba lagi beberapa saat.');
    }
    $decoded = json_decode((string) $raw, true);
    if (!is_array($decoded)) {
        throw new RuntimeException('Respons gateway WijayaPay tidak valid.');
    }
    if ($httpCode < 200 || $httpCode >= 300) {
        $message = trim((string) ($decoded['message'] ?? $decoded['error'] ?? ''));
        throw new RuntimeException('Gateway WijayaPay menolak permintaan' . ($message !== '' ? ': ' . limit_text($message, 240) : ' (HTTP ' . $httpCode . ').'));
    }
    return $decoded;
}

function payment_normalize_method(array $method): array {
    $feeAmount = $method['fee_amount'] ?? null;
    $feePercent = $method['fee_percent'] ?? null;
    return [
        'code' => (string) ($method['code'] ?? ''),
        'name' => (string) ($method['name'] ?? $method['code'] ?? ''),
        'feeAmount' => ($feeAmount !== null && $feeAmount !== '') ? (int) $feeAmount : 0,
        'feePercent' => $feePercent !== null ? (string) $feePercent : '',
        'typeFee' => (string) ($method['type_fee'] ?? ''),
        'minTrx' => (int) ($method['min_trx'] ?? 0),
        'maxTrx' => (int) ($method['max_trx'] ?? 0),
        'image' => !empty($method['image']) ? (string) $method['image'] : '',
        'tutorial' => (string) ($method['tutorial_pembayaran'] ?? ''),
        'status' => (string) ($method['status'] ?? ''),
    ];
}

function payment_get_methods(bool $force = false): array {
    $pdo = db();
    $cacheKey = 'wijayapay_methods';
    if (!$force) {
        $stmt = $pdo->prepare('SELECT payload FROM app_cache WHERE cache_key = ? AND expires_at > NOW() LIMIT 1');
        $stmt->execute([$cacheKey]);
        $cached = $stmt->fetchColumn();
        if ($cached) {
            $decoded = json_decode((string) $cached, true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }
    }
    if (!payment_is_configured()) {
        return [];
    }
    $cfg = payment_config();
    try {
        $response = payment_wijayapay_request('get-payment', [
            'code_merchant' => trim((string) $cfg['code_merchant']),
            'api_key' => trim((string) $cfg['api_key']),
        ]);
    } catch (Throwable $e) {
        $stmt = $pdo->prepare('SELECT payload FROM app_cache WHERE cache_key = ? LIMIT 1');
        $stmt->execute([$cacheKey]);
        $stale = $stmt->fetchColumn();
        if ($stale) {
            $decoded = json_decode((string) $stale, true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }
        throw $e;
    }
    $rawList = is_array($response['data'] ?? null) ? $response['data'] : [];
    $methods = [];
    foreach ($rawList as $item) {
        if (!is_array($item)) {
            continue;
        }
        $method = payment_normalize_method($item);
        if ($method['code'] === '') {
            continue;
        }
        if ($method['status'] !== '' && strtolower($method['status']) !== 'active') {
            continue;
        }
        $methods[] = $method;
    }
    $save = $pdo->prepare(
        'INSERT INTO app_cache (cache_key, payload, expires_at)
         VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 1 HOUR))
         ON DUPLICATE KEY UPDATE payload = VALUES(payload), expires_at = VALUES(expires_at)'
    );
    $save->execute([$cacheKey, json_encode($methods, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]);
    return $methods;
}

function payment_wijayapay_create(string $refId, string $methodCode, int $nominal): array {
    if (!payment_is_configured()) {
        throw new RuntimeException(payment_missing_config_message());
    }
    $cfg = payment_config();
    $codeMerchant = trim((string) $cfg['code_merchant']);
    $apiKey = trim((string) $cfg['api_key']);
    $body = [
        'code_merchant' => $codeMerchant,
        'api_key' => $apiKey,
        'ref_id' => $refId,
        'code_payment' => $methodCode,
        'nominal' => $nominal,
    ];
    $callbackUrl = trim((string) ($cfg['callback_url'] ?? ''));
    if ($callbackUrl !== '') {
        $body['callback_url'] = $callbackUrl;
    }
    $signature = payment_wijayapay_signature($codeMerchant, $apiKey, $refId);
    $response = payment_wijayapay_request('transaction/create', $body, $signature);
    if (empty($response['success']) || !is_array($response['data'] ?? null)) {
        $message = trim((string) ($response['message'] ?? 'Gagal membuat pembayaran.'));
        throw new RuntimeException($message !== '' ? $message : 'Gagal membuat pembayaran.');
    }
    return $response;
}

function payment_wijayapay_status(string $refId): array {
    if (!payment_is_configured()) {
        throw new RuntimeException(payment_missing_config_message());
    }
    $cfg = payment_config();
    return payment_wijayapay_request('get-status', [
        'code_merchant' => trim((string) $cfg['code_merchant']),
        'api_key' => trim((string) $cfg['api_key']),
        'ref_id' => $refId,
    ]);
}

function payment_map_transaction(array $row, bool $withRaw = false): array {
    $payload = [];
    if (!empty($row['payment_payload'])) {
        $decoded = json_decode((string) $row['payment_payload'], true);
        if (is_array($decoded)) {
            $payload = $decoded;
        }
    }
    $map = [
        'id' => (int) $row['id'],
        'userId' => (int) $row['user_id'],
        'userName' => isset($row['user_name']) ? (string) $row['user_name'] : '',
        'userEmail' => isset($row['user_email']) ? (string) $row['user_email'] : '',
        'provider' => (string) ($row['provider'] ?? 'wijayapay'),
        'refId' => (string) $row['ref_id'],
        'methodCode' => (string) $row['method_code'],
        'methodName' => (string) $row['method_name'],
        'amount' => (int) $row['amount'],
        'totalBayar' => (int) $row['total_bayar'],
        'totalFee' => (int) $row['total_fee'],
        'status' => (string) $row['status'],
        'trxReference' => (string) $row['trx_reference'],
        'expiresAt' => !empty($row['expires_at']) ? (string) $row['expires_at'] : null,
        'paidAt' => !empty($row['paid_at']) ? (string) $row['paid_at'] : null,
        'createdAt' => (string) $row['created_at'],
        'updatedAt' => (string) $row['updated_at'],
        'paymentName' => (string) ($payload['payment_name'] ?? $payload['payment_method'] ?? ''),
        'qrImage' => (string) ($payload['qr_image'] ?? ''),
        'qrString' => (string) ($payload['qr_string'] ?? ''),
        'nomorVa' => (string) ($payload['nomor_va'] ?? ''),
        'nomorPembayaran' => (string) ($payload['nomor_pembayaran'] ?? ''),
        'tutorial' => (string) ($payload['tutorial_pembayaran'] ?? ''),
        'expiredLabel' => (string) ($payload['expired'] ?? ''),
    ];
    if ($withRaw) {
        $map['paymentPayload'] = $payload;
        $rawResponse = !empty($row['raw_response']) ? json_decode((string) $row['raw_response'], true) : null;
        $rawWebhook = !empty($row['raw_webhook']) ? json_decode((string) $row['raw_webhook'], true) : null;
        $map['rawResponse'] = is_array($rawResponse) ? $rawResponse : null;
        $map['rawWebhook'] = is_array($rawWebhook) ? $rawWebhook : null;
    }
    return $map;
}

function payment_apply_status(string $refId, string $status, array $data = [], ?array $rawWebhook = null, bool $fromWebhook = false): ?array {
    $allowed = ['pending', 'paid', 'expired', 'failed', 'refunded'];
    $status = strtolower(trim($status));
    if (!in_array($status, $allowed, true)) {
        throw new DomainException('Status pembayaran tidak dikenal.');
    }
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare('SELECT * FROM payment_transactions WHERE ref_id = ? LIMIT 1 FOR UPDATE');
        $stmt->execute([$refId]);
        $row = $stmt->fetch();
        if (!$row) {
            $pdo->rollBack();
            return null;
        }
        $current = (string) $row['status'];
        if ($fromWebhook && $status === 'paid') {
            $paidAmount = $data['total_dibayar'] ?? null;
            if ($paidAmount === null || (int) $paidAmount !== (int) $row['total_bayar']) {
                throw new DomainException('Nominal pembayaran tidak sesuai.');
            }
        }
        if (!$fromWebhook && $status === 'paid' && isset($data['total_bayar']) && (int) $data['total_bayar'] !== (int) $row['total_bayar']) {
            throw new DomainException('Nominal pembayaran tidak sesuai.');
        }
        if ($current === 'paid' && in_array($status, ['pending', 'expired', 'failed'], true)) {
            $status = 'paid';
        }
        $payload = [];
        if (!empty($row['payment_payload'])) {
            $decoded = json_decode((string) $row['payment_payload'], true);
            if (is_array($decoded)) {
                $payload = $decoded;
            }
        }
        foreach (['payment_name', 'payment_method', 'tutorial_pembayaran', 'qr_image', 'qr_string', 'nomor_va', 'nomor_pembayaran', 'expired'] as $key) {
            if (isset($data[$key]) && $data[$key] !== '' && $data[$key] !== null) {
                $payload[$key] = $data[$key];
            }
        }
        $trxReference = (string) ($data['trx_reference'] ?? $row['trx_reference']);
        $totalBayar = (int) $row['total_bayar'];
        if ($totalBayar <= 0 && isset($data['total_bayar'])) {
            $totalBayar = (int) $data['total_bayar'];
        }
        if ($totalBayar <= 0 && isset($data['total_dibayar'])) {
            $totalBayar = (int) $data['total_dibayar'];
        }
        $totalFee = (int) $row['total_fee'];
        if ($totalFee <= 0 && isset($data['total_fee'])) {
            $totalFee = (int) $data['total_fee'];
        }
        $rawWebhookJson = $rawWebhook ? json_encode($rawWebhook, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null;
        $paidAtSql = $status === 'paid' ? 'COALESCE(paid_at, NOW())' : 'paid_at';
        $update = $pdo->prepare(
            "UPDATE payment_transactions
             SET status = ?, trx_reference = ?, total_bayar = ?, total_fee = ?, payment_payload = ?, raw_webhook = COALESCE(?, raw_webhook), paid_at = {$paidAtSql}, last_checked_at = NOW()
             WHERE id = ?"
        );
        $update->execute([
            $status,
            $trxReference,
            $totalBayar,
            $totalFee,
            json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            $rawWebhookJson,
            (int) $row['id'],
        ]);
        if ($status === 'paid' && $current !== 'paid') {
            $upgrade = $pdo->prepare("UPDATE users SET plan = 'premium' WHERE id = ?");
            $upgrade->execute([(int) $row['user_id']]);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
    $fetch = $pdo->prepare(
        'SELECT t.*, u.name AS user_name, u.email AS user_email
         FROM payment_transactions t JOIN users u ON u.id = t.user_id
         WHERE t.ref_id = ? LIMIT 1'
    );
    $fetch->execute([$refId]);
    $updated = $fetch->fetch();
    return $updated ? payment_map_transaction($updated) : null;
}
