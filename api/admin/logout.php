<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

$admin = require_admin_post();

admin_audit($admin['id'], 'admin_logout', 'admin', (string) $admin['id']);

unset($_SESSION['admin_id'], $_SESSION['admin_csrf']);
session_regenerate_id(true);
$csrfToken = rotate_admin_csrf_token();

json_response(['ok' => true, 'csrfToken' => $csrfToken]);
