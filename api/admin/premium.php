<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

function admin_map_activation_code(array $row): array {
    return [
        'id' => (int) $row['id'],
        'code' => (string) $row['code'],
        'label' => (string) ($row['label'] ?? ''),
        'maxUses' => (int) $row['max_uses'],
        'usedCount' => (int) $row['used_count'],
        'active' => !empty($row['active']),
        'expiresAt' => !empty($row['expires_at']) ? (string) $row['expires_at'] : null,
        'createdAt' => (string) $row['created_at'],
        'updatedAt' => (string) $row['updated_at'],
    ];
}

function admin_normalize_datetime(string $value): ?string {
    $value = trim($value);
    if ($value === '') {
        return null;
    }
    $value = str_replace('T', ' ', $value);
    if (preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/', $value)) {
        $value .= ':00';
    }
    $dt = DateTime::createFromFormat('Y-m-d H:i:s', $value);
    if (!$dt || $dt->format('Y-m-d H:i:s') !== $value) {
        return null;
    }
    return $value;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
    require_admin();
    $pdo = db();

    $premiumUsers = $pdo->query("SELECT id, name, email, referral_code, referred_by_code, status, email_verified_at, last_login_at, created_at FROM users WHERE plan = 'premium' ORDER BY created_at DESC, id DESC")->fetchAll();
    $premiumMapped = array_map(function (array $row): array {
        return [
            'id' => (int) $row['id'],
            'name' => (string) $row['name'],
            'email' => (string) $row['email'],
            'referralCode' => (string) $row['referral_code'],
            'referredBy' => $row['referred_by_code'] !== null ? (string) $row['referred_by_code'] : null,
            'status' => (string) $row['status'],
            'emailVerified' => !empty($row['email_verified_at']),
            'lastLoginAt' => !empty($row['last_login_at']) ? (string) $row['last_login_at'] : null,
            'createdAt' => (string) $row['created_at'],
        ];
    }, $premiumUsers);

    $codes = array_map('admin_map_activation_code', $pdo->query('SELECT * FROM activation_codes ORDER BY active DESC, id DESC')->fetchAll());

    $redemptions = $pdo->query(
        'SELECT ar.id, ar.code_id, ar.user_id, ar.code_used, ar.redeemed_at, u.name AS user_name, u.email AS user_email, ac.label AS code_label
         FROM activation_redemptions ar
         JOIN users u ON u.id = ar.user_id
         LEFT JOIN activation_codes ac ON ac.id = ar.code_id
         ORDER BY ar.redeemed_at DESC, ar.id DESC LIMIT 100'
    )->fetchAll();
    $redemptionsMapped = array_map(function (array $row): array {
        return [
            'id' => (int) $row['id'],
            'codeId' => !empty($row['code_id']) ? (int) $row['code_id'] : null,
            'userId' => (int) $row['user_id'],
            'userName' => (string) $row['user_name'],
            'userEmail' => (string) $row['user_email'],
            'codeUsed' => (string) $row['code_used'],
            'codeLabel' => $row['code_label'] !== null ? (string) $row['code_label'] : '',
            'redeemedAt' => (string) $row['redeemed_at'],
        ];
    }, $redemptions);

    json_response([
        'ok' => true,
        'premiumUsers' => $premiumMapped,
        'codes' => $codes,
        'fallbackCode' => strtoupper(trim((string) (app_config()['license_code'] ?? ''))),
        'redemptions' => $redemptionsMapped,
    ]);
}

$admin = require_admin_post();
$data = request_json();
$pdo = db();
$action = strtolower(trim((string) ($data['action'] ?? 'save_code')));

