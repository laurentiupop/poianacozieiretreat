<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_once dirname(__DIR__) . '/includes/schema.php';

header('Content-Type: application/json; charset=UTF-8');

$langRaw = strtolower(trim((string) ($_GET['lang'] ?? 'ro')));
// DB only stores RO/EN copy; all other UI langs use English labels.
$lang = $langRaw === 'ro' ? 'ro' : 'en';
$nameCol = $lang === 'en' ? 'name_en' : 'name_ro';
$labelCol = $lang === 'en' ? 'label_en' : 'label_ro';

try {
    pcr_ensure_schema();
} catch (Throwable $e) {
    // continue with best effort
}

$fallback = [
    ['id' => 1, 'slug' => 'casa-din-piatra', 'name' => $lang === 'en' ? 'Casa din Piatră Guesthouse' : 'Pensiunea Casa din Piatră', 'prices' => []],
    ['id' => 2, 'slug' => 'casuta-din-poiana', 'name' => 'Căsuța din Poiană', 'prices' => []],
    ['id' => 3, 'slug' => 'casuta-de-hobbit', 'name' => 'Căsuța de Hobbit', 'prices' => []],
];

try {
    $db = pcr_db();
    $today = date('Y-m-d');
    $rows = $db->query(
        "SELECT id, slug, {$nameCol} AS name FROM accommodations WHERE is_active = 1 ORDER BY sort_order"
    );
    $list = [];
    while ($row = $rows->fetch_assoc()) {
        $id = (int) $row['id'];
        $prices = [];
        $hasOfferCols = pcr_column_exists($db, 'prices', 'is_offer');
        $offerSelect = $hasOfferCols
            ? ', is_offer, compare_at_price'
            : ', 0 AS is_offer, NULL AS compare_at_price';

        $stmt = $db->prepare(
            "SELECT id, {$labelCol} AS label, price_per_night, currency, min_nights, valid_from, valid_to, notes{$offerSelect}
             FROM prices
             WHERE accommodation_id = ?
               AND (valid_from IS NULL OR valid_from <= ?)
               AND (valid_to IS NULL OR valid_to >= ?)
             ORDER BY is_offer DESC, valid_from IS NOT NULL, valid_from DESC, id ASC"
        );
        $stmt->bind_param('iss', $id, $today, $today);
        $stmt->execute();
        $pres = $stmt->get_result();
        while ($p = $pres->fetch_assoc()) {
            $prices[] = [
                'id' => (int) $p['id'],
                'label' => $p['label'],
                'price_per_night' => (float) $p['price_per_night'],
                'currency' => $p['currency'],
                'min_nights' => (int) $p['min_nights'],
                'valid_from' => $p['valid_from'],
                'valid_to' => $p['valid_to'],
                'notes' => $p['notes'],
                'is_offer' => (bool) ($p['is_offer'] ?? 0),
                'compare_at_price' => $p['compare_at_price'] !== null ? (float) $p['compare_at_price'] : null,
            ];
        }
        $stmt->close();

        // If no currently valid price, show latest configured ones
        if (!$prices) {
            $all = $db->prepare(
                "SELECT id, {$labelCol} AS label, price_per_night, currency, min_nights, valid_from, valid_to, notes{$offerSelect}
                 FROM prices WHERE accommodation_id = ? ORDER BY is_offer DESC, id DESC LIMIT 3"
            );
            $all->bind_param('i', $id);
            $all->execute();
            $ares = $all->get_result();
            while ($p = $ares->fetch_assoc()) {
                $prices[] = [
                    'id' => (int) $p['id'],
                    'label' => $p['label'],
                    'price_per_night' => (float) $p['price_per_night'],
                    'currency' => $p['currency'],
                    'min_nights' => (int) $p['min_nights'],
                    'valid_from' => $p['valid_from'],
                    'valid_to' => $p['valid_to'],
                    'notes' => $p['notes'],
                    'is_offer' => (bool) ($p['is_offer'] ?? 0),
                    'compare_at_price' => $p['compare_at_price'] !== null ? (float) $p['compare_at_price'] : null,
                ];
            }
            $all->close();
        }

        $offers = array_values(array_filter($prices, static fn(array $p): bool => !empty($p['is_offer'])));
        $list[] = [
            'id' => $id,
            'slug' => $row['slug'],
            'name' => $row['name'],
            'prices' => $prices,
            'offers' => $offers,
            'has_offer' => count($offers) > 0,
        ];
    }
    pcr_json(['ok' => true, 'items' => $list ?: $fallback]);
} catch (Throwable $e) {
    pcr_json(['ok' => true, 'items' => $fallback]);
}
