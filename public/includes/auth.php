<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/schema.php';

function pcr_admin_logged_in(): bool
{
    return !empty($_SESSION['admin_id']) && !empty($_SESSION['admin_user']);
}

function pcr_current_admin_id(): int
{
    return (int) ($_SESSION['admin_id'] ?? 0);
}

function pcr_current_admin_label(): string
{
    $name = trim((string) ($_SESSION['admin_name'] ?? ''));
    if ($name !== '') {
        return $name;
    }
    return (string) ($_SESSION['admin_user'] ?? '');
}

/**
 * @param array<string, mixed> $row
 */
function pcr_admin_session_from_row(array $row): void
{
    session_regenerate_id(true);
    $_SESSION['admin_id'] = (int) $row['id'];
    $_SESSION['admin_user'] = (string) $row['username'];
    $_SESSION['admin_name'] = (string) ($row['name'] ?? '');
    $_SESSION['admin_email'] = (string) ($row['email'] ?? '');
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
    try {
        pcr_ensure_schema($db);
    } catch (Throwable $e) {
        // continue with base columns
    }

    $hasActive = pcr_column_exists($db, 'admins', 'is_active');
    $hasName = pcr_column_exists($db, 'admins', 'name');
    $cols = 'id, username, password_hash';
    if ($hasName) {
        $cols .= ', name, email';
    }
    if ($hasActive) {
        $cols .= ', is_active';
    }

    $stmt = $db->prepare("SELECT {$cols} FROM admins WHERE username = ? LIMIT 1");
    $stmt->bind_param('s', $username);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $stmt->close();

    if (!$row || !password_verify($password, $row['password_hash'])) {
        return false;
    }
    if ($hasActive && (int) ($row['is_active'] ?? 1) !== 1) {
        return false;
    }

    pcr_admin_session_from_row($row);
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
