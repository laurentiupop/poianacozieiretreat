<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

header('Content-Type: application/json; charset=UTF-8');

try {
    $db = pcr_db();
    $lang = ($_GET['lang'] ?? 'ro') === 'en' ? 'en' : 'ro';
    $nameCol = $lang === 'en' ? 'name_en' : 'name_ro';
    $rows = $db->query(
        "SELECT id, slug, {$nameCol} AS name FROM accommodations WHERE is_active = 1 ORDER BY sort_order"
    );
    $list = [];
    while ($row = $rows->fetch_assoc()) {
        $list[] = [
            'id' => (int) $row['id'],
            'slug' => $row['slug'],
            'name' => $row['name'],
        ];
    }
    pcr_json(['ok' => true, 'items' => $list]);
} catch (Throwable $e) {
    // Fallback labels if DB not installed yet
    pcr_json([
        'ok' => true,
        'items' => [
            ['id' => 1, 'slug' => 'casa-din-piatra', 'name' => 'Pensiunea Casa din Piatră'],
            ['id' => 2, 'slug' => 'casuta-din-poiana', 'name' => 'Căsuța din Poiană'],
            ['id' => 3, 'slug' => 'casuta-de-hobbit', 'name' => 'Căsuța de Hobbit'],
        ],
    ]);
}
