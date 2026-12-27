<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

require_method('GET');
require_admin();

$pdo = db();
$pagination = admin_pagination(25, 100);
$where = [];
$params = [];

$q = trim((string) ($_GET['q'] ?? ''));
if ($q !== '') {
    $where[] = '(l.action LIKE ? OR l.target_id LIKE ? OR u.name LIKE ? OR u.email LIKE ?)';
    $like = '%' . $q . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}
$action = trim((string) ($_GET['action'] ?? ''));
if ($action !== '') {
    $where[] = 'l.action = ?';
    $params[] = $action;
}
$whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM admin_audit_logs l LEFT JOIN users u ON u.id = l.admin_id {$whereSql}");
$countStmt->execute($params);
$total = (int) $countStmt->fetchColumn();

$listStmt = $pdo->prepare("SELECT l.id, l.admin_id, l.action, l.target_type, l.target_id, l.meta, l.created_at, u.name AS admin_name, u.email AS admin_email
    FROM admin_audit_logs l LEFT JOIN users u ON u.id = l.admin_id {$whereSql}
    ORDER BY l.created_at DESC, l.id DESC LIMIT {$pagination['perPage']} OFFSET {$pagination['offset']}");
$listStmt->execute($params);
$items = array_map(function (array $row): array {
    $meta = null;
    if (!empty($row['meta'])) {
        $decoded = json_decode((string) $row['meta'], true);
        $meta = is_array($decoded) ? $decoded : null;
    }
    return [
        'id' => (int) $row['id'],
        'adminId' => !empty($row['admin_id']) ? (int) $row['admin_id'] : null,
        'adminName' => $row['admin_name'] !== null ? (string) $row['admin_name'] : 'Sistem',
        'adminEmail' => $row['admin_email'] !== null ? (string) $row['admin_email'] : '',
        'action' => (string) $row['action'],
        'targetType' => $row['target_type'] !== null ? (string) $row['target_type'] : null,
        'targetId' => $row['target_id'] !== null ? (string) $row['target_id'] : null,
        'meta' => $meta,
        'createdAt' => (string) $row['created_at'],
    ];
}, $listStmt->fetchAll());

$actionsStmt = $pdo->query('SELECT DISTINCT action FROM admin_audit_logs ORDER BY action ASC');
$actions = array_map('strval', $actionsStmt->fetchAll(PDO::FETCH_COLUMN));

admin_paginated_response($items, $total, $pagination['page'], $pagination['perPage'], ['actions' => $actions]);
