<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';
require_once dirname(__DIR__) . '/mailer.php';

function admin_user_list_item(array $row): array {
    return [
        'id' => (int) $row['id'],
        'name' => (string) $row['name'],
        'email' => (string) $row['email'],
        'plan' => $row['plan'] === 'premium' ? 'premium' : 'free',
        'role' => (string) $row['role'],
        'status' => (string) $row['status'],
        'emailVerified' => !empty($row['email_verified_at']),
        'emailVerifiedAt' => !empty($row['email_verified_at']) ? (string) $row['email_verified_at'] : null,
        'lastLoginAt' => !empty($row['last_login_at']) ? (string) $row['last_login_at'] : null,
        'createdAt' => (string) $row['created_at'],
        'referralCode' => (string) $row['referral_code'],
        'referredBy' => $row['referred_by_code'] !== null ? (string) $row['referred_by_code'] : null,
        'diagnosisPhase' => $row['diagnosis_phase'] !== null ? (int) $row['diagnosis_phase'] : null,
        'progressCount' => isset($row['progress_count']) ? (int) $row['progress_count'] : 0,
        'aiCount' => isset($row['ai_count']) ? (int) $row['ai_count'] : 0,
        'affiliateClicks' => isset($row['affiliate_clicks']) ? (int) $row['affiliate_clicks'] : 0,
    ];
}

