<?php

declare(strict_types=1);

/**
 * Production entry — ?test=true sends visitors to the gated test site.
 */
if (isset($_GET['test']) && (string) $_GET['test'] === 'true') {
    header('Location: /test/?test=true', true, 302);
    exit;
}

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/settings.php';
require_once __DIR__ . '/includes/mail.php';

try {
    pcr_ensure_schema();
} catch (Throwable $e) {
    // continue — construction check fails open if DB is down
}

// Admin preview of the construction gate (even when logged in)
if (
    isset($_GET['force_construction'])
    && (string) $_GET['force_construction'] === '1'
    && pcr_under_construction_enabled()
) {
    pcr_render_under_construction();
}

if (pcr_should_show_under_construction()) {
    pcr_render_under_construction();
}

$app = __DIR__ . '/app.html';
if (!is_file($app)) {
    $app = __DIR__ . '/index.html';
}

if (!is_file($app)) {
    http_response_code(500);
    header('Content-Type: text/plain; charset=UTF-8');
    echo "App missing.\n";
    exit;
}

require_once __DIR__ . '/includes/seo.php';
pcr_seo_render_app($app, 'ro');
