<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

function admin_map_blog_post(array $row, bool $withBody = true): array {
    $post = [
        'id' => (int) $row['id'],
        'slug' => (string) $row['slug'],
        'type' => $row['type'] === 'event' ? 'event' : 'artikel',
        'label' => (string) ($row['label'] ?? ''),
        'title' => (string) $row['title'],
        'excerpt' => (string) ($row['excerpt'] ?? ''),
        'dateLabel' => (string) ($row['date_label'] ?? ''),
        'readTime' => (string) ($row['read_time'] ?? ''),
        'eventDate' => (string) ($row['event_date'] ?? ''),
        'eventLocation' => (string) ($row['event_location'] ?? ''),
        'icon' => (string) ($row['icon'] ?? ''),
        'coverImage' => (string) ($row['cover_image'] ?? ''),
        'status' => $row['status'] === 'published' ? 'published' : 'draft',
        'isFeatured' => !empty($row['is_featured']),
        'publishedAt' => !empty($row['published_at']) ? (string) $row['published_at'] : null,
        'createdAt' => (string) $row['created_at'],
        'updatedAt' => (string) $row['updated_at'],
    ];
    if ($withBody) {
        $post['body'] = (string) ($row['body'] ?? '');
    }
    return $post;
}

function admin_slugify(string $value): string {
    $value = strtolower(trim($value));
    $value = preg_replace('/[^a-z0-9]+/', '-', $value) ?? '';
    $value = trim($value, '-');
    if ($value === '') {
        $value = 'post';
    }
    return substr($value, 0, 170);
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
    require_admin();
    $pdo = db();

    $id = (int) ($_GET['id'] ?? 0);
    if ($id > 0) {
        $stmt = $pdo->prepare('SELECT * FROM blog_posts WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if (!$row) {
            json_error('Konten blog tidak ditemukan.', 404);
        }
        json_response(['ok' => true, 'post' => admin_map_blog_post($row, true)]);
    }

    $pagination = admin_pagination(20, 100);
    $where = [];
    $params = [];
    $q = trim((string) ($_GET['q'] ?? ''));
    if ($q !== '') {
        $where[] = '(title LIKE ? OR slug LIKE ? OR label LIKE ?)';
        $like = '%' . $q . '%';
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
    }
    $type = strtolower(trim((string) ($_GET['type'] ?? '')));
    if (in_array($type, ['artikel', 'event'], true)) {
        $where[] = 'type = ?';
        $params[] = $type;
    }
    $status = strtolower(trim((string) ($_GET['status'] ?? '')));
    if (in_array($status, ['draft', 'published'], true)) {
        $where[] = 'status = ?';
        $params[] = $status;
    }
    $whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM blog_posts {$whereSql}");
    $countStmt->execute($params);
    $total = (int) $countStmt->fetchColumn();

    $listStmt = $pdo->prepare("SELECT * FROM blog_posts {$whereSql} ORDER BY updated_at DESC, id DESC LIMIT {$pagination['perPage']} OFFSET {$pagination['offset']}");
    $listStmt->execute($params);
    $items = array_map(function (array $row): array {
        return admin_map_blog_post($row, false);
    }, $listStmt->fetchAll());

    admin_paginated_response($items, $total, $pagination['page'], $pagination['perPage']);
}

$admin = require_admin_post();
$data = request_json();
$pdo = db();
$action = strtolower(trim((string) ($data['action'] ?? 'save')));

if ($action === 'delete') {
    $id = (int) ($data['id'] ?? 0);
    if ($id <= 0) {
        json_error('Konten tidak valid.', 422);
    }
    $fetch = $pdo->prepare('SELECT id, title, slug FROM blog_posts WHERE id = ? LIMIT 1');
    $fetch->execute([$id]);
    $existing = $fetch->fetch();
    if (!$existing) {
        json_error('Konten blog tidak ditemukan.', 404);
    }
    $delete = $pdo->prepare('DELETE FROM blog_posts WHERE id = ?');
    $delete->execute([$id]);
    admin_audit($admin['id'], 'blog_delete', 'blog', (string) $id, ['title' => $existing['title'], 'slug' => $existing['slug']]);
    json_response(['ok' => true, 'message' => 'Konten blog dihapus.']);
}

