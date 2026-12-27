<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

require_method('GET');
require_admin();

$pdo = db();
$scalar = function (string $sql, array $params = []) use ($pdo) {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchColumn();
};

$totalUsers = (int) $scalar('SELECT COUNT(*) FROM users');
$verifiedUsers = (int) $scalar('SELECT COUNT(*) FROM users WHERE email_verified_at IS NOT NULL');
$premiumUsers = (int) $scalar("SELECT COUNT(*) FROM users WHERE plan = 'premium'");
$suspendedUsers = (int) $scalar("SELECT COUNT(*) FROM users WHERE status = 'suspended'");
$activeAdmins = (int) $scalar("SELECT COUNT(*) FROM users WHERE role = 'admin' AND status = 'active'");
$newUsers7 = (int) $scalar('SELECT COUNT(*) FROM users WHERE created_at >= (NOW() - INTERVAL 7 DAY)');
$newUsers30 = (int) $scalar('SELECT COUNT(*) FROM users WHERE created_at >= (NOW() - INTERVAL 30 DAY)');
$diagnosisCompleted = (int) $scalar('SELECT COUNT(*) FROM diagnosis_results');
$roadmapStepsCompleted = (int) $scalar('SELECT COUNT(*) FROM roadmap_progress');
$aiCallsTotal = (int) $scalar('SELECT COUNT(*) FROM ai_history');
$aiCalls7 = (int) $scalar('SELECT COUNT(*) FROM ai_history WHERE created_at >= (NOW() - INTERVAL 7 DAY)');
$leadsTotal = (int) $scalar('SELECT COUNT(*) FROM blog_leads');
$leads7 = (int) $scalar('SELECT COUNT(*) FROM blog_leads WHERE created_at >= (NOW() - INTERVAL 7 DAY)');
$blogPublished = (int) $scalar("SELECT COUNT(*) FROM blog_posts WHERE status = 'published'");
$blogDraft = (int) $scalar("SELECT COUNT(*) FROM blog_posts WHERE status = 'draft'");
$affiliateClicks = (int) $scalar('SELECT COUNT(*) FROM affiliate_clicks');
$affiliateSignups = (int) $scalar('SELECT COUNT(*) FROM users WHERE referred_by_code IS NOT NULL');
$affiliatePremiumReferrals = (int) $scalar("SELECT COUNT(*) FROM users WHERE referred_by_code IS NOT NULL AND plan = 'premium'");
$commissionRate = (int) (app_config()['affiliate_commission'] ?? 0);
$commissionEarned = $affiliatePremiumReferrals * $commissionRate;
$commissionPaid = (int) $scalar("SELECT COALESCE(SUM(amount), 0) FROM affiliate_payouts WHERE status = 'paid'");
$commissionOutstanding = max(0, $commissionEarned - $commissionPaid);

$seriesStmt = $pdo->query("SELECT DATE(created_at) AS d, COUNT(*) AS c FROM users WHERE created_at >= (CURDATE() - INTERVAL 13 DAY) GROUP BY DATE(created_at)");
$byDate = [];
foreach ($seriesStmt->fetchAll() as $row) {
    $byDate[(string) $row['d']] = (int) $row['c'];
}
$signupSeries = [];
for ($i = 13; $i >= 0; $i--) {
    $day = date('Y-m-d', strtotime("-{$i} day"));
    $signupSeries[] = [
        'date' => $day,
        'label' => date('d M', strtotime($day)),
        'count' => $byDate[$day] ?? 0,
    ];
}

$recentUsers = $pdo->query("SELECT id, name, email, plan, role, status, email_verified_at, created_at FROM users ORDER BY created_at DESC, id DESC LIMIT 5")->fetchAll();
$recentUsersMapped = array_map(function (array $row): array {
    return [
        'id' => (int) $row['id'],
        'name' => (string) $row['name'],
        'email' => (string) $row['email'],
        'plan' => $row['plan'] === 'premium' ? 'premium' : 'free',
        'role' => (string) $row['role'],
        'status' => (string) $row['status'],
        'emailVerified' => !empty($row['email_verified_at']),
        'createdAt' => (string) $row['created_at'],
    ];
}, $recentUsers);

$recentLeads = $pdo->query('SELECT id, email, source, created_at FROM blog_leads ORDER BY created_at DESC, id DESC LIMIT 5')->fetchAll();
$recentLeadsMapped = array_map(function (array $row): array {
    return [
        'id' => (int) $row['id'],
        'email' => (string) $row['email'],
        'source' => (string) $row['source'],
        'createdAt' => (string) $row['created_at'],
    ];
}, $recentLeads);

$recentAudit = $pdo->query("SELECT l.id, l.admin_id, l.action, l.target_type, l.target_id, l.meta, l.created_at, u.name AS admin_name, u.email AS admin_email FROM admin_audit_logs l LEFT JOIN users u ON u.id = l.admin_id ORDER BY l.created_at DESC, l.id DESC LIMIT 6")->fetchAll();
$recentAuditMapped = array_map(function (array $row): array {
    $meta = null;
    if (!empty($row['meta'])) {
        $decoded = json_decode((string) $row['meta'], true);
        $meta = is_array($decoded) ? $decoded : null;
    }
    return [
        'id' => (int) $row['id'],
        'adminId' => !empty($row['admin_id']) ? (int) $row['admin_id'] : null,
        'adminName' => $row['admin_name'] !== null ? (string) $row['admin_name'] : 'Sistem',
        'adminEmail' => $row['admin_email'] !== null ? (string) $row['admin_email'] : '',
        'action' => (string) $row['action'],
        'targetType' => $row['target_type'] !== null ? (string) $row['target_type'] : null,
        'targetId' => $row['target_id'] !== null ? (string) $row['target_id'] : null,
        'meta' => $meta,
        'createdAt' => (string) $row['created_at'],
    ];
}, $recentAudit);

json_response([
    'ok' => true,
    'stats' => [
        'totalUsers' => $totalUsers,
        'verifiedUsers' => $verifiedUsers,
        'premiumUsers' => $premiumUsers,
        'suspendedUsers' => $suspendedUsers,
        'activeAdmins' => $activeAdmins,
        'newUsers7' => $newUsers7,
        'newUsers30' => $newUsers30,
        'conversionRate' => $verifiedUsers > 0 ? round(($premiumUsers / $verifiedUsers) * 100, 1) : 0,
        'diagnosisCompleted' => $diagnosisCompleted,
        'roadmapStepsCompleted' => $roadmapStepsCompleted,
        'aiCallsTotal' => $aiCallsTotal,
        'aiCalls7' => $aiCalls7,
        'leadsTotal' => $leadsTotal,
        'leads7' => $leads7,
        'blogPublished' => $blogPublished,
        'blogDraft' => $blogDraft,
        'affiliateClicks' => $affiliateClicks,
        'affiliateSignups' => $affiliateSignups,
        'affiliatePremiumReferrals' => $affiliatePremiumReferrals,
        'commissionRate' => $commissionRate,
        'commissionEarned' => $commissionEarned,
        'commissionPaid' => $commissionPaid,
        'commissionOutstanding' => $commissionOutstanding,
    ],
    'planBreakdown' => [
        'free' => max(0, $totalUsers - $premiumUsers),
        'premium' => $premiumUsers,
    ],
    'signupSeries' => $signupSeries,
    'recentUsers' => $recentUsersMapped,
    'recentLeads' => $recentLeadsMapped,
    'recentAudit' => $recentAuditMapped,
]);
