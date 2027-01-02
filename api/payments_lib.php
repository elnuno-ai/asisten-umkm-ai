<?php
declare(strict_types=1);

function payment_config(): array {
    return app_config()['payment'] ?? [];
}

function payment_provider(): string {
    $provider = strtolower(trim((string) (payment_config()['provider'] ?? 'lynk')));
    return $provider === 'wijayapay' ? 'wijayapay' : 'lynk';
}

function payment_provider_label(): string {
    return payment_provider() === 'lynk' ? 'Lynk.id' : 'WijayaPay';
}

function payment_lynk_config(): array {
    $cfg = payment_config()['lynk'] ?? [];
    return is_array($cfg) ? $cfg : [];
}

function payment_premium_price(): int {
    return max(1, (int) (payment_config()['premium_price'] ?? 59000));
}

function payment_wijayapay_is_configured(): bool {
    $cfg = payment_config();
    return trim((string) ($cfg['code_merchant'] ?? '')) !== '' && trim((string) ($cfg['api_key'] ?? '')) !== '';
}

function payment_is_configured(): bool {
    if (payment_provider() === 'lynk') {
        $cfg = payment_lynk_config();
        return trim((string) ($cfg['api_key'] ?? '')) !== ''
            && trim((string) ($cfg['block_id'] ?? '')) !== ''
            && trim((string) ($cfg['merchant_key'] ?? '')) !== '';
    }
    return payment_wijayapay_is_configured();
}

