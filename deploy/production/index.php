<?php

declare(strict_types=1);

/**
 * Production entry — ?test=true sends visitors to the gated test site.
 */
if (isset($_GET['test']) && (string) $_GET['test'] === 'true') {
    header('Location: /test/?test=true', true, 302);
    exit;
}

$app = __DIR__ . '/app.html';
if (!is_file($app)) {
    // Fallback if prepare step was skipped
    $app = __DIR__ . '/index.html';
}

if (!is_file($app)) {
    http_response_code(500);
    header('Content-Type: text/plain; charset=UTF-8');
    echo "App missing.\n";
    exit;
}

header('Content-Type: text/html; charset=UTF-8');
readfile($app);