function admin_fetch_user_detail(PDO $pdo, int $userId): ?array {
    $stmt = $pdo->prepare(
        "SELECT u.id, u.name, u.email, u.plan, u.role, u.status, u.referral_code, u.referred_by_code, u.email_verified_at, u.last_login_at, u.created_at,
            (SELECT phase FROM diagnosis_results d WHERE d.user_id = u.id LIMIT 1) AS diagnosis_phase,
            (SELECT COUNT(*) FROM roadmap_progress r WHERE r.user_id = u.id) AS progress_count,
            (SELECT COUNT(*) FROM ai_history a WHERE a.user_id = u.id) AS ai_count,
            (SELECT COUNT(*) FROM affiliate_clicks c WHERE c.ref_code = u.referral_code) AS affiliate_clicks
         FROM users u WHERE u.id = ? LIMIT 1"
    );
    $stmt->execute([$userId]);
    $row = $stmt->fetch();
    if (!$row) {
        return null;
    }
    $user = admin_user_list_item($row);

    $diagStmt = $pdo->prepare('SELECT score, phase, answers, completed_at FROM diagnosis_results WHERE user_id = ? LIMIT 1');
    $diagStmt->execute([$userId]);
    $diagRow = $diagStmt->fetch();
    $diagnosis = null;
    if ($diagRow) {
        $answers = json_decode((string) $diagRow['answers'], true);
        $diagnosis = [
            'score' => (int) $diagRow['score'],
            'phase' => (int) $diagRow['phase'],
            'answers' => is_array($answers) ? $answers : [],
            'completedAt' => (string) $diagRow['completed_at'],
        ];
    }

    $progressStmt = $pdo->prepare('SELECT step_id, completed_at FROM roadmap_progress WHERE user_id = ? ORDER BY completed_at ASC');
    $progressStmt->execute([$userId]);
    $completedSteps = array_map('strval', $progressStmt->fetchAll(PDO::FETCH_COLUMN));

    $aiStmt = $pdo->prepare('SELECT id, provider, model, prompt, response, created_at FROM ai_history WHERE user_id = ? ORDER BY created_at DESC, id DESC LIMIT 8');
    $aiStmt->execute([$userId]);
    $aiRows = $aiStmt->fetchAll();
    $aiRecent = array_map(function (array $row): array {
        return [
            'id' => (int) $row['id'],
            'provider' => (string) $row['provider'],
            'model' => (string) $row['model'],
            'promptPreview' => limit_text((string) $row['prompt'], 180),
            'responsePreview' => limit_text((string) $row['response'], 180),
            'createdAt' => (string) $row['created_at'],
        ];
    }, $aiRows);

    $refCode = $user['referralCode'];
    $clicksStmt = $pdo->prepare('SELECT COUNT(*) FROM affiliate_clicks WHERE ref_code = ?');
    $clicksStmt->execute([$refCode]);
    $clicks = (int) $clicksStmt->fetchColumn();
    $signupsStmt = $pdo->prepare('SELECT COUNT(*) FROM users WHERE referred_by_code = ?');
    $signupsStmt->execute([$refCode]);
    $signups = (int) $signupsStmt->fetchColumn();
    $premiumStmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE referred_by_code = ? AND plan = 'premium'");
    $premiumStmt->execute([$refCode]);
    $premiumReferrals = (int) $premiumStmt->fetchColumn();
    $rate = (int) (app_config()['affiliate_commission'] ?? 0);

    $activationStmt = $pdo->prepare('SELECT ar.id, ar.code_used, ar.redeemed_at, ac.label FROM activation_redemptions ar LEFT JOIN activation_codes ac ON ac.id = ar.code_id WHERE ar.user_id = ? ORDER BY ar.redeemed_at DESC, ar.id DESC LIMIT 20');
    $activationStmt->execute([$userId]);
    $activationHistory = array_map(function (array $row): array {
        return [
            'id' => (int) $row['id'],
            'codeUsed' => (string) $row['code_used'],
            'label' => $row['label'] !== null ? (string) $row['label'] : '',
            'redeemedAt' => (string) $row['redeemed_at'],
        ];
    }, $activationStmt->fetchAll());

    return [
        'user' => $user,
        'profile' => get_profile($userId),
        'diagnosis' => $diagnosis,
        'completedSteps' => $completedSteps,
        'aiRecent' => $aiRecent,
        'activationHistory' => $activationHistory,
        'affiliate' => [
            'clicks' => $clicks,
            'signups' => $signups,
            'premiumReferrals' => $premiumReferrals,
            'commission' => $premiumReferrals * $rate,
        ],
    ];
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
    require_admin();

    $id = (int) ($_GET['id'] ?? 0);
    if ($id > 0) {
        $detail = admin_fetch_user_detail(db(), $id);
        if (!$detail) {
            json_error('Pengguna tidak ditemukan.', 404);
        }
        json_response(array_merge(['ok' => true], $detail));
    }

    $pdo = db();
    $pagination = admin_pagination(20, 100);
    $where = [];
    $params = [];

    $q = trim((string) ($_GET['q'] ?? ''));
    if ($q !== '') {
        $where[] = '(u.name LIKE ? OR u.email LIKE ? OR u.referral_code LIKE ?)';
        $like = '%' . $q . '%';
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
    }
    $plan = strtolower(trim((string) ($_GET['plan'] ?? '')));
    if (in_array($plan, ['free', 'premium'], true)) {
        $where[] = 'u.plan = ?';
        $params[] = $plan;
    }
    $verified = strtolower(trim((string) ($_GET['verified'] ?? '')));
    if ($verified === 'yes') {
        $where[] = 'u.email_verified_at IS NOT NULL';
    } elseif ($verified === 'no') {
        $where[] = 'u.email_verified_at IS NULL';
    }
    $status = strtolower(trim((string) ($_GET['status'] ?? '')));
    if (in_array($status, ['active', 'suspended'], true)) {
        $where[] = 'u.status = ?';
        $params[] = $status;
    }
    $role = strtolower(trim((string) ($_GET['role'] ?? '')));
    if (in_array($role, ['member', 'admin'], true)) {
        $where[] = 'u.role = ?';
        $params[] = $role;
    }

    $whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';
    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM users u {$whereSql}");
    $countStmt->execute($params);
    $total = (int) $countStmt->fetchColumn();

    $sql = "SELECT u.id, u.name, u.email, u.plan, u.role, u.status, u.referral_code, u.referred_by_code, u.email_verified_at, u.last_login_at, u.created_at,
        (SELECT phase FROM diagnosis_results d WHERE d.user_id = u.id LIMIT 1) AS diagnosis_phase,
        (SELECT COUNT(*) FROM roadmap_progress r WHERE r.user_id = u.id) AS progress_count,
        (SELECT COUNT(*) FROM ai_history a WHERE a.user_id = u.id) AS ai_count,
        (SELECT COUNT(*) FROM affiliate_clicks c WHERE c.ref_code = u.referral_code) AS affiliate_clicks
        FROM users u {$whereSql} ORDER BY u.created_at DESC, u.id DESC LIMIT {$pagination['perPage']} OFFSET {$pagination['offset']}";
    $listStmt = $pdo->prepare($sql);
    $listStmt->execute($params);
    $items = array_map('admin_user_list_item', $listStmt->fetchAll());

    admin_paginated_response($items, $total, $pagination['page'], $pagination['perPage']);
}

$admin = require_admin_post();
$data = request_json();
$userId = (int) ($data['id'] ?? 0);
$action = strtolower(trim((string) ($data['action'] ?? '')));

if ($userId <= 0 || $action === '') {
    json_error('Aksi atau pengguna tidak valid.', 422);
}

$pdo = db();
$stmt = $pdo->prepare('SELECT id, name, email, plan, role, status, email_verified_at FROM users WHERE id = ? LIMIT 1');
$stmt->execute([$userId]);
$target = $stmt->fetch();
if (!$target) {
    json_error('Pengguna tidak ditemukan.', 404);
}