function payment_missing_config_message(): string {
    if (payment_provider() === 'lynk') {
        return 'Pembayaran online Lynk.id belum dikonfigurasi. Isi lynk.api_key, lynk.block_id, dan lynk.merchant_key di api/config.local.php (atau env LYNK_API_KEY, LYNK_BLOCK_ID, LYNK_MERCHANT_KEY).';
    }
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

function payment_wijayapay_get_methods(bool $force = false): array {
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
    if (!payment_wijayapay_is_configured()) {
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
    if (!payment_wijayapay_is_configured()) {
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
    if (!payment_wijayapay_is_configured()) {
        throw new RuntimeException(payment_missing_config_message());
    }
    $cfg = payment_config();
    return payment_wijayapay_request('get-status', [
        'code_merchant' => trim((string) $cfg['code_merchant']),
        'api_key' => trim((string) $cfg['api_key']),
        'ref_id' => $refId,
    ]);
}

function payment_lynk_request(string $method, string $path, ?array $body = null, array $extraHeaders = []): array {
    if (!function_exists('curl_init')) {
        throw new RuntimeException('Ekstensi PHP cURL belum aktif di server. Aktifkan extension=curl di php.ini lalu restart Apache.');
    }
    $cfg = payment_lynk_config();
    $apiKey = trim((string) ($cfg['api_key'] ?? ''));
    if ($apiKey === '') {
        throw new RuntimeException(payment_missing_config_message());
    }
    $baseUrl = rtrim(trim((string) ($cfg['base_url'] ?? 'https://api.lynk.id')), '/');
    $url = $baseUrl . '/' . ltrim($path, '/');
    $headers = ['Accept: application/json', 'Authorization: Bearer ' . $apiKey];
    if ($body !== null) {
        $headers[] = 'Content-Type: application/json';
    }
    foreach ($extraHeaders as $extraHeader) {
        $extraHeader = trim((string) $extraHeader);
        if ($extraHeader !== '') {
            $headers[] = $extraHeader;
        }
    }
    $ch = curl_init($url);
    if ($ch === false) {
        throw new RuntimeException('Tidak dapat menghubungi Lynk.id.');
    }
    curl_setopt_array($ch, [
        CURLOPT_CUSTOMREQUEST => strtoupper($method),
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_CONNECTTIMEOUT => 10,
    ]);
    if ($body !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }
    $raw = curl_exec($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($raw === false) {
        throw new RuntimeException('Gagal terhubung ke Lynk.id. Coba lagi beberapa saat.');
    }
    $decoded = json_decode((string) $raw, true);
    if (!is_array($decoded)) {
        throw new RuntimeException('Respons Lynk.id tidak valid.');
    }
    $decoded['_http_status'] = $httpCode;
    $status = strtolower(trim((string) ($decoded['status'] ?? '')));
    if ($httpCode < 200 || $httpCode >= 300 || $status === 'error') {
        $code = trim((string) ($decoded['code'] ?? ''));
        $message = trim((string) ($decoded['message'] ?? $decoded['error'] ?? ''));
        throw new RuntimeException(
            'Lynk.id menolak permintaan'
            . ($code !== '' ? ' [' . $code . ']' : '')
            . ($message !== '' ? ': ' . limit_text($message, 240) : '')
            . ' (HTTP ' . $httpCode . ').'
        );
    }
    return $decoded;
}

function payment_lynk_get_block(bool $force = false): array {
    $cfg = payment_lynk_config();
    $blockId = trim((string) ($cfg['block_id'] ?? ''));
    if ($blockId === '') {
        throw new RuntimeException('Block ID produk Premium Lynk.id belum diatur di api/config.local.php (LYNK_BLOCK_ID).');
    }
    $pdo = db();
    $cacheKey = 'lynk_block_' . $blockId;
    if (!$force) {
        $stmt = $pdo->prepare('SELECT payload FROM app_cache WHERE cache_key = ? AND expires_at > NOW() LIMIT 1');
        $stmt->execute([$cacheKey]);
        $cached = $stmt->fetchColumn();
        if ($cached) {
            $decoded = json_decode((string) $cached, true);
            if (is_array($decoded) && !empty($decoded)) {
                return $decoded;
            }
        }
    }
    $response = payment_lynk_request('GET', '/v1/blocks/' . rawurlencode($blockId));
    $data = is_array($response['data'] ?? null) ? $response['data'] : [];
    if (empty($data)) {
        throw new RuntimeException('Detail produk Premium Lynk.id tidak ditemukan.');
    }
    $save = $pdo->prepare(
        'INSERT INTO app_cache (cache_key, payload, expires_at)
         VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 10 MINUTE))
         ON DUPLICATE KEY UPDATE payload = VALUES(payload), expires_at = VALUES(expires_at)'
    );
    $save->execute([$cacheKey, json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]);
    return $data;
}

function payment_lynk_assert_block_api(): array {
    $block = payment_lynk_get_block(false);
    $mode = strtolower(trim((string) ($block['checkout_mode'] ?? '')));
    if ($mode !== 'api') {
        throw new DomainException('Produk Premium Lynk.id belum mendukung checkout API. Ubah checkout_mode produk menjadi api di dashboard Lynk.id.');
    }
    if (!empty($block['requires_shipping'])) {
        throw new DomainException('Produk Premium Lynk.id harus berupa produk digital (requires_shipping = false).');
    }
    $price = payment_premium_price();
    $blockPrice = is_numeric($block['price'] ?? null) ? (int) $block['price'] : null;
    if ($blockPrice === null || $blockPrice !== $price) {
        throw new DomainException('Harga produk Premium Lynk.id harus Rp ' . number_format($price, 0, ',', '.') . ' agar sama dengan harga aplikasi.');
    }
    return $block;
}

function payment_lynk_buyer_requires_phone(): bool {
    $block = payment_lynk_get_block(false);
    $fields = is_array($block['buyer_fields'] ?? null) ? $block['buyer_fields'] : [];
    return !empty($fields['phone']['required']);
}

function payment_lynk_is_qris(array $method): bool {
    $flow = strtolower(trim((string) ($method['paymentFlow'] ?? '')));
    $name = (string) ($method['name'] ?? '');
    $code = strtoupper(trim((string) ($method['code'] ?? '')));
    return $flow === 'qr' || stripos($name, 'qris') !== false || $code === 'SP';
}

function payment_normalize_lynk_method(array $method, bool $feePaidBySeller = false): array {
    $flow = strtolower(trim((string) ($method['payment_flow'] ?? '')));
    $fee = $method['fee'] ?? null;
    return [
        'code' => (string) ($method['code'] ?? ''),
        'name' => (string) ($method['name'] ?? $method['code'] ?? ''),
        'feeAmount' => ($fee !== null && $fee !== '') ? (int) $fee : 0,
        'feePercent' => '',
        'typeFee' => $feePaidBySeller ? 'merchant' : 'customer',
        'minTrx' => 0,
        'maxTrx' => 0,
        'image' => !empty($method['image_url']) ? (string) $method['image_url'] : '',
        'tutorial' => '',
        'status' => 'active',
        'paymentFlow' => $flow,
        'category' => (string) ($method['category'] ?? ''),
        'feePaidBySeller' => $feePaidBySeller,
    ];
}

function payment_lynk_get_methods(bool $force = false): array {
    $pdo = db();
    $price = payment_premium_price();
    $cacheKey = 'lynk_methods_' . $price;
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
    try {
        payment_lynk_assert_block_api();
        $response = payment_lynk_request('GET', '/v1/payment-methods?amount=' . $price);
        $data = is_array($response['data'] ?? null) ? $response['data'] : [];
        $items = is_array($data['items'] ?? null) ? $data['items'] : [];
        $feePaidBySeller = !empty($data['fee_paid_by_seller']);
        $methods = [];
        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }
            $method = payment_normalize_lynk_method($item, $feePaidBySeller);
            if ($method['code'] === '') {
                continue;
            }
            $methods[] = $method;
        }
        usort($methods, function (array $a, array $b): int {
            $aq = payment_lynk_is_qris($a) ? 0 : 1;
            $bq = payment_lynk_is_qris($b) ? 0 : 1;
            return $aq <=> $bq;
        });
        $save = $pdo->prepare(
            'INSERT INTO app_cache (cache_key, payload, expires_at)
             VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 1 HOUR))
             ON DUPLICATE KEY UPDATE payload = VALUES(payload), expires_at = VALUES(expires_at)'
        );
        $save->execute([$cacheKey, json_encode($methods, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]);
        return $methods;
    } catch (DomainException $e) {
        throw $e;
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
}

