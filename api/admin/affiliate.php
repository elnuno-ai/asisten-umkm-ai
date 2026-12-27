<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

function admin_affiliate_base_query(PDO $pdo, string $extraWhere = '', array $params = []): array {
    $rate = (int) (app_config()['affiliate_commission'] ?? 0);
    $sql = "SELECT u.id, u.name, u.email, u.plan, u.status, u.referral_code, u.created_at,
        (SELECT COUNT(*) FROM affiliate_clicks ac WHERE ac.ref_code = u.referral_code) AS clicks,
        (SELECT COUNT(*) FROM users su WHERE su.referred_by_code = u.referral_code) AS signups,
        (SELECT COUNT(*) FROM users pu WHERE pu.referred_by_code = u.referral_code AND pu.plan = 'premium') AS premium_referrals,
        (SELECT COALESCE(SUM(ap.amount), 0) FROM affiliate_payouts ap WHERE ap.affiliate_user_id = u.id AND ap.status = 'paid') AS commission_paid
        FROM users u
        WHERE ((SELECT COUNT(*) FROM affiliate_clicks ac WHERE ac.ref_code = u.referral_code) > 0
            OR (SELECT COUNT(*) FROM users su WHERE su.referred_by_code = u.referral_code) > 0) {$extraWhere}
        ORDER BY signups DESC, clicks DESC, u.id ASC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();
    return array_map(function (array $row) use ($rate): array {
        $premiumReferrals = (int) $row['premium_referrals'];
        $earned = $premiumReferrals * $rate;
        $paid = (int) $row['commission_paid'];
        return [
            'id' => (int) $row['id'],
            'name' => (string) $row['name'],
            'email' => (string) $row['email'],
            'plan' => $row['plan'] === 'premium' ? 'premium' : 'free',
            'status' => (string) $row['status'],
            'referralCode' => (string) $row['referral_code'],
            'createdAt' => (string) $row['created_at'],
            'clicks' => (int) $row['clicks'],
            'signups' => (int) $row['signups'],
            'premiumReferrals' => $premiumReferrals,
            'commissionEarned' => $earned,
            'commissionPaid' => $paid,
            'commissionOutstanding' => max(0, $earned - $paid),
        ];
    }, $rows);
}

