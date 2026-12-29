<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
    $admin = require_admin();
    $pdo = db();
    $admins = $pdo->query("SELECT id, name, email, status, last_login_at, created_at FROM users WHERE role = 'admin' ORDER BY id ASC")->fetchAll();
    $adminsMapped = array_map(function (array $row) use ($admin): array {
        return [
            'id' => (int) $row['id'],
            'name' => (string) $row['name'],
            'email' => (string) $row['email'],
            'status' => (string) $row['status'],
            'lastLoginAt' => !empty($row['last_login_at']) ? (string) $row['last_login_at'] : null,
            'createdAt' => (string) $row['created_at'],
            'isSelf' => (int) $row['id'] === $admin['id'],
        ];
    }, $admins);

    $cfg = app_config();
    $mail = $cfg['mail'] ?? [];
    json_response([
        'ok' => true,
        'admin' => $admin,
        'admins' => $adminsMapped,
        'config' => [
            'mailMode' => strtolower(trim((string) ($mail['mode'] ?? 'log'))),
            'appUrl' => app_base_url(),
            'adminUrl' => app_base_url() . '/admin.html',
            'verificationTtl' => (int) ($cfg['email_verification_ttl'] ?? 86400),
            'passwordResetTtl' => (int) ($cfg['password_reset_ttl'] ?? 3600),
            'tokenCooldown' => (int) ($cfg['auth_token_cooldown'] ?? 60),
            'fallbackLicenseCode' => strtoupper(trim((string) ($cfg['license_code'] ?? ''))),
            'affiliateCommission' => (int) ($cfg['affiliate_commission'] ?? 0),
            'aiMaxPerHour' => (int) ($cfg['ai']['max_per_hour'] ?? 30),
            'providers' => ai_providers_public(),
        ],
    ]);
}

$admin = require_admin_post();
$data = request_json();
$action = strtolower(trim((string) ($data['action'] ?? '')));
$pdo = db();

if ($action === 'profile') {
    $name = limit_text((string) ($data['name'] ?? ''), 100);
    if (strlen($name) < 2) {
        json_error('Nama admin minimal 2 karakter.', 422);
    }
    $stmt = $pdo->prepare('UPDATE users SET name = ? WHERE id = ?');
    $stmt->execute([$name, $admin['id']]);
    admin_audit($admin['id'], 'admin_profile_update', 'admin', (string) $admin['id'], ['name' => $name]);
    json_response(['ok' => true, 'message' => 'Profil admin diperbarui.', 'admin' => array_merge($admin, ['name' => $name])]);
}

if ($action === 'change_email') {
    $newEmail = strtolower(trim((string) ($data['email'] ?? '')));
    $currentPassword = (string) ($data['currentPassword'] ?? '');
    if ($newEmail === '' || strlen($newEmail) > 190 || !filter_var($newEmail, FILTER_VALIDATE_EMAIL)) {
        json_error('Masukkan alamat email baru yang valid.', 422);
    }
    if ($currentPassword === '') {
        json_error('Password saat ini wajib diisi untuk mengubah email.', 422);
    }
    $stmt = $pdo->prepare('SELECT email, password_hash FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([$admin['id']]);
    $existing = $stmt->fetch();
    if (!$existing || !password_verify($currentPassword, (string) $existing['password_hash'])) {
        json_error('Password saat ini salah.', 422);
    }
    $oldEmail = strtolower(trim((string) $existing['email']));
    if ($newEmail === $oldEmail) {
        json_error('Email baru sama dengan email saat ini.', 422);
    }
    $check = $pdo->prepare('SELECT id FROM users WHERE email = ? AND id <> ? LIMIT 1');
    $check->execute([$newEmail, $admin['id']]);
    if ($check->fetchColumn()) {
        json_error('Email sudah dipakai akun lain.', 409);
    }
    try {
        $update = $pdo->prepare('UPDATE users SET email = ? WHERE id = ?');
        $update->execute([$newEmail, $admin['id']]);
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            json_error('Email sudah dipakai akun lain.', 409);
        }
        throw $e;
    }
    admin_audit($admin['id'], 'admin_change_email', 'admin', (string) $admin['id'], ['oldEmail' => $oldEmail, 'newEmail' => $newEmail]);
    json_response([
        'ok' => true,
        'message' => 'Email admin berhasil diubah. Gunakan email baru untuk login berikutnya.',
        'admin' => array_merge($admin, ['email' => $newEmail]),
    ]);
}

if ($action === 'change_password') {
    $currentPassword = (string) ($data['currentPassword'] ?? '');
    $newPassword = (string) ($data['newPassword'] ?? '');
    if ($currentPassword === '' || strlen($newPassword) < 8) {
        json_error('Password saat ini wajib diisi dan password baru minimal 8 karakter.', 422);
    }
    $stmt = $pdo->prepare('SELECT password_hash FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([$admin['id']]);
    $hash = $stmt->fetchColumn();
    if (!$hash || !password_verify($currentPassword, (string) $hash)) {
        json_error('Password saat ini salah.', 422);
    }
    $update = $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
    $update->execute([password_hash($newPassword, PASSWORD_DEFAULT), $admin['id']]);
    admin_audit($admin['id'], 'admin_change_password', 'admin', (string) $admin['id']);
    json_response(['ok' => true, 'message' => 'Password admin berhasil diubah.']);
}

json_error('Aksi tidak dikenal.', 422);
