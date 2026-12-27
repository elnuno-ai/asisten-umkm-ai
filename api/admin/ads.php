<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

const ADMIN_AD_SLOTS = [
    'blog-top-banner' => ['Ruang Iklan • Banner 728×90', 'Slot sponsor / Google AdSense siap dipasang di sini.'],
    'blog-infeed' => ['Ruang Iklan • In-Feed 300×250', 'Slot iklan di antara daftar artikel/event.'],
    'blog-detail-top' => ['Ruang Iklan • Detail Atas 728×90', 'Slot iklan di atas konten artikel/event.'],
    'blog-detail-bottom' => ['Ruang Iklan • Detail Bawah 300×250', 'Slot iklan di bawah konten artikel/event.'],
];

function admin_map_ad_slot(array $row): array {
    return [
        'slotKey' => (string) $row['slot_key'],
        'label' => (string) ($row['label'] ?? ''),
        'description' => (string) ($row['description'] ?? ''),
        'imageUrl' => (string) ($row['image_url'] ?? ''),
        'linkUrl' => (string) ($row['link_url'] ?? ''),
        'htmlCode' => (string) ($row['html_code'] ?? ''),
        'enabled' => !empty($row['enabled']),
        'updatedAt' => (string) $row['updated_at'],
    ];
}

function admin_ensure_ad_slots(PDO $pdo): void {
    $stmt = $pdo->prepare('INSERT IGNORE INTO blog_ad_slots (slot_key, label, description, enabled) VALUES (?, ?, ?, 0)');
    foreach (ADMIN_AD_SLOTS as $slotKey => $info) {
        $stmt->execute([$slotKey, $info[0], $info[1]]);
    }
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
    require_admin();
    $pdo = db();
    admin_ensure_ad_slots($pdo);
    $rows = $pdo->query('SELECT * FROM blog_ad_slots')->fetchAll();
    $byKey = [];
    foreach ($rows as $row) {
        $byKey[(string) $row['slot_key']] = admin_map_ad_slot($row);
    }
    $slots = [];
    foreach (array_keys(ADMIN_AD_SLOTS) as $slotKey) {
        if (isset($byKey[$slotKey])) {
            $slots[] = $byKey[$slotKey];
        }
    }
    json_response(['ok' => true, 'slots' => $slots]);
}

$admin = require_admin_post();
$data = request_json();
$slotKey = trim((string) ($data['slotKey'] ?? ''));
if (!isset(ADMIN_AD_SLOTS[$slotKey])) {
    json_error('Slot iklan tidak dikenal.', 422);
}

$pdo = db();
admin_ensure_ad_slots($pdo);

$label = limit_text((string) ($data['label'] ?? ''), 150);
$description = limit_text((string) ($data['description'] ?? ''), 255);
$imageUrl = limit_text((string) ($data['imageUrl'] ?? ''), 500);
$linkUrl = limit_text((string) ($data['linkUrl'] ?? ''), 500);
$htmlCode = limit_text((string) ($data['htmlCode'] ?? ''), 20000);
$enabled = !empty($data['enabled']) ? 1 : 0;

foreach (['imageUrl' => $imageUrl, 'linkUrl' => $linkUrl] as $field => $value) {
    if ($value !== '' && !preg_match('~^(https?://|/)~i', $value) && !preg_match('~^data:image/~i', $value)) {
        json_error('URL ' . $field . ' harus diawali http(s):// atau /.', 422);
    }
}

$stmt = $pdo->prepare(
    'INSERT INTO blog_ad_slots (slot_key, label, description, image_url, link_url, html_code, enabled)
     VALUES (?, ?, ?, ?, ?, ?, ?)
     ON DUPLICATE KEY UPDATE
        label = VALUES(label),
        description = VALUES(description),
        image_url = VALUES(image_url),
        link_url = VALUES(link_url),
        html_code = VALUES(html_code),
        enabled = VALUES(enabled)'
);
$stmt->execute([$slotKey, $label, $description, $imageUrl, $linkUrl, $htmlCode, $enabled]);

$fetch = $pdo->prepare('SELECT * FROM blog_ad_slots WHERE slot_key = ? LIMIT 1');
$fetch->execute([$slotKey]);
$slot = admin_map_ad_slot($fetch->fetch());

admin_audit($admin['id'], 'ad_slot_update', 'ad_slot', $slotKey, ['enabled' => (bool) $enabled]);

json_response(['ok' => true, 'message' => 'Slot iklan disimpan.', 'slot' => $slot]);
