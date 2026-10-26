<?php

declare(strict_types=1);

require_once __DIR__ . '/db.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function pcr_h(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function pcr_redirect(string $path): never
{
    header('Location: ' . $path);
    exit;
}

function pcr_json(array $payload, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

function pcr_base_path(): string
{
    // When admin lives under /test/admin, SCRIPT_NAME is /test/admin/...
    $script = $_SERVER['SCRIPT_NAME'] ?? '';
    if (preg_match('#^(.*?)/admin(?:/|$)#', $script, $m)) {
        return rtrim($m[1], '/');
    }
    return '';
}

function pcr_url(string $path = ''): string
{
    $base = pcr_base_path();
    $path = '/' . ltrim($path, '/');
    return ($base === '' ? '' : $base) . $path;
}

function pcr_admin_url(string $path = ''): string
{
    $path = ltrim($path, '/');
    return pcr_url('admin/' . $path);
}
