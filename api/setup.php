<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

$isCli = PHP_SAPI === 'cli';
$remote = $_SERVER['REMOTE_ADDR'] ?? '';
if (!$isCli && !in_array($remote, ['127.0.0.1', '::1'], true)) {
    json_error('Setup hanya dapat dijalankan dari localhost.', 403);
}

$cfg = app_config()['db'];
if (!preg_match('/^[A-Za-z0-9_]+$/', (string) $cfg['name'])) {
    json_error('Nama database pada api/config.php tidak valid.', 500);
}

try {
    $serverDsn = sprintf('mysql:host=%s;port=%d;charset=%s', $cfg['host'], (int) $cfg['port'], $cfg['charset']);
    $serverPdo = new PDO($serverDsn, $cfg['user'], $cfg['pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $dbName = '`' . $cfg['name'] . '`';
    $serverPdo->exec("CREATE DATABASE IF NOT EXISTS {$dbName} CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
} catch (Throwable $e) {
    error_log('[umkm-ai] Setup database failed: ' . $e->getMessage());
    $detail = $isCli ? ': ' . $e->getMessage() : '';
    json_error('Gagal membuat database. Pastikan MySQL XAMPP aktif dan kredensial api/config.php benar' . $detail, 500);
}

$pdo = db();
$schema = file_get_contents(__DIR__ . '/schema.sql');
if ($schema === false) {
    json_error('File api/schema.sql tidak ditemukan.', 500);
}

$schema = preg_replace('/^\s*--.*$/m', '', $schema) ?? $schema;
$statements = array_filter(array_map('trim', explode(';', $schema)));
foreach ($statements as $statement) {
    if ($statement !== '') {
        $pdo->exec($statement);
    }
}

$emailVerifiedColumn = $pdo->query("SHOW COLUMNS FROM users LIKE 'email_verified_at'")->fetch();
if (!$emailVerifiedColumn) {
    $pdo->exec('ALTER TABLE users ADD COLUMN email_verified_at TIMESTAMP NULL DEFAULT NULL AFTER referred_by_code');
    $pdo->exec('UPDATE users SET email_verified_at = created_at WHERE email_verified_at IS NULL');
}

$userMigrations = [
    'role' => "ENUM('member','admin') NOT NULL DEFAULT 'member' AFTER plan",
    'status' => "ENUM('active','suspended') NOT NULL DEFAULT 'active' AFTER role",
    'last_login_at' => "TIMESTAMP NULL DEFAULT NULL AFTER email_verified_at",
];
$existingUserColumns = array_column($pdo->query('SHOW COLUMNS FROM users')->fetchAll(PDO::FETCH_ASSOC), 'Field');
foreach ($userMigrations as $columnName => $definition) {
    if (!in_array($columnName, $existingUserColumns, true)) {
        $pdo->exec("ALTER TABLE users ADD COLUMN `{$columnName}` {$definition}");
        $existingUserColumns[] = $columnName;
    }
}

$profileColumns = [
    'harga_jual' => "VARCHAR(100) NOT NULL DEFAULT ''",
    'keunggulan' => "VARCHAR(255) NOT NULL DEFAULT ''",
    'channel' => "VARCHAR(150) NOT NULL DEFAULT ''",
];
$existingProfileColumns = array_column($pdo->query('SHOW COLUMNS FROM business_profiles')->fetchAll(PDO::FETCH_ASSOC), 'Field');
foreach ($profileColumns as $columnName => $definition) {
    if (!in_array($columnName, $existingProfileColumns, true)) {
        $afterColumn = $columnName === 'harga_jual' ? 'produk_utama' : ($columnName === 'keunggulan' ? 'harga_jual' : 'keunggulan');
        $pdo->exec("ALTER TABLE business_profiles ADD COLUMN `{$columnName}` {$definition} AFTER `{$afterColumn}`");
        $existingProfileColumns[] = $columnName;
    }
}

$blogCount = (int) $pdo->query('SELECT COUNT(*) FROM blog_posts')->fetchColumn();
if ($blogCount === 0) {
    $seedPosts = [
        [
            'slug' => 'hitung-hpp-umkm',
            'type' => 'artikel',
            'label' => 'Keuangan',
            'title' => 'Panduan Menghitung HPP untuk UMKM Kuliner',
            'excerpt' => 'Langkah praktis menghitung biaya bahan, tenaga kerja, dan overhead agar harga jual tidak rugi.',
            'body' => "Ini adalah halaman contoh artikel. Konten lengkap akan diisi di sini.\n\nGunakan Kalkulator HPP di Dashboard untuk mulai menghitung biaya bahan baku, tenaga kerja, dan overhead per batch.\n\nTambahkan studi kasus usaha nyata dan tips margin saat artikel final dipublikasikan.",
            'date_label' => 'Artikel Contoh',
            'read_time' => '5 menit',
            'event_date' => '',
            'event_location' => '',
            'icon' => 'fa-solid fa-calculator',
        ],
        [
            'slug' => 'pisahkan-uang-usaha',
            'type' => 'artikel',
            'label' => 'Arus Kas',
            'title' => 'Cara Memisahkan Uang Usaha dan Uang Pribadi',
            'excerpt' => 'Kebiasaan sederhana agar arus kas bisnis lebih sehat dan mudah dievaluasi tiap bulan.',
            'body' => "Ini adalah halaman contoh artikel. Konten lengkap akan diisi di sini.\n\nPisahkan rekening atau dompet digital usaha dari kebutuhan pribadi agar laba terlihat jelas.\n\nGunakan Catatan Keuangan di aplikasi untuk mencatat pemasukan dan pengeluaran harian.",
            'date_label' => 'Artikel Contoh',
            'read_time' => '4 menit',
            'event_date' => '',
            'event_location' => '',
            'icon' => 'fa-solid fa-wallet',
        ],
        [
            'slug' => 'workshop-peta-jalan',
            'type' => 'event',
            'label' => 'Event',
            'title' => 'Workshop Online: Menyusun Peta Jalan Bisnis 2026',
            'excerpt' => 'Sesi interaktif memetakan fase bisnis dan menyusun prioritas 90 hari pertama.',
            'body' => "Ini adalah halaman contoh event. Konten lengkap akan diisi di sini.\n\nDetail acara, narasumber, dan tautan pendaftaran akan ditambahkan saat jadwal final dirilis.",
            'date_label' => 'Segera diumumkan',
            'read_time' => 'Online',
            'event_date' => 'Tanggal segera diumumkan',
            'event_location' => 'Online (Zoom)',
            'icon' => 'fa-solid fa-calendar-days',
        ],
        [
            'slug' => 'kelas-wa-marketing',
            'type' => 'event',
            'label' => 'Event',
            'title' => 'Kelas Praktis: Promosi WhatsApp yang Menjual',
            'excerpt' => 'Template pesan, jadwal follow-up, dan cara mengukur hasil promosi WA.',
            'body' => "Ini adalah halaman contoh event. Konten lengkap akan diisi di sini.\n\nMateri akan mencakup template broadcast promo, pesan follow-up, dan pesan upsell yang sopan.",
            'date_label' => 'Segera diumumkan',
            'read_time' => 'Online',
            'event_date' => 'Tanggal segera diumumkan',
            'event_location' => 'Online (Zoom)',
            'icon' => 'fa-brands fa-whatsapp',
        ],
    ];
    $seedPostStmt = $pdo->prepare(
        "INSERT INTO blog_posts (slug, type, label, title, excerpt, body, date_label, read_time, event_date, event_location, icon, status, is_featured, published_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'published', 0, NOW())"
    );
    foreach ($seedPosts as $post) {
        $seedPostStmt->execute([
            $post['slug'], $post['type'], $post['label'], $post['title'], $post['excerpt'], $post['body'],
            $post['date_label'], $post['read_time'], $post['event_date'], $post['event_location'], $post['icon'],
        ]);
    }
}

$seedAdSlots = [
    ['blog-top-banner', 'Ruang Iklan • Banner 728×90', 'Slot sponsor / Google AdSense siap dipasang di sini.'],
    ['blog-infeed', 'Ruang Iklan • In-Feed 300×250', 'Slot iklan di antara daftar artikel/event.'],
    ['blog-detail-top', 'Ruang Iklan • Detail Atas 728×90', 'Slot iklan di atas konten artikel/event.'],
    ['blog-detail-bottom', 'Ruang Iklan • Detail Bawah 300×250', 'Slot iklan di bawah konten artikel/event.'],
];
$seedAdStmt = $pdo->prepare('INSERT IGNORE INTO blog_ad_slots (slot_key, label, description, enabled) VALUES (?, ?, ?, 0)');
foreach ($seedAdSlots as $slot) {
    $seedAdStmt->execute($slot);
}

$tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
json_response([
    'ok' => true,
    'database' => $cfg['name'],
    'tables' => $tables,
    'message' => 'Database siap digunakan.',
]);