function payment_get_methods(bool $force = false): array {
    return payment_provider() === 'lynk' ? payment_lynk_get_methods($force) : payment_wijayapay_get_methods($force);
}

function payment_requires_phone(): bool {
    return payment_provider() === 'lynk' ? payment_lynk_buyer_requires_phone() : false;
}

function payment_wijaya_create_checkout(string $refId, array $selected, int $price): array {
    $cfg = payment_config();
    $response = payment_wijayapay_create($refId, (string) $selected['code'], $price);
    $gatewayData = is_array($response['data'] ?? null) ? $response['data'] : [];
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
    return [
        'total_bayar' => $totalBayar,
        'total_fee' => $totalFee,
        'method_name' => $methodName,
        'trx_reference' => $trxReference,
        'expires_at' => $expiresAt,
        'payment_payload' => $payload,
        'raw_response' => $response,
    ];
}

function payment_lynk_create_checkout(string $refId, array $selected, int $price, array $user, string $phone = ''): array {
    payment_lynk_assert_block_api();
    $cfg = payment_lynk_config();
    $blockId = trim((string) ($cfg['block_id'] ?? ''));
    $methodCode = trim((string) ($selected['code'] ?? ''));
    if ($methodCode === '') {
        throw new DomainException('Metode pembayaran Lynk.id tidak valid.');
    }
    $name = trim((string) ($user['name'] ?? ''));
    $email = trim((string) ($user['email'] ?? ''));
    if ($email === '') {
        throw new DomainException('Email akun tidak ditemukan untuk pembayaran Lynk.id.');
    }
    $phone = trim($phone);
    if (payment_lynk_buyer_requires_phone() && $phone === '') {
        throw new DomainException('Nomor telepon/WhatsApp wajib diisi untuk pembayaran ini.');
    }
    $buyer = [
        'name' => $name !== '' ? $name : 'Member BisnisAsisten',
        'email' => $email,
    ];
    if ($phone !== '') {
        $buyer['phone'] = $phone;
    }
    $body = [
        'block_id' => $blockId,
        'quantity' => 1,
        'payment_method' => $methodCode,
        'buyer' => $buyer,
    ];
    $response = payment_lynk_request('POST', '/v1/checkouts', $body, ['Idempotency-Key: umkm-' . $refId]);
    $data = is_array($response['data'] ?? null) ? $response['data'] : [];
    $checkoutCode = strtoupper(trim((string) ($response['code'] ?? '')));
    $httpStatus = (int) ($response['_http_status'] ?? 0);
    if (empty($data['order_id']) && !empty($data['checkout_id']) && ($checkoutCode === 'CHECKOUT_PENDING' || $httpStatus === 202)) {
        $checkoutId = trim((string) $data['checkout_id']);
        for ($attempt = 0; $attempt < 15 && empty($data['order_id']); $attempt++) {
            usleep(500000);
            $poll = payment_lynk_request('GET', '/v1/checkouts/' . rawurlencode($checkoutId));
            $pollData = is_array($poll['data'] ?? null) ? $poll['data'] : [];
            $pollCode = strtoupper(trim((string) ($poll['code'] ?? '')));
            if (!empty($pollData['order_id'])) {
                $response = $poll;
                $data = $pollData;
                break;
            }
            if ($pollCode === 'CHECKOUT_PENDING' || (int) ($poll['_http_status'] ?? 0) === 202) {
                continue;
            }
            break;
        }
    }
    $orderId = trim((string) ($data['order_id'] ?? ''));
    if ($orderId === '') {
        throw new RuntimeException('Lynk.id belum mengembalikan order_id. Coba lagi beberapa saat.');
    }
    $total = isset($data['total']) && is_numeric($data['total']) ? (int) $data['total'] : $price;
    $totalBayar = isset($data['grand_total']) && is_numeric($data['grand_total']) ? (int) $data['grand_total'] : $total;
    if ($totalBayar <= 0) {
        $totalBayar = $price;
    }
    $totalFee = max(0, $totalBayar - $total);
    $methodName = trim((string) ($selected['name'] ?? $methodCode));
    $paymentFlow = strtolower(trim((string) ($selected['paymentFlow'] ?? '')));
    $expiresRaw = trim((string) ($data['expires_at'] ?? ''));
    $expiresAt = null;
    $expiredLabel = $expiresRaw;
    if ($expiresRaw !== '') {
        try {
            $dt = new DateTimeImmutable($expiresRaw);
            $local = $dt->setTimezone(new DateTimeZone(date_default_timezone_get()));
            $expiresAt = $local->format('Y-m-d H:i:s');
            $expiredLabel = $dt->setTimezone(new DateTimeZone('Asia/Jakarta'))->format('d-m-Y H:i') . ' WIB';
        } catch (Throwable $e) {
            $expiredLabel = $expiresRaw;
        }
    }
    $payload = [
        'payment_name' => $methodName,
        'payment_method' => $methodCode,
        'payment_flow' => $paymentFlow,
        'payment_url' => (string) ($data['payment_url'] ?? ''),
        'qr_string' => (string) ($data['qr_string'] ?? ''),
        'nomor_va' => (string) ($data['va_number'] ?? ''),
        'nomor_pembayaran' => '',
        'tutorial' => '',
        'expired' => $expiredLabel,
        'expires_at_iso' => $expiresRaw,
        'checkout_id' => (string) ($data['checkout_id'] ?? ''),
        'payment_reference' => (string) ($data['payment_reference'] ?? ''),
        'lynk_order_id' => $orderId,
    ];
    return [
        'total_bayar' => $totalBayar,
        'total_fee' => $totalFee,
        'method_name' => $methodName,
        'trx_reference' => $orderId,
        'expires_at' => $expiresAt,
        'payment_payload' => $payload,
        'raw_response' => $response,
    ];
}

