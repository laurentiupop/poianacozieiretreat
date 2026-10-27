<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/schema.php';

function pcr_admin_logged_in(): bool
{
    return !empty($_SESSION['admin_id']) && !empty($_SESSION['admin_user']);
}

function pcr_require_admin(): void
{
    if (!pcr_admin_logged_in()) {
        pcr_redirect(pcr_admin_url('login.php'));
    }
    try {
        pcr_ensure_schema();
    } catch (Throwable $e) {
        // Schema upgrade best-effort; pages may still work for core features.
    }
}

function pcr_attempt_login(string $username, string $password): bool
{
    $db = pcr_db();
    $stmt = $db->prepare('SELECT id, username, password_hash FROM admins WHERE username = ? LIMIT 1');
    $stmt->bind_param('s', $username);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $stmt->close();

    if (!$row || !password_verify($password, $row['password_hash'])) {
        return false;
    }

    session_regenerate_id(true);
    $_SESSION['admin_id'] = (int) $row['id'];
    $_SESSION['admin_user'] = $row['username'];
    return true;
}

function pcr_logout(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'] ?? '', (bool) $params['secure'], (bool) $params['httponly']);
    }
    session_destroy();
}
