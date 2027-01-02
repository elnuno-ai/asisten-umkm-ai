<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';
require __DIR__ . '/payments_lib.php';

require_method('GET');
$user = require_verified_user();
$refId = trim((string) ($_GET['ref_id'] ?? ''));
if ($refId === '') {
    json_error('Nomor tagihan tidak ditemukan.', 422);
}

$pdo = db();
$stmt = $pdo->prepare(
    'SELECT t.*, u.name AS user_name, u.email AS user_email
     FROM payment_transactions t JOIN users u ON u.id = t.user_id
     WHERE t.ref_id = ? AND t.user_id = ? LIMIT 1'
);
$stmt->execute([$refId, (int) $user['id']]);
$row = $stmt->fetch();
if (!$row) {
    json_error('Transaksi pembayaran tidak ditemukan.', 404);
}

$warning = '';
$refresh = (string) ($_GET['refresh'] ?? '1') !== '0';
if ($refresh && $row['status'] === 'pending') {
    $lastChecked = !empty($row['last_checked_at']) ? strtotime((string) $row['last_checked_at']) : 0;
    if (!$lastChecked || time() - $lastChecked >= 5) {
        try {
            $result = payment_refresh_transaction($row);
            if (($result['status'] ?? '') !== '') {
                payment_apply_status($refId, (string) $result['status'], is_array($result['data'] ?? null) ? $result['data'] : [], null, false);
            } else {
                $warning = 'Status pembayaran belum tersedia dari gateway.';
            }
        } catch (DomainException $e) {
            $warning = $e->getMessage();
        } catch (Throwable $e) {
            $warning = $e->getMessage();
        }
    }
}

$stmt->execute([$refId, (int) $user['id']]);
$latest = $stmt->fetch();

json_response([
    'ok' => true,
    'transaction' => payment_map_transaction($latest),
    'warning' => $warning,
]);
