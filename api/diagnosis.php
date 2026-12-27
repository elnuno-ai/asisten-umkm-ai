<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

require_method('POST');
$user = require_user();
$data = request_json();

if (!empty($data['reset'])) {
    $pdo = db();
    $stmt = $pdo->prepare('DELETE FROM diagnosis_results WHERE user_id = ?');
    $stmt->execute([$user['id']]);
    json_response(['ok' => true, 'diagnosis' => null]);
}

$optionScores = [
    [0, 1, 2, 3],
    [0, 1, 2],
    [0, 1, 2, 3],
    [0, 1, 2],
    [0, 1, 2],
];

$rawAnswers = $data['answers'] ?? null;
if (!is_array($rawAnswers) || count($rawAnswers) !== count($optionScores)) {
    json_error('Jawaban diagnosis harus terdiri dari 5 pertanyaan.', 422);
}

$answers = [];
$score = 0;
foreach ($optionScores as $index => $scores) {
    $raw = $rawAnswers[$index] ?? null;
    if (is_int($raw)) {
        $answer = $raw;
    } elseif (is_string($raw) && ctype_digit($raw)) {
        $answer = (int) $raw;
    } else {
        json_error('Jawaban diagnosis tidak valid.', 422);
    }
    if (!isset($scores[$answer])) {
        json_error('Pilihan jawaban diagnosis di luar rentang.', 422);
    }
    $answers[] = $answer;
    $score += $scores[$answer];
}

if ($score >= 10) {
    $phase = 4;
} elseif ($score >= 7) {
    $phase = 3;
} elseif ($score >= 4) {
    $phase = 2;
} else {
    $phase = 1;
}

$pdo = db();
$stmt = $pdo->prepare(
    'INSERT INTO diagnosis_results (user_id, score, phase, answers, completed_at)
     VALUES (?, ?, ?, ?, NOW())
     ON DUPLICATE KEY UPDATE
        score = VALUES(score),
        phase = VALUES(phase),
        answers = VALUES(answers),
        completed_at = NOW()'
);
$stmt->execute([$user['id'], $score, $phase, json_encode($answers)]);

$fetch = $pdo->prepare('SELECT completed_at FROM diagnosis_results WHERE user_id = ? LIMIT 1');
$fetch->execute([$user['id']]);
$completedAt = $fetch->fetchColumn();

json_response([
    'ok' => true,
    'diagnosis' => [
        'score' => $score,
        'phase' => $phase,
        'answers' => $answers,
        'completedAt' => (string) $completedAt,
    ],
]);
