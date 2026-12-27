<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

require_method('GET');
require_admin();

$pdo = db();
$id = (int) ($_GET['id'] ?? 0);
if ($id > 0) {
    $stmt = $pdo->prepare('SELECT a.id, a.user_id, a.provider, a.model, a.prompt, a.response, a.created_at, u.name AS user_name, u.email AS user_email FROM ai_history a JOIN users u ON u.id = a.user_id WHERE a.id = ? LIMIT 1');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if (!$row) {
        json_error('Riwayat AI tidak ditemukan.', 404);
    }
    json_response([
        'ok' => true,
        'item' => [
            'id' => (int) $row['id'],
            'userId' => (int) $row['user_id'],
            'userName' => (string) $row['user_name'],
            'userEmail' => (string) $row['user_email'],
            'provider' => (string) $row['provider'],
            'model' => (string) $row['model'],
            'prompt' => (string) $row['prompt'],
            'response' => (string) $row['response'],
            'createdAt' => (string) $row['created_at'],
        ],
    ]);
}

$stats = [
    'totalCalls' => (int) $pdo->query('SELECT COUNT(*) FROM ai_history')->fetchColumn(),
    'calls7' => (int) $pdo->query('SELECT COUNT(*) FROM ai_history WHERE created_at >= (NOW() - INTERVAL 7 DAY)')->fetchColumn(),
    'calls30' => (int) $pdo->query('SELECT COUNT(*) FROM ai_history WHERE created_at >= (NOW() - INTERVAL 30 DAY)')->fetchColumn(),
    'maxPerHour' => (int) (app_config()['ai']['max_per_hour'] ?? 30),
    'providers' => ai_providers_public(),
];
$providerRows = $pdo->query('SELECT provider, COUNT(*) AS calls FROM ai_history GROUP BY provider ORDER BY calls DESC')->fetchAll();
$stats['providerUsage'] = array_map(function (array $row): array {
    return ['provider' => (string) $row['provider'], 'calls' => (int) $row['calls']];
}, $providerRows);

$topUsers = $pdo->query(
    'SELECT a.user_id, u.name, u.email, COUNT(*) AS calls, MAX(a.created_at) AS last_used
     FROM ai_history a JOIN users u ON u.id = a.user_id
     GROUP BY a.user_id, u.name, u.email ORDER BY calls DESC LIMIT 5'
)->fetchAll();
$stats['topUsers'] = array_map(function (array $row): array {
    return [
        'userId' => (int) $row['user_id'],
        'name' => (string) $row['name'],
        'email' => (string) $row['email'],
        'calls' => (int) $row['calls'],
        'lastUsed' => (string) $row['last_used'],
    ];
}, $topUsers);

$pagination = admin_pagination(20, 100);
$where = [];
$params = [];
$q = trim((string) ($_GET['q'] ?? ''));
if ($q !== '') {
    $where[] = '(u.name LIKE ? OR u.email LIKE ? OR a.model LIKE ? OR a.provider LIKE ?)';
    $like = '%' . $q . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}
$provider = strtolower(trim((string) ($_GET['provider'] ?? '')));
if ($provider !== '') {
    $where[] = 'a.provider = ?';
    $params[] = $provider;
}
$whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM ai_history a JOIN users u ON u.id = a.user_id {$whereSql}");
$countStmt->execute($params);
$total = (int) $countStmt->fetchColumn();

$listStmt = $pdo->prepare("SELECT a.id, a.user_id, a.provider, a.model, a.prompt, a.response, a.created_at, u.name AS user_name, u.email AS user_email
    FROM ai_history a JOIN users u ON u.id = a.user_id {$whereSql}
    ORDER BY a.created_at DESC, a.id DESC LIMIT {$pagination['perPage']} OFFSET {$pagination['offset']}");
$listStmt->execute($params);
$items = array_map(function (array $row): array {
    return [
        'id' => (int) $row['id'],
        'userId' => (int) $row['user_id'],
        'userName' => (string) $row['user_name'],
        'userEmail' => (string) $row['user_email'],
        'provider' => (string) $row['provider'],
        'model' => (string) $row['model'],
        'promptPreview' => limit_text((string) $row['prompt'], 220),
        'responsePreview' => limit_text((string) $row['response'], 220),
        'createdAt' => (string) $row['created_at'],
    ];
}, $listStmt->fetchAll());

admin_paginated_response($items, $total, $pagination['page'], $pagination['perPage'], ['stats' => $stats]);
