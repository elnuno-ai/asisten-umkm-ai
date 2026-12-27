<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/bootstrap.php';

if (PHP_SAPI !== 'cli' && isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === realpath(__FILE__)) {
    http_response_code(404);
    exit;
}

if (PHP_SAPI !== 'cli' && !headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: same-origin');
}

function map_admin_user(array $row): array {
    return [
        'id' => (int) $row['id'],
        'name' => (string) $row['name'],
        'email' => (string) $row['email'],
        'plan' => $row['plan'] === 'premium' ? 'premium' : 'free',
        'role' => (string) ($row['role'] ?? 'member'),
        'status' => (string) ($row['status'] ?? 'active'),
        'emailVerified' => !empty($row['email_verified_at']),
        'emailVerifiedAt' => !empty($row['email_verified_at']) ? (string) $row['email_verified_at'] : null,
        'lastLoginAt' => !empty($row['last_login_at']) ? (string) $row['last_login_at'] : null,
        'createdAt' => (string) $row['created_at'],
    ];
}

function current_admin(): ?array {
    start_session();
    $adminId = $_SESSION['admin_id'] ?? null;
    if (!$adminId) {
        return null;
    }
    $stmt = db()->prepare("SELECT id, name, email, plan, role, status, email_verified_at, last_login_at, created_at FROM users WHERE id = ? AND role = 'admin' AND status = 'active' LIMIT 1");
    $stmt->execute([(int) $adminId]);
    $row = $stmt->fetch();
    if (!$row) {
        unset($_SESSION['admin_id']);
        return null;
    }
    return map_admin_user($row);
}

function require_admin(): array {
    $admin = current_admin();
    if (!$admin) {
        json_error('Akses admin diperlukan. Silakan masuk sebagai admin.', 401, ['code' => 'admin_required']);
    }
    return $admin;
}

function admin_csrf_token(): string {
    start_session();
    if (empty($_SESSION['admin_csrf']) || !is_string($_SESSION['admin_csrf'])) {
        $_SESSION['admin_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['admin_csrf'];
}

function rotate_admin_csrf_token(): string {
    start_session();
    $_SESSION['admin_csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['admin_csrf'];
}

function require_admin_csrf(): void {
    start_session();
    $sessionToken = $_SESSION['admin_csrf'] ?? '';
    $provided = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if ($sessionToken === '' || !is_string($provided) || $provided === '' || !hash_equals($sessionToken, $provided)) {
        json_error('Sesi admin tidak valid. Muat ulang halaman admin.', 403, ['code' => 'admin_csrf']);
    }
}

function require_admin_post(): array {
    require_method('POST');
    $admin = require_admin();
    require_admin_csrf();
    return $admin;
}

function admin_audit(int $adminId, string $action, ?string $targetType = null, ?string $targetId = null, array $meta = []): void {
    try {
        $stmt = db()->prepare('INSERT INTO admin_audit_logs (admin_id, action, target_type, target_id, meta) VALUES (?, ?, ?, ?, ?)');
        $stmt->execute([
            $adminId,
            limit_text($action, 64),
            $targetType !== null && $targetType !== '' ? limit_text($targetType, 32) : null,
            $targetId !== null && $targetId !== '' ? limit_text($targetId, 64) : null,
            $meta ? json_encode($meta, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
        ]);
    } catch (Throwable $e) {
        error_log('[umkm-ai] Admin audit failed: ' . $e->getMessage());
    }
}

function admin_pagination(int $defaultPerPage = 20, int $maxPerPage = 100): array {
    $page = max(1, (int) ($_GET['page'] ?? 1));
    $perPage = (int) ($_GET['perPage'] ?? $defaultPerPage);
    if ($perPage < 1) {
        $perPage = $defaultPerPage;
    }
    $perPage = min($maxPerPage, max(1, $perPage));
    return [
        'page' => $page,
        'perPage' => $perPage,
        'offset' => ($page - 1) * $perPage,
    ];
}

function admin_paginated_response(array $items, int $total, int $page, int $perPage, array $extra = []): void {
    json_response(array_merge($extra, [
        'ok' => true,
        'items' => $items,
        'pagination' => [
            'page' => $page,
            'perPage' => $perPage,
            'total' => $total,
            'totalPages' => $perPage > 0 ? (int) ceil($total / $perPage) : 1,
        ],
    ]));
}
