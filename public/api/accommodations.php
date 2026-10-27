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
    ['id' => 1, 'slug' => 'casa-din-piatra', 'name' => $lang === 'en' ? 'Casa din Piatră Guesthouse' : 'Pensiunea Casa din Piatră', 'prices' => [], 'offers' => [], 'has_offer' => false],
    ['id' => 2, 'slug' => 'casuta-din-poiana', 'name' => 'Căsuța din Poiană', 'prices' => [], 'offers' => [], 'has_offer' => false],
    ['id' => 3, 'slug' => 'casuta-de-hobbit', 'name' => 'Căsuța de Hobbit', 'prices' => [], 'offers' => [], 'has_offer' => false],
];

/**
 * @return array<string, mixed>
 */
function pcr_map_price(array $p): array
{
    return [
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

try {
    $db = pcr_db();
    $today = date('Y-m-d');
    $rows = $db->query(
        "SELECT id, slug, {$nameCol} AS name FROM accommodations WHERE is_active = 1 ORDER BY sort_order"
    );
    $list = [];
    $hasOfferCols = pcr_column_exists($db, 'prices', 'is_offer');
    $offerSelect = $hasOfferCols
        ? ', is_offer, compare_at_price'
        : ', 0 AS is_offer, NULL AS compare_at_price';

    while ($row = $rows->fetch_assoc()) {
        $id = (int) $row['id'];
        $pricesById = [];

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
            $mapped = pcr_map_price($p);
            $pricesById[$mapped['id']] = $mapped;
        }
        $stmt->close();

        // Dedicated offers query so every currently-valid offer is included
        if ($hasOfferCols) {
            $offerStmt = $db->prepare(
                "SELECT id, {$labelCol} AS label, price_per_night, currency, min_nights, valid_from, valid_to, notes, is_offer, compare_at_price
                 FROM prices
                 WHERE accommodation_id = ?
                   AND is_offer = 1
                   AND (valid_from IS NULL OR valid_from <= ?)
                   AND (valid_to IS NULL OR valid_to >= ?)
                 ORDER BY valid_from IS NOT NULL, valid_from DESC, id ASC"
            );
            $offerStmt->bind_param('iss', $id, $today, $today);
            $offerStmt->execute();
            $ores = $offerStmt->get_result();
            while ($p = $ores->fetch_assoc()) {
                $mapped = pcr_map_price($p);
                $pricesById[$mapped['id']] = $mapped;
            }
            $offerStmt->close();
        }

        $prices = array_values($pricesById);

        // If nothing currently valid, show latest configured rows (offers first)
        if (!$prices) {
            $all = $db->prepare(
                "SELECT id, {$labelCol} AS label, price_per_night, currency, min_nights, valid_from, valid_to, notes{$offerSelect}
                 FROM prices WHERE accommodation_id = ? ORDER BY is_offer DESC, id DESC LIMIT 8"
            );
            $all->bind_param('i', $id);
            $all->execute();
            $ares = $all->get_result();
            while ($p = $ares->fetch_assoc()) {
                $mapped = pcr_map_price($p);
                $pricesById[$mapped['id']] = $mapped;
            }
            $all->close();
            $prices = array_values($pricesById);
        }

        usort(
            $prices,
            static function (array $a, array $b): int {
                if ($a['is_offer'] !== $b['is_offer']) {
                    return $a['is_offer'] ? -1 : 1;
                }
                return $a['id'] <=> $b['id'];
            }
        );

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
