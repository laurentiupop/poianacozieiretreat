<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_once dirname(__DIR__) . '/includes/schema.php';

header('Content-Type: application/json; charset=UTF-8');

$langRaw = strtolower(trim((string) ($_GET['lang'] ?? 'ro')));
$lang = $langRaw === 'ro' ? 'ro' : 'en';
$nameCol = $lang === 'en' ? 'name_en' : 'name_ro';
$descCol = $lang === 'en' ? 'description_en' : 'description_ro';

try {
    pcr_ensure_schema();
    $db = pcr_db();
    $res = $db->query(
        "SELECT id, slug, {$nameCol} AS name, {$descCol} AS description, price, currency, unit, sort_order
         FROM activities
         WHERE is_active = 1
         ORDER BY sort_order ASC, id ASC"
    );
    $items = [];
    while ($row = $res->fetch_assoc()) {
        $items[] = [
            'id' => (int) $row['id'],
            'slug' => $row['slug'],
            'name' => $row['name'] ?: $row['slug'],
            'description' => $row['description'] ?? '',
            'price' => (float) $row['price'],
            'currency' => $row['currency'] ?: 'RON',
            'unit' => $row['unit'] ?: 'per_booking',
        ];
    }
    pcr_json(['ok' => true, 'items' => $items]);
} catch (Throwable $e) {
    pcr_json(['ok' => true, 'items' => []]);
}
