<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

require_method('POST');
$user = require_user();
$data = request_json();

$rawSteps = $data['completedSteps'] ?? null;
if (!is_array($rawSteps)) {
    json_error('Data progress tidak valid.', 422);
}

$steps = [];
foreach ($rawSteps as $raw) {
    if (!is_string($raw)) {
        continue;
    }
    $stepId = strtolower(trim($raw));
    if (preg_match('/^[a-z0-9][a-z0-9-]{0,63}$/', $stepId)) {
        $steps[$stepId] = true;
    }
}
$steps = array_keys($steps);
if (count($steps) > 200) {
    json_error('Terlalu banyak langkah progress.', 422);
}

$pdo = db();
$pdo->beginTransaction();
try {
    $delete = $pdo->prepare('DELETE FROM roadmap_progress WHERE user_id = ?');
    $delete->execute([$user['id']]);

    if ($steps) {
        $insert = $pdo->prepare('INSERT INTO roadmap_progress (user_id, step_id) VALUES (?, ?)');
        foreach ($steps as $stepId) {
            $insert->execute([$user['id'], $stepId]);
        }
    }
    $pdo->commit();
} catch (Throwable $e) {
    $pdo->rollBack();
    throw $e;
}

json_response([
    'ok' => true,
    'completedSteps' => $steps,
]);
