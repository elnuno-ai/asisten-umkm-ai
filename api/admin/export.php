<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';
require_once dirname(__DIR__) . '/payments_lib.php';

require_method('GET');
require_admin();

$pdo = db();
$type = strtolower(trim((string) ($_GET['type'] ?? 'users')));
$allowed = ['users', 'leads', 'affiliate', 'ai', 'payments'];
if (!in_array($type, $allowed, true)) {
    json_error('Jenis ekspor tidak dikenal.', 422);
}

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="bisnisasisten-' . $type . '-' . date('Ymd-His') . '.csv"');
header('Cache-Control: no-store');

$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF");
$writeRow = function (array $row) use ($out): void {
    fputcsv($out, $row, ',', '"', '\\');
};

if ($type === 'users') {
    $writeRow( ['ID', 'Nama', 'Email', 'Role', 'Status', 'Plan', 'Terverifikasi', 'Referral Code', 'Referred By', 'Dibuat', 'Login Terakhir']);
    $stmt = $pdo->query('SELECT id, name, email, role, status, plan, email_verified_at, referral_code, referred_by_code, created_at, last_login_at FROM users ORDER BY id ASC');
    while ($row = $stmt->fetch()) {
        $writeRow( [
            $row['id'],
            $row['name'],
            $row['email'],
            $row['role'],
            $row['status'],
            $row['plan'],
            !empty($row['email_verified_at']) ? 'ya' : 'tidak',
            $row['referral_code'],
            $row['referred_by_code'] ?? '',
            $row['created_at'],
            $row['last_login_at'] ?? '',
        ]);
    }
} elseif ($type === 'leads') {
    $writeRow( ['ID', 'Email', 'Sumber', 'Dibuat']);
    $stmt = $pdo->query('SELECT id, email, source, created_at FROM blog_leads ORDER BY created_at DESC, id DESC');
    while ($row = $stmt->fetch()) {
        $writeRow( [$row['id'], $row['email'], $row['source'], $row['created_at']]);
    }
} elseif ($type === 'affiliate') {
    $writeRow( ['ID', 'Nama', 'Email', 'Referral Code', 'Plan', 'Status', 'Klik', 'Signup', 'Referral Premium', 'Komisi Earned', 'Komisi Paid', 'Komisi Outstanding']);
    $rate = (int) (app_config()['affiliate_commission'] ?? 0);
    $stmt = $pdo->query(
        "SELECT u.id, u.name, u.email, u.plan, u.status, u.referral_code,
            (SELECT COUNT(*) FROM affiliate_clicks ac WHERE ac.ref_code = u.referral_code) AS clicks,
            (SELECT COUNT(*) FROM users su WHERE su.referred_by_code = u.referral_code) AS signups,
            (SELECT COUNT(*) FROM users pu WHERE pu.referred_by_code = u.referral_code AND pu.plan = 'premium') AS premium_referrals,
            (SELECT COALESCE(SUM(ap.amount), 0) FROM affiliate_payouts ap WHERE ap.affiliate_user_id = u.id AND ap.status = 'paid') AS commission_paid
         FROM users u
         WHERE ((SELECT COUNT(*) FROM affiliate_clicks ac WHERE ac.ref_code = u.referral_code) > 0
             OR (SELECT COUNT(*) FROM users su WHERE su.referred_by_code = u.referral_code) > 0)
         ORDER BY signups DESC, clicks DESC, u.id ASC"
    );
    while ($row = $stmt->fetch()) {
        $premium = (int) $row['premium_referrals'];
        $earned = $premium * $rate;
        $paid = (int) $row['commission_paid'];
        $writeRow( [
            $row['id'], $row['name'], $row['email'], $row['referral_code'], $row['plan'], $row['status'],
            $row['clicks'], $row['signups'], $premium, $earned, $paid, max(0, $earned - $paid),
        ]);
    }
} elseif ($type === 'payments') {
    $writeRow( ['ID', 'Pengguna', 'Email', 'Ref ID', 'Metode', 'Nominal', 'Total Bayar', 'Fee', 'Status', 'Trx Reference', 'Dibuat', 'Dibayar']);
    $stmt = $pdo->query(
        'SELECT t.*, u.name AS user_name, u.email AS user_email
         FROM payment_transactions t JOIN users u ON u.id = t.user_id
         ORDER BY t.created_at DESC, t.id DESC'
    );
    while ($row = $stmt->fetch()) {
        $tx = payment_map_transaction($row, false);
        $writeRow( [
            $tx['id'], $tx['userName'], $tx['userEmail'], $tx['refId'], $tx['methodName'],
            $tx['amount'], $tx['totalBayar'], $tx['totalFee'], $tx['status'], $tx['trxReference'],
            $tx['createdAt'], $tx['paidAt'] ?? '',
        ]);
    }
} else {
    $writeRow( ['User ID', 'Nama', 'Email', 'Provider', 'Jumlah Panggilan', 'Terakhir Dipakai']);
    $stmt = $pdo->query(
        'SELECT a.user_id, u.name, u.email, a.provider, COUNT(*) AS calls, MAX(a.created_at) AS last_used
         FROM ai_history a JOIN users u ON u.id = a.user_id
         GROUP BY a.user_id, u.name, u.email, a.provider
         ORDER BY calls DESC'
    );
    while ($row = $stmt->fetch()) {
        $writeRow( [$row['user_id'], $row['name'], $row['email'], $row['provider'], $row['calls'], $row['last_used']]);
    }
}

fclose($out);
exit;
