<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

require_method('POST');
$user = require_user();
$data = request_json();

$fields = [
    'namaBisnis' => 'nama_bisnis',
    'jenisUsaha' => 'jenis_usaha',
    'lokasi' => 'lokasi',
    'targetPembeli' => 'target_pembeli',
    'produkUtama' => 'produk_utama',
    'toneKomunikasi' => 'tone_komunikasi',
];
$limits = [
    'namaBisnis' => 150,
    'jenisUsaha' => 150,
    'lokasi' => 150,
    'targetPembeli' => 255,
    'produkUtama' => 255,
    'toneKomunikasi' => 100,
];

$values = [];
foreach ($fields as $key => $column) {
    $values[$key] = limit_text((string) ($data[$key] ?? ''), $limits[$key]);
}

$pdo = db();
$stmt = $pdo->prepare(
    'INSERT INTO business_profiles (user_id, nama_bisnis, jenis_usaha, lokasi, target_pembeli, produk_utama, tone_komunikasi)
     VALUES (?, ?, ?, ?, ?, ?, ?)
     ON DUPLICATE KEY UPDATE
        nama_bisnis = VALUES(nama_bisnis),
        jenis_usaha = VALUES(jenis_usaha),
        lokasi = VALUES(lokasi),
        target_pembeli = VALUES(target_pembeli),
        produk_utama = VALUES(produk_utama),
        tone_komunikasi = VALUES(tone_komunikasi)'
);
$stmt->execute([
    $user['id'],
    $values['namaBisnis'],
    $values['jenisUsaha'],
    $values['lokasi'],
    $values['targetPembeli'],
    $values['produkUtama'],
    $values['toneKomunikasi'],
]);

json_response(['ok' => true, 'profile' => $values]);
