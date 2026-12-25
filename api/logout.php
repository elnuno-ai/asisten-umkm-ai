<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

require_method('POST');

start_session();
$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    setcookie(session_name(), '', [
        'expires' => time() - 3600,
        'path' => '/',
        'httponly' => true,
        'secure' => $secure,
        'samesite' => 'Lax',
    ]);
}
session_destroy();

json_response(['ok' => true]);