if ($action === 'save_code') {
    $id = (int) ($data['id'] ?? 0);
    $code = strtoupper(trim((string) ($data['code'] ?? '')));
    if (!preg_match('/^[A-Z0-9_-]{3,64}$/', $code)) {
        json_error('Kode harus 3-64 karakter dan hanya berisi huruf, angka, - atau _.', 422);
    }
    $label = limit_text((string) ($data['label'] ?? ''), 150);
    $maxUses = (int) ($data['maxUses'] ?? 0);
    if ($maxUses < 0) {
        $maxUses = 0;
    }
    $maxUses = min(1000000, $maxUses);
    $active = !empty($data['active']) ? 1 : 0;
    $expiresInput = trim((string) ($data['expiresAt'] ?? ''));
    $expiresAt = admin_normalize_datetime($expiresInput);
    if ($expiresInput !== '' && $expiresAt === null) {
        json_error('Format tanggal kedaluwarsa tidak valid.', 422);
    }

    $check = $pdo->prepare('SELECT id FROM activation_codes WHERE code = ? AND id <> ? LIMIT 1');
    $check->execute([$code, $id]);
    if ($check->fetchColumn()) {
        json_error('Kode aktivasi sudah ada.', 422);
    }

    if ($id > 0) {
        $fetch = $pdo->prepare('SELECT id FROM activation_codes WHERE id = ? LIMIT 1');
        $fetch->execute([$id]);
        if (!$fetch->fetchColumn()) {
            json_error('Kode aktivasi tidak ditemukan.', 404);
        }
        $stmt = $pdo->prepare('UPDATE activation_codes SET code = ?, label = ?, max_uses = ?, active = ?, expires_at = ? WHERE id = ?');
        $stmt->execute([$code, $label, $maxUses, $active, $expiresAt, $id]);
        admin_audit($admin['id'], 'activation_code_update', 'activation_code', (string) $id, ['code' => $code, 'maxUses' => $maxUses, 'active' => (bool) $active, 'expiresAt' => $expiresAt]);
        $message = 'Kode aktivasi diperbarui.';
    } else {
        $stmt = $pdo->prepare('INSERT INTO activation_codes (code, label, max_uses, active, expires_at) VALUES (?, ?, ?, ?, ?)');
        $stmt->execute([$code, $label, $maxUses, $active, $expiresAt]);
        $id = (int) $pdo->lastInsertId();
        admin_audit($admin['id'], 'activation_code_create', 'activation_code', (string) $id, ['code' => $code, 'maxUses' => $maxUses, 'active' => (bool) $active, 'expiresAt' => $expiresAt]);
        $message = 'Kode aktivasi dibuat.';
    }

    $fetch = $pdo->prepare('SELECT * FROM activation_codes WHERE id = ? LIMIT 1');
    $fetch->execute([$id]);
    json_response(['ok' => true, 'message' => $message, 'code' => admin_map_activation_code($fetch->fetch())]);
}

if ($action === 'toggle_code') {
    $id = (int) ($data['id'] ?? 0);
    $active = !empty($data['active']) ? 1 : 0;
    $fetch = $pdo->prepare('SELECT * FROM activation_codes WHERE id = ? LIMIT 1');
    $fetch->execute([$id]);
    $existing = $fetch->fetch();
    if (!$existing) {
        json_error('Kode aktivasi tidak ditemukan.', 404);
    }
    $stmt = $pdo->prepare('UPDATE activation_codes SET active = ? WHERE id = ?');
    $stmt->execute([$active, $id]);
    admin_audit($admin['id'], 'activation_code_toggle', 'activation_code', (string) $id, ['code' => $existing['code'], 'active' => (bool) $active]);
    json_response(['ok' => true, 'message' => $active ? 'Kode diaktifkan.' : 'Kode dinonaktifkan.']);
}

if ($action === 'delete_code') {
    $id = (int) ($data['id'] ?? 0);
    $fetch = $pdo->prepare('SELECT * FROM activation_codes WHERE id = ? LIMIT 1');
    $fetch->execute([$id]);
    $existing = $fetch->fetch();
    if (!$existing) {
        json_error('Kode aktivasi tidak ditemukan.', 404);
    }
    $stmt = $pdo->prepare('DELETE FROM activation_codes WHERE id = ?');
    $stmt->execute([$id]);
    admin_audit($admin['id'], 'activation_code_delete', 'activation_code', (string) $id, ['code' => $existing['code'], 'usedCount' => (int) $existing['used_count']]);
    json_response(['ok' => true, 'message' => 'Kode aktivasi dihapus. Riwayat redeem tetap tersimpan.']);
}

json_error('Aksi tidak dikenal.', 422);
