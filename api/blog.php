<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

require_method('GET');

function map_public_blog_post(array $row): array {
    $publishedAt = !empty($row['published_at']) ? strtotime((string) $row['published_at']) : null;
    $dateLabel = trim((string) ($row['date_label'] ?? ''));
    if ($dateLabel === '' && $publishedAt) {
        $dateLabel = date('d M Y', $publishedAt);
    }
    $eventDate = trim((string) ($row['event_date'] ?? ''));
    return [
        'id' => (string) $row['slug'],
        'slug' => (string) $row['slug'],
        'type' => $row['type'] === 'event' ? 'event' : 'artikel',
        'label' => (string) ($row['label'] ?? ''),
        'title' => (string) $row['title'],
        'excerpt' => (string) ($row['excerpt'] ?? ''),
        'body' => (string) ($row['body'] ?? ''),
        'date' => $dateLabel,
        'readTime' => (string) ($row['read_time'] ?? ''),
        'eventDate' => $eventDate !== '' ? $eventDate : $dateLabel,
        'location' => (string) ($row['event_location'] ?? ''),
        'icon' => (string) ($row['icon'] ?: 'fa-solid fa-newspaper'),
        'coverImage' => (string) ($row['cover_image'] ?? ''),
        'featured' => !empty($row['is_featured']),
        'publishedAt' => !empty($row['published_at']) ? (string) $row['published_at'] : null,
    ];
}

function public_blog_ads(PDO $pdo): array {
    $rows = $pdo->query('SELECT slot_key, label, description, image_url, link_url, html_code, enabled FROM blog_ad_slots ORDER BY slot_key ASC')->fetchAll();
    $ads = [];
    foreach ($rows as $row) {
        $ads[(string) $row['slot_key']] = [
            'key' => (string) $row['slot_key'],
            'label' => (string) ($row['label'] ?? ''),
            'description' => (string) ($row['description'] ?? ''),
            'imageUrl' => (string) ($row['image_url'] ?? ''),
            'linkUrl' => (string) ($row['link_url'] ?? ''),
            'htmlCode' => (string) ($row['html_code'] ?? ''),
            'enabled' => !empty($row['enabled']),
        ];
    }
    return $ads;
}

$pdo = db();
$slug = trim((string) ($_GET['slug'] ?? ''));
$ads = public_blog_ads($pdo);

if ($slug !== '') {
    $stmt = $pdo->prepare("SELECT * FROM blog_posts WHERE slug = ? AND status = 'published' LIMIT 1");
    $stmt->execute([$slug]);
    $row = $stmt->fetch();
    if (!$row) {
        json_error('Artikel atau event tidak ditemukan.', 404);
    }
    json_response([
        'ok' => true,
        'post' => map_public_blog_post($row),
        'ads' => $ads,
    ]);
}

$rows = $pdo->query("SELECT * FROM blog_posts WHERE status = 'published' ORDER BY is_featured DESC, published_at DESC, id DESC")->fetchAll();
$posts = array_map('map_public_blog_post', $rows);
json_response([
    'ok' => true,
    'posts' => $posts,
    'ads' => $ads,
]);