$id = (int) ($data['id'] ?? 0);
$type = strtolower(trim((string) ($data['type'] ?? 'artikel')));
if (!in_array($type, ['artikel', 'event'], true)) {
    json_error('Tipe konten tidak valid.', 422);
}
$status = strtolower(trim((string) ($data['status'] ?? 'draft')));
if (!in_array($status, ['draft', 'published'], true)) {
    json_error('Status konten tidak valid.', 422);
}

$title = limit_text((string) ($data['title'] ?? ''), 255);
if (strlen($title) < 3) {
    json_error('Judul minimal 3 karakter.', 422);
}
$label = limit_text((string) ($data['label'] ?? ''), 80);
$excerpt = limit_text((string) ($data['excerpt'] ?? ''), 500);
$body = limit_text((string) ($data['body'] ?? ''), 100000);
$dateLabel = limit_text((string) ($data['dateLabel'] ?? ''), 100);
$readTime = limit_text((string) ($data['readTime'] ?? ''), 50);
$eventDate = limit_text((string) ($data['eventDate'] ?? ''), 120);
$eventLocation = limit_text((string) ($data['eventLocation'] ?? ''), 150);
$icon = limit_text((string) ($data['icon'] ?? 'fa-solid fa-newspaper'), 100);
$coverImage = limit_text((string) ($data['coverImage'] ?? ''), 500);
$isFeatured = !empty($data['isFeatured']) ? 1 : 0;
if ($body === '') {
    $body = $excerpt;
}

$providedSlug = trim((string) ($data['slug'] ?? ''));
$baseSlug = admin_slugify($providedSlug !== '' ? $providedSlug : $title);

$slugCheck = $pdo->prepare('SELECT id FROM blog_posts WHERE slug = ? AND id <> ? LIMIT 1');
$slug = $baseSlug;
if ($providedSlug !== '') {
    $slugCheck->execute([$slug, $id]);
    if ($slugCheck->fetchColumn()) {
        json_error('Slug sudah dipakai. Gunakan slug lain.', 422);
    }
} else {
    $suffix = 2;
    while (true) {
        $slugCheck->execute([$slug, $id]);
        if (!$slugCheck->fetchColumn()) {
            break;
        }
        $slug = $baseSlug . '-' . $suffix;
        $suffix++;
        if ($suffix > 100) {
            json_error('Tidak dapat membuat slug unik. Isi slug manual.', 422);
        }
    }
}

if ($id > 0) {
    $fetch = $pdo->prepare('SELECT id, title, slug, published_at FROM blog_posts WHERE id = ? LIMIT 1');
    $fetch->execute([$id]);
    $existing = $fetch->fetch();
    if (!$existing) {
        json_error('Konten blog tidak ditemukan.', 404);
    }
    $publishedAtSql = $status === 'published' ? ($existing['published_at'] ? 'published_at = published_at' : 'published_at = NOW()') : 'published_at = NULL';
    $update = $pdo->prepare("UPDATE blog_posts SET slug = ?, type = ?, label = ?, title = ?, excerpt = ?, body = ?, date_label = ?, read_time = ?, event_date = ?, event_location = ?, icon = ?, cover_image = ?, status = ?, is_featured = ?, {$publishedAtSql} WHERE id = ?");
    $update->execute([$slug, $type, $label, $title, $excerpt, $body, $dateLabel, $readTime, $eventDate, $eventLocation, $icon, $coverImage, $status, $isFeatured, $id]);
    admin_audit($admin['id'], 'blog_update', 'blog', (string) $id, ['title' => $title, 'slug' => $slug, 'status' => $status]);
    $message = 'Konten blog diperbarui.';
} else {
    $insert = $pdo->prepare("INSERT INTO blog_posts (slug, type, label, title, excerpt, body, date_label, read_time, event_date, event_location, icon, cover_image, status, is_featured, published_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, IF(? = 'published', NOW(), NULL))");
    $insert->execute([$slug, $type, $label, $title, $excerpt, $body, $dateLabel, $readTime, $eventDate, $eventLocation, $icon, $coverImage, $status, $isFeatured, $status]);
    $id = (int) $pdo->lastInsertId();
    admin_audit($admin['id'], 'blog_create', 'blog', (string) $id, ['title' => $title, 'slug' => $slug, 'status' => $status]);
    $message = 'Konten blog dibuat.';
}

$fetch = $pdo->prepare('SELECT * FROM blog_posts WHERE id = ? LIMIT 1');
$fetch->execute([$id]);
$post = admin_map_blog_post($fetch->fetch(), true);

json_response(['ok' => true, 'message' => $message, 'post' => $post]);
