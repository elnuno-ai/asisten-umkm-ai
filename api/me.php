<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

require_method('GET');

$user = current_user();
json_response([
    'ok' => true,
    'authenticated' => $user !== null,
    'user' => $user,
    'aiProviders' => ai_providers_for_user($user ? (int) $user['id'] : null),
]);
