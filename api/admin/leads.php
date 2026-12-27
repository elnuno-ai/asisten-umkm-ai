<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

function admin_map_lead(array $row): array {
    return [
        'id' => (int) $row['id'],
        'email' => (string) $row['email'],
        'source' => (string) $row['source'],
        'createdAt' => (string) $row['created_at'],
    ];
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
    require_admin();
    $pdo = db();
    $pagination = admin_pagination(20, 100);
    $q = trim((string) ($_GET['q'] ?? ''));
    $whereSql = '';
    $params = [];
    if ($q !== '') {
        $whereSql = 'WHERE email LIKE ? OR source LIKE ?';
        $like = '%' . $q . '%';
        $params = [$like, $like];
    }

    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM blog_leads {$whereSql}");
    $countStmt->execute($params);
    $total = (int) $countStmt->fetchColumn();

    $listStmt = $pdo->prepare("SELECT id, email, source, created_at FROM blog_leads {$whereSql} ORDER BY created_at DESC, id DESC LIMIT {$pagination['perPage']} OFFSET {$pagination['offset']}");
    $listStmt->execute($params);
    $items = array_map('admin_map_lead', $listStmt->fetchAll());

    $stats = [
        'total' => (int) $pdo->query('SELECT COUNT(*) FROM blog_leads')->fetchColumn(),
        'today' => (int) $pdo->query('SELECT COUNT(*) FROM blog_leads WHERE DATE(created_at) = CURDATE()')->fetchColumn(),
        'last7' => (int) $pdo->query('SELECT COUNT(*) FROM blog_leads WHERE created_at >= (NOW() - INTERVAL 7 DAY)')->fetchColumn(),
    ];

    admin_paginated_response($items, $total, $pagination['page'], $pagination['perPage'], ['stats' => $stats]);
}

$admin = require_admin_post();
$data = request_json();
$ids = [];
if (!empty($data['ids']) && is_array($data['ids'])) {
    foreach ($data['ids'] as $rawId) {
        $id = (int) $rawId;
        if ($id > 0) {
            $ids[$id] = $id;
        }
    }
}
if (!empty($data['id'])) {
    $id = (int) $data['id'];
    if ($id > 0) {
        $ids[$id] = $id;
    }
}
if (!$ids) {
    json_error('Pilih lead yang akan dihapus.', 422);
}
$ids = array_values($ids);
$placeholders = implode(',', array_fill(0, count($ids), '?'));
$pdo = db();
$stmt = $pdo->prepare("DELETE FROM blog_leads WHERE id IN ({$placeholders})");
$stmt->execute($ids);
$deleted = $stmt->rowCount();
admin_audit($admin['id'], 'lead_delete', 'lead', count($ids) === 1 ? (string) $ids[0] : null, ['count' => $deleted, 'ids' => $ids]);
json_response(['ok' => true, 'message' => $deleted . ' lead dihapus.', 'deleted' => $deleted]);
