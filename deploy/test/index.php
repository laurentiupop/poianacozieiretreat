<?php

declare(strict_types=1);

/**
 * Test site entry — only when ?test=true (or unlock cookie after that).
 */
$unlocked = isset($_GET['test']) && (string) $_GET['test'] === 'true';

if ($unlocked) {
    setcookie('pcr_test_access', '1', [
        'expires' => time() + 60 * 60 * 12,
        'path' => '/test/',
        'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
} elseif (empty($_COOKIE['pcr_test_access'])) {
    header('Location: /', true, 302);
    exit;
}

$app = __DIR__ . '/app.html';
if (!is_file($app)) {
    http_response_code(500);
    header('Content-Type: text/plain; charset=UTF-8');
    echo "Test app missing.\n";
    exit;
}

require_once __DIR__ . '/includes/seo.php';
header('Cache-Control: no-store');
pcr_seo_render_app($app, 'ro');
