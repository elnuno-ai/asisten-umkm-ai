<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

require_method('POST');
$user = require_verified_user();
$data = request_json();

$code = strtoupper(trim((string) ($data['code'] ?? '')));
if ($code === '' || !preg_match('/^[A-Z0-9_-]{3,64}$/', $code)) {
    json_error('Kode aktivasi salah atau tidak valid.', 422);
}

$pdo = db();
$pdo->beginTransaction();
try {
    $fetchUser = $pdo->prepare('SELECT id, name, email, plan, referral_code, referred_by_code, email_verified_at, created_at FROM users WHERE id = ? FOR UPDATE');
    $fetchUser->execute([$user['id']]);
    $row = $fetchUser->fetch();
    if (!$row) {
        throw new DomainException('Akun tidak ditemukan.');
    }

    if ($row['plan'] === 'premium') {
        $pdo->commit();
        json_response(['ok' => true, 'user' => map_user($row), 'alreadyPremium' => true]);
    }

    $codeStmt = $pdo->prepare('SELECT * FROM activation_codes WHERE code = ? LIMIT 1 FOR UPDATE');
    $codeStmt->execute([$code]);
    $dbCode = $codeStmt->fetch();

    if ($dbCode) {
        if (!(int) $dbCode['active']) {
            throw new DomainException('Kode aktivasi sudah tidak aktif.');
        }
        if (!empty($dbCode['expires_at']) && strtotime((string) $dbCode['expires_at']) <= time()) {
            throw new DomainException('Kode aktivasi sudah kedaluwarsa.');
        }
        $maxUses = (int) $dbCode['max_uses'];
        if ($maxUses > 0 && (int) $dbCode['used_count'] >= $maxUses) {
            throw new DomainException('Kuota kode aktivasi sudah habis.');
        }

        $increment = $pdo->prepare('UPDATE activation_codes SET used_count = used_count + 1 WHERE id = ?');
        $increment->execute([(int) $dbCode['id']]);

        $updatePlan = $pdo->prepare("UPDATE users SET plan = 'premium' WHERE id = ?");
        $updatePlan->execute([$user['id']]);

        $redeem = $pdo->prepare('INSERT INTO activation_redemptions (code_id, user_id, code_used) VALUES (?, ?, ?)');
        $redeem->execute([(int) $dbCode['id'], $user['id'], $code]);
    } else {
        $expected = strtoupper(trim((string) (app_config()['license_code'] ?? '')));
        if ($expected === '' || !hash_equals($expected, $code)) {
            throw new DomainException('Kode aktivasi salah atau tidak valid.');
        }

        $updatePlan = $pdo->prepare("UPDATE users SET plan = 'premium' WHERE id = ?");
        $updatePlan->execute([$user['id']]);

        $redeem = $pdo->prepare('INSERT INTO activation_redemptions (code_id, user_id, code_used) VALUES (NULL, ?, ?)');
        $redeem->execute([$user['id'], $code]);
    }

    $pdo->commit();
    $fetchUser->execute([$user['id']]);
    $row = $fetchUser->fetch();
} catch (DomainException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    json_error($e->getMessage(), 422);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    throw $e;
}

json_response([
    'ok' => true,
    'user' => map_user($row),
]);
