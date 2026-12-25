<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

require_method('GET');
$user = require_user();
$pdo = db();
$userId = $user['id'];

$profile = get_profile($userId);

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

$progressStmt = $pdo->prepare('SELECT step_id FROM roadmap_progress WHERE user_id = ? ORDER BY completed_at ASC');
$progressStmt->execute([$userId]);
$completedSteps = array_values(array_map('strval', $progressStmt->fetchAll(PDO::FETCH_COLUMN)));

$refCode = $user['referralCode'];
$clickStmt = $pdo->prepare('SELECT COUNT(*) FROM affiliate_clicks WHERE ref_code = ?');
$clickStmt->execute([$refCode]);
$clicks = (int) $clickStmt->fetchColumn();

$signupStmt = $pdo->prepare('SELECT COUNT(*) FROM users WHERE referred_by_code = ?');
$signupStmt->execute([$refCode]);
$signups = (int) $signupStmt->fetchColumn();

$premiumStmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE referred_by_code = ? AND plan = 'premium'");
$premiumStmt->execute([$refCode]);
$premiumReferrals = (int) $premiumStmt->fetchColumn();

$commissionRate = (int) (app_config()['affiliate_commission'] ?? 0);

json_response([
    'ok' => true,
    'profile' => $profile,
    'diagnosis' => $diagnosis,
    'completedSteps' => $completedSteps,
    'affiliate' => [
        'clicks' => $clicks,
        'signups' => $signups,
        'premiumReferrals' => $premiumReferrals,
        'commission' => $premiumReferrals * $commissionRate,
    ],
]);
