<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

require_method('GET');

$admin = current_admin();
json_response([
    'ok' => true,
    'authenticated' => $admin !== null,
    'admin' => $admin,
    'csrfToken' => admin_csrf_token(),
]);