function payment_create_checkout(string $refId, array $selected, int $price, array $user, string $phone = ''): array {
    if (payment_provider() === 'lynk') {
        return payment_lynk_create_checkout($refId, $selected, $price, $user, $phone);
    }
    return payment_wijaya_create_checkout($refId, $selected, $price);
}

function payment_lynk_get_order(string $orderId): array {
    return payment_lynk_request('GET', '/v1/orders/' . rawurlencode(trim($orderId)));
}

function payment_lynk_map_status(string $status): string {
    $normalized = strtolower(trim($status));
    if (in_array($normalized, ['paid', 'settlement', 'success', 'completed'], true)) {
        return 'paid';
    }
    if ($normalized === 'expired') {
        return 'expired';
    }
    if (in_array($normalized, ['failed', 'canceled', 'cancelled', 'denied'], true)) {
        return 'failed';
    }
    if ($normalized === 'refunded') {
        return 'refunded';
    }
    if ($normalized === 'pending' || $normalized === '') {
        return 'pending';
    }
    throw new DomainException('Status pesanan Lynk.id tidak dikenal: ' . $status);
}

function payment_lynk_extract_total(array $order): int {
    $candidates = [
        $order['grand_total'] ?? null,
        $order['grandTotal'] ?? null,
        $order['totals']['grandTotal'] ?? null,
        $order['totals']['grand_total'] ?? null,
    ];
    foreach ($candidates as $candidate) {
        if (is_numeric($candidate) && (int) $candidate > 0) {
            return (int) $candidate;
        }
    }
    return 0;
}