$message = '';
switch ($action) {
    case 'verify_email':
        $update = $pdo->prepare('UPDATE users SET email_verified_at = IFNULL(email_verified_at, NOW()) WHERE id = ?');
        $update->execute([$userId]);
        admin_audit($admin['id'], 'user_verify_email', 'user', (string) $userId, ['email' => $target['email']]);
        $message = 'Email pengguna berhasil diverifikasi.';
        break;

    case 'unverify_email':
        $update = $pdo->prepare('UPDATE users SET email_verified_at = NULL WHERE id = ?');
        $update->execute([$userId]);
        admin_audit($admin['id'], 'user_unverify_email', 'user', (string) $userId, ['email' => $target['email']]);
        $message = 'Status verifikasi email dicabut.';
        break;

    case 'set_plan':
        $plan = strtolower(trim((string) ($data['plan'] ?? '')));
        if (!in_array($plan, ['free', 'premium'], true)) {
            json_error('Paket tidak valid.', 422);
        }
        $update = $pdo->prepare('UPDATE users SET plan = ? WHERE id = ?');
        $update->execute([$plan, $userId]);
        admin_audit($admin['id'], 'user_set_plan', 'user', (string) $userId, ['email' => $target['email'], 'plan' => $plan]);
        $message = 'Paket pengguna diubah menjadi ' . $plan . '.';
        break;

    case 'suspend':
        if ($userId === $admin['id']) {
            json_error('Admin tidak dapat menangguhkan akunnya sendiri.', 422);
        }
        $update = $pdo->prepare("UPDATE users SET status = 'suspended' WHERE id = ?");
        $update->execute([$userId]);
        admin_audit($admin['id'], 'user_suspend', 'user', (string) $userId, ['email' => $target['email']]);
        $message = 'Akun pengguna ditangguhkan.';
        break;

    case 'activate':
        $update = $pdo->prepare("UPDATE users SET status = 'active' WHERE id = ?");
        $update->execute([$userId]);
        admin_audit($admin['id'], 'user_activate', 'user', (string) $userId, ['email' => $target['email']]);
        $message = 'Akun pengguna diaktifkan kembali.';
        break;

    case 'reset_data':
        $pdo->beginTransaction();
        try {
            $deleteDiag = $pdo->prepare('DELETE FROM diagnosis_results WHERE user_id = ?');
            $deleteDiag->execute([$userId]);
            $deleteProgress = $pdo->prepare('DELETE FROM roadmap_progress WHERE user_id = ?');
            $deleteProgress->execute([$userId]);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
        admin_audit($admin['id'], 'user_reset_data', 'user', (string) $userId, ['email' => $target['email']]);
        $message = 'Diagnosis dan progres roadmap pengguna dikosongkan.';
        break;

    case 'send_password_reset':
        $rawToken = issue_auth_token($userId, 'reset_password', (int) (app_config()['password_reset_ttl'] ?? 3600));
        $mailResult = send_password_reset_email(['name' => $target['name'], 'email' => $target['email']], $rawToken);
        admin_audit($admin['id'], 'user_send_password_reset', 'user', (string) $userId, ['email' => $target['email'], 'mailMode' => $mailResult['mode'] ?? 'log']);
        json_response([
            'ok' => true,
            'message' => !empty($mailResult['sent']) ? 'Link reset password sudah dikirim.' : 'Gagal mengirim email reset password.',
            'mailSent' => !empty($mailResult['sent']),
            'mailMode' => $mailResult['mode'] ?? 'log',
        ]);

    case 'set_role':
        $role = strtolower(trim((string) ($data['role'] ?? '')));
        if (!in_array($role, ['member', 'admin'], true)) {
            json_error('Role tidak valid.', 422);
        }
        if ($role === 'member') {
            if ($userId === $admin['id']) {
                json_error('Admin tidak dapat menurunkan role akunnya sendiri.', 422);
            }
            $activeAdmins = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin' AND status = 'active'")->fetchColumn();
            if ($target['role'] === 'admin' && $target['status'] === 'active' && $activeAdmins <= 1) {
                json_error('Minimal harus ada satu admin aktif.', 422);
            }
        }
        $update = $pdo->prepare('UPDATE users SET role = ? WHERE id = ?');
        $update->execute([$role, $userId]);
        admin_audit($admin['id'], 'user_set_role', 'user', (string) $userId, ['email' => $target['email'], 'role' => $role]);
        $message = 'Role pengguna diubah menjadi ' . $role . '.';
        break;

    default:
        json_error('Aksi tidak dikenal.', 422);
}

json_response(['ok' => true, 'message' => $message]);
