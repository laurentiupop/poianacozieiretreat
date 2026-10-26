<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

header('Content-Type: application/json; charset=UTF-8');

$lang = ($_GET['lang'] ?? 'ro') === 'en' ? 'en' : 'ro';
$nameCol = $lang === 'en' ? 'name_en' : 'name_ro';
$labelCol = $lang === 'en' ? 'label_en' : 'label_ro';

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
        $stmt = $db->prepare(
            "SELECT id, {$labelCol} AS label, price_per_night, currency, min_nights, valid_from, valid_to, notes
             FROM prices
             WHERE accommodation_id = ?
               AND (valid_from IS NULL OR valid_from <= ?)
               AND (valid_to IS NULL OR valid_to >= ?)
             ORDER BY valid_from IS NOT NULL, valid_from DESC, id ASC"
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
            ];
        }
        $stmt->close();

        // If no currently valid price, show latest configured ones
        if (!$prices) {
            $all = $db->prepare(
                "SELECT id, {$labelCol} AS label, price_per_night, currency, min_nights, valid_from, valid_to, notes
                 FROM prices WHERE accommodation_id = ? ORDER BY id DESC LIMIT 3"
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
                ];
            }
            $all->close();
        }

        $list[] = [
            'id' => $id,
            'slug' => $row['slug'],
            'name' => $row['name'],
            'prices' => $prices,
        ];
    }
    pcr_json(['ok' => true, 'items' => $list ?: $fallback]);
} catch (Throwable $e) {
    pcr_json(['ok' => true, 'items' => $fallback]);
}