function payment_refresh_transaction(array $row): array {
    $provider = strtolower(trim((string) ($row['provider'] ?? '')));
    if ($provider === 'lynk') {
        $orderId = trim((string) ($row['trx_reference'] ?? ''));
        if ($orderId === '') {
            throw new RuntimeException('Order Lynk.id untuk transaksi ini tidak ditemukan.');
        }
        $response = payment_lynk_get_order($orderId);
        $order = is_array($response['data'] ?? null) ? $response['data'] : [];
        $rawStatus = trim((string) ($order['status'] ?? ''));
        if ($rawStatus === '') {
            throw new RuntimeException('Status pesanan tidak ditemukan pada respons Lynk.id.');
        }
        $data = [];
        $grandTotal = payment_lynk_extract_total($order);
        if ($grandTotal > 0) {
            $data['total_bayar'] = $grandTotal;
        }
        return [
            'status' => payment_lynk_map_status($rawStatus),
            'data' => $data,
            'response' => $response,
        ];
    }
    $response = payment_wijayapay_status((string) $row['ref_id']);
    $status = strtolower(trim((string) ($response['status_pembayaran'] ?? $response['status'] ?? '')));
    if ($status === '') {
        throw new RuntimeException('Status pembayaran tidak ditemukan pada respons gateway.');
    }
    $data = is_array($response['data'] ?? null) ? $response['data'] : [];
    return [
        'status' => $status,
        'data' => $data,
        'response' => $response,
    ];
}

function payment_lynk_webhook_signature(string $timestamp, string $rawBody, string $merchantKey): string {
    return hash_hmac('sha256', $timestamp . "\n" . $rawBody, $merchantKey);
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
        'paymentFlow' => (string) ($payload['payment_flow'] ?? ''),
        'paymentUrl' => (string) ($payload['payment_url'] ?? ''),
        'nomorVa' => (string) ($payload['nomor_va'] ?? ''),
        'nomorPembayaran' => (string) ($payload['nomor_pembayaran'] ?? ''),
        'tutorial' => (string) ($payload['tutorial_pembayaran'] ?? $payload['tutorial'] ?? ''),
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
