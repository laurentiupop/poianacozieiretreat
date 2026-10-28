<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_once dirname(__DIR__) . '/includes/settings.php';
require_once dirname(__DIR__) . '/includes/schema.php';

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

try {
    $hero = pcr_homepage_hero_image();
    pcr_json([
        'ok' => true,
        'homepage_hero_image' => $hero !== '' ? $hero : null,
    ]);
} catch (Throwable $e) {
    pcr_json([
        'ok' => true,
        'homepage_hero_image' => null,
        'offline' => true,
    ]);
}
