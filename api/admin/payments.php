<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';
require_once dirname(__DIR__) . '/payments_lib.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
    require_admin();
    $pdo = db();

    $id = (int) ($_GET['id'] ?? 0);
    if ($id > 0) {
        $stmt = $pdo->prepare(
            'SELECT t.*, u.name AS user_name, u.email AS user_email
             FROM payment_transactions t JOIN users u ON u.id = t.user_id
             WHERE t.id = ? LIMIT 1'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if (!$row) {
            json_error('Transaksi pembayaran tidak ditemukan.', 404);
        }
        json_response(['ok' => true, 'transaction' => payment_map_transaction($row, true)]);
    }

    $pagination = admin_pagination(20, 100);
    $where = [];
    $params = [];
    $q = trim((string) ($_GET['q'] ?? ''));
    if ($q !== '') {
        $where[] = '(t.ref_id LIKE ? OR t.trx_reference LIKE ? OR u.name LIKE ? OR u.email LIKE ? OR t.method_name LIKE ?)';
        $like = '%' . $q . '%';
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
    }
    $status = strtolower(trim((string) ($_GET['status'] ?? '')));
    if (in_array($status, ['pending', 'paid', 'expired', 'failed', 'refunded'], true)) {
        $where[] = 't.status = ?';
        $params[] = $status;
    }
    $whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';
    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM payment_transactions t JOIN users u ON u.id = t.user_id {$whereSql}");
    $countStmt->execute($params);
    $total = (int) $countStmt->fetchColumn();

    $listStmt = $pdo->prepare(
        "SELECT t.*, u.name AS user_name, u.email AS user_email
         FROM payment_transactions t JOIN users u ON u.id = t.user_id
         {$whereSql}
         ORDER BY t.created_at DESC, t.id DESC
         LIMIT {$pagination['perPage']} OFFSET {$pagination['offset']}"
    );
    $listStmt->execute($params);
    $items = array_map(function (array $row): array {
        return payment_map_transaction($row, false);
    }, $listStmt->fetchAll());

    $stats = [
        'total' => (int) $pdo->query('SELECT COUNT(*) FROM payment_transactions')->fetchColumn(),
        'pending' => (int) $pdo->query("SELECT COUNT(*) FROM payment_transactions WHERE status = 'pending'")->fetchColumn(),
        'paid' => (int) $pdo->query("SELECT COUNT(*) FROM payment_transactions WHERE status = 'paid'")->fetchColumn(),
        'expired' => (int) $pdo->query("SELECT COUNT(*) FROM payment_transactions WHERE status IN ('expired','failed','refunded')")->fetchColumn(),
        'revenue' => (int) $pdo->query("SELECT COALESCE(SUM(total_bayar), 0) FROM payment_transactions WHERE status = 'paid'")->fetchColumn(),
        'fees' => (int) $pdo->query("SELECT COALESCE(SUM(total_fee), 0) FROM payment_transactions WHERE status = 'paid'")->fetchColumn(),
        'configured' => payment_is_configured(),
        'environment' => (string) (payment_config()['environment'] ?? 'sandbox'),
    ];

    admin_paginated_response($items, $total, $pagination['page'], $pagination['perPage'], ['stats' => $stats]);
}

$admin = require_admin_post();
$data = request_json();
$action = strtolower(trim((string) ($data['action'] ?? '')));
$id = (int) ($data['id'] ?? 0);

if ($action !== 'refresh_status' || $id <= 0) {
    json_error('Aksi pembayaran tidak valid.', 422);
}
if (!payment_is_configured()) {
    json_error(payment_missing_config_message(), 503);
}

$pdo = db();
$stmt = $pdo->prepare('SELECT * FROM payment_transactions WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$row = $stmt->fetch();
if (!$row) {
    json_error('Transaksi pembayaran tidak ditemukan.', 404);
}

try {
    $response = payment_wijayapay_status((string) $row['ref_id']);
    $gatewayStatus = strtolower(trim((string) ($response['status_pembayaran'] ?? $response['status'] ?? '')));
    $gatewayData = is_array($response['data'] ?? null) ? $response['data'] : [];
    if ($gatewayStatus === '') {
        json_error('Status pembayaran tidak ditemukan pada respons gateway.', 502);
    }
    payment_apply_status((string) $row['ref_id'], $gatewayStatus, $gatewayData, null, false);
} catch (DomainException $e) {
    json_error($e->getMessage(), 422);
} catch (Throwable $e) {
    json_error($e->getMessage(), 502);
}

$fetch = $pdo->prepare(
    'SELECT t.*, u.name AS user_name, u.email AS user_email
     FROM payment_transactions t JOIN users u ON u.id = t.user_id
     WHERE t.id = ? LIMIT 1'
);
$fetch->execute([$id]);
$updated = $fetch->fetch();
admin_audit($admin['id'], 'payment_refresh_status', 'payment', (string) $id, ['refId' => (string) $row['ref_id'], 'status' => (string) $updated['status']]);

json_response([
    'ok' => true,
    'message' => 'Status pembayaran diperbarui: ' . $updated['status'] . '.',
    'transaction' => payment_map_transaction($updated, true),
]);