function admin_map_payout(array $row): array {
    return [
        'id' => (int) $row['id'],
        'affiliateUserId' => (int) $row['affiliate_user_id'],
        'referredUserId' => (int) $row['referred_user_id'],
        'affiliateName' => (string) ($row['affiliate_name'] ?? ''),
        'affiliateEmail' => (string) ($row['affiliate_email'] ?? ''),
        'referredName' => (string) ($row['referred_name'] ?? ''),
        'referredEmail' => (string) ($row['referred_email'] ?? ''),
        'amount' => (int) $row['amount'],
        'status' => $row['status'] === 'paid' ? 'paid' : 'unpaid',
        'note' => (string) ($row['note'] ?? ''),
        'paidAt' => !empty($row['paid_at']) ? (string) $row['paid_at'] : null,
        'createdAt' => (string) $row['created_at'],
        'updatedAt' => (string) $row['updated_at'],
    ];
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
    require_admin();
    $pdo = db();
    $rate = (int) (app_config()['affiliate_commission'] ?? 0);

    $summary = [
        'clicks' => (int) $pdo->query('SELECT COUNT(*) FROM affiliate_clicks')->fetchColumn(),
        'signups' => (int) $pdo->query('SELECT COUNT(*) FROM users WHERE referred_by_code IS NOT NULL')->fetchColumn(),
        'premiumReferrals' => (int) $pdo->query("SELECT COUNT(*) FROM users WHERE referred_by_code IS NOT NULL AND plan = 'premium'")->fetchColumn(),
        'commissionRate' => $rate,
    ];
    $summary['commissionEarned'] = $summary['premiumReferrals'] * $rate;
    $summary['commissionPaid'] = (int) $pdo->query("SELECT COALESCE(SUM(amount), 0) FROM affiliate_payouts WHERE status = 'paid'")->fetchColumn();
    $summary['commissionOutstanding'] = max(0, $summary['commissionEarned'] - $summary['commissionPaid']);

    $affiliateId = (int) ($_GET['affiliateId'] ?? 0);
    if ($affiliateId > 0) {
        $stmt = $pdo->prepare("SELECT u.id, u.name, u.email, u.plan, u.status, u.referral_code, u.created_at,
            (SELECT COUNT(*) FROM affiliate_clicks ac WHERE ac.ref_code = u.referral_code) AS clicks,
            (SELECT COUNT(*) FROM users su WHERE su.referred_by_code = u.referral_code) AS signups,
            (SELECT COUNT(*) FROM users pu WHERE pu.referred_by_code = u.referral_code AND pu.plan = 'premium') AS premium_referrals,
            (SELECT COALESCE(SUM(ap.amount), 0) FROM affiliate_payouts ap WHERE ap.affiliate_user_id = u.id AND ap.status = 'paid') AS commission_paid
            FROM users u WHERE u.id = ? LIMIT 1");
        $stmt->execute([$affiliateId]);
        $row = $stmt->fetch();
        if (!$row) {
            json_error('Mitra afiliasi tidak ditemukan.', 404);
        }
        $premiumReferrals = (int) $row['premium_referrals'];
        $earned = $premiumReferrals * $rate;
        $paid = (int) $row['commission_paid'];
        $affiliate = [
            'id' => (int) $row['id'],
            'name' => (string) $row['name'],
            'email' => (string) $row['email'],
            'plan' => $row['plan'] === 'premium' ? 'premium' : 'free',
            'status' => (string) $row['status'],
            'referralCode' => (string) $row['referral_code'],
            'createdAt' => (string) $row['created_at'],
            'clicks' => (int) $row['clicks'],
            'signups' => (int) $row['signups'],
            'premiumReferrals' => $premiumReferrals,
            'commissionEarned' => $earned,
            'commissionPaid' => $paid,
            'commissionOutstanding' => max(0, $earned - $paid),
        ];

        $refStmt = $pdo->prepare(
            'SELECT ru.id, ru.name, ru.email, ru.plan, ru.status, ru.created_at,
                ap.id AS payout_id, ap.amount AS payout_amount, ap.status AS payout_status, ap.note AS payout_note, ap.paid_at AS payout_paid_at, ap.updated_at AS payout_updated_at
             FROM users ru
             LEFT JOIN affiliate_payouts ap ON ap.referred_user_id = ru.id
             WHERE ru.referred_by_code = ?
             ORDER BY ru.created_at DESC, ru.id DESC'
        );
        $refStmt->execute([$row['referral_code']]);
        $referrals = array_map(function (array $ref) use ($rate): array {
            $isPremium = $ref['plan'] === 'premium';
            $payoutStatus = $ref['payout_status'] === 'paid' ? 'paid' : 'unpaid';
            return [
                'id' => (int) $ref['id'],
                'name' => (string) $ref['name'],
                'email' => (string) $ref['email'],
                'plan' => $isPremium ? 'premium' : 'free',
                'status' => (string) $ref['status'],
                'createdAt' => (string) $ref['created_at'],
                'commissionAmount' => $ref['payout_id'] ? (int) $ref['payout_amount'] : ($isPremium ? $rate : 0),
                'payoutStatus' => $payoutStatus,
                'payoutId' => $ref['payout_id'] ? (int) $ref['payout_id'] : null,
                'note' => (string) ($ref['payout_note'] ?? ''),
                'paidAt' => !empty($ref['payout_paid_at']) ? (string) $ref['payout_paid_at'] : null,
                'payoutUpdatedAt' => !empty($ref['payout_updated_at']) ? (string) $ref['payout_updated_at'] : null,
            ];
        }, $refStmt->fetchAll());

        json_response([
            'ok' => true,
            'summary' => $summary,
            'affiliate' => $affiliate,
            'referrals' => $referrals,
        ]);
    }

    $q = trim((string) ($_GET['q'] ?? ''));
    $extraWhere = '';
    $params = [];
    if ($q !== '') {
        $extraWhere = ' AND (u.name LIKE ? OR u.email LIKE ? OR u.referral_code LIKE ?)';
        $like = '%' . $q . '%';
        $params = [$like, $like, $like];
    }
    $affiliates = admin_affiliate_base_query($pdo, $extraWhere, $params);

    $payouts = $pdo->query(
        'SELECT ap.id, ap.affiliate_user_id, ap.referred_user_id, ap.amount, ap.status, ap.note, ap.paid_at, ap.created_at, ap.updated_at,
            au.name AS affiliate_name, au.email AS affiliate_email, ru.name AS referred_name, ru.email AS referred_email
         FROM affiliate_payouts ap
         JOIN users au ON au.id = ap.affiliate_user_id
         JOIN users ru ON ru.id = ap.referred_user_id
         ORDER BY COALESCE(ap.paid_at, ap.updated_at) DESC, ap.id DESC LIMIT 100'
    )->fetchAll();

    json_response([
        'ok' => true,
        'summary' => $summary,
        'affiliates' => $affiliates,
        'payouts' => array_map('admin_map_payout', $payouts),
    ]);
}

$admin = require_admin_post();
$data = request_json();
$action = strtolower(trim((string) ($data['action'] ?? '')));
$referredUserId = (int) ($data['referredUserId'] ?? 0);
$note = limit_text((string) ($data['note'] ?? ''), 255);

if ($referredUserId <= 0) {
    json_error('Referral tidak valid.', 422);
}

$pdo = db();
$refStmt = $pdo->prepare('SELECT id, name, email, plan, referred_by_code FROM users WHERE id = ? LIMIT 1');
$refStmt->execute([$referredUserId]);
$referred = $refStmt->fetch();
if (!$referred || empty($referred['referred_by_code'])) {
    json_error('User referral tidak ditemukan.', 404);
}

$affStmt = $pdo->prepare('SELECT id, name, email FROM users WHERE referral_code = ? LIMIT 1');
$affStmt->execute([(string) $referred['referred_by_code']]);
$affiliate = $affStmt->fetch();
if (!$affiliate) {
    json_error('Akun afiliasi tidak ditemukan.', 404);
}

if ($action === 'mark_paid') {
    if ($referred['plan'] !== 'premium') {
        json_error('Komisi hanya berlaku untuk referral dengan paket premium.', 422);
    }
    $rate = (int) (app_config()['affiliate_commission'] ?? 0);
    $stmt = $pdo->prepare(
        "INSERT INTO affiliate_payouts (affiliate_user_id, referred_user_id, amount, status, note, paid_at, created_by)
         VALUES (?, ?, ?, 'paid', ?, NOW(), ?)
         ON DUPLICATE KEY UPDATE
            affiliate_user_id = VALUES(affiliate_user_id),
            amount = VALUES(amount),
            status = 'paid',
            note = VALUES(note),
            paid_at = NOW(),
            created_by = VALUES(created_by)"
    );
    $stmt->execute([(int) $affiliate['id'], $referredUserId, $rate, $note, $admin['id']]);
    admin_audit($admin['id'], 'affiliate_mark_paid', 'user', (string) $referredUserId, ['affiliateId' => (int) $affiliate['id'], 'amount' => $rate, 'note' => $note]);
    json_response(['ok' => true, 'message' => 'Komisi ditandai sudah dibayar.']);
}

if ($action === 'mark_unpaid') {
    $fetch = $pdo->prepare('SELECT id FROM affiliate_payouts WHERE referred_user_id = ? LIMIT 1');
    $fetch->execute([$referredUserId]);
    if (!$fetch->fetchColumn()) {
        json_error('Belum ada catatan payout untuk referral ini.', 404);
    }
    $stmt = $pdo->prepare("UPDATE affiliate_payouts SET status = 'unpaid', paid_at = NULL, note = ? WHERE referred_user_id = ?");
    $stmt->execute([$note, $referredUserId]);
    admin_audit($admin['id'], 'affiliate_mark_unpaid', 'user', (string) $referredUserId, ['affiliateId' => (int) $affiliate['id'], 'note' => $note]);
    json_response(['ok' => true, 'message' => 'Status komisi dikembalikan menjadi belum dibayar.']);
}

json_error('Aksi tidak dikenal.', 422);
