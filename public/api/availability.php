<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_once dirname(__DIR__) . '/includes/schema.php';
require_once dirname(__DIR__) . '/includes/availability.php';

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');

$accId = (int) ($_GET['accommodation_id'] ?? -1);
$ym = (string) ($_GET['ym'] ?? date('Y-m'));
if (!preg_match('/^\d{4}-\d{2}$/', $ym)) {
    $ym = date('Y-m');
}

$monthStart = $ym . '-01';
$monthEnd = date('Y-m-t', strtotime($monthStart));

// 0 = entire complex; otherwise a positive accommodation id
if ($accId < PCR_COMPLEX_ACC_ID) {
    pcr_json(['ok' => false, 'error' => 'invalid'], 422);
}

try {
    try {
        pcr_ensure_schema();
    } catch (Throwable $e) {
        // best effort
    }

    $db = pcr_db();

    if ($accId > 0) {
        $check = $db->prepare('SELECT id FROM accommodations WHERE id = ? AND is_active = 1');
        $check->bind_param('i', $accId);
        $check->execute();
        $okAcc = (bool) $check->get_result()->fetch_assoc();
        $check->close();
        if (!$okAcc) {
            pcr_json(['ok' => false, 'error' => 'invalid'], 422);
        }
    } elseif (count(pcr_active_accommodation_ids($db)) < 1) {
        pcr_json(['ok' => false, 'error' => 'invalid'], 422);
    }

    $blocks = pcr_availability_blocks($db, $accId, $monthStart, $monthEnd);

    $checkIn = (string) ($_GET['check_in'] ?? '');
    $checkOut = (string) ($_GET['check_out'] ?? '');
    $available = null;
    if (
        preg_match('/^\d{4}-\d{2}-\d{2}$/', $checkIn)
        && preg_match('/^\d{4}-\d{2}-\d{2}$/', $checkOut)
        && $checkOut > $checkIn
    ) {
        $available = $accId === PCR_COMPLEX_ACC_ID
            ? pcr_complex_range_is_free($db, $checkIn, $checkOut)
            : pcr_range_is_free($db, $accId, $checkIn, $checkOut);
    }

    pcr_json([
        'ok' => true,
        'accommodation_id' => $accId,
        'booking_scope' => $accId === PCR_COMPLEX_ACC_ID ? 'complex' : 'single',
        'ym' => $ym,
        'month_start' => $monthStart,
        'month_end' => $monthEnd,
        'blocks' => $blocks,
        'available' => $available,
        'generated_at' => gmdate('c'),
    ]);
} catch (Throwable $e) {
    pcr_json([
        'ok' => false,
        'error' => 'unavailable',
        'accommodation_id' => $accId,
        'ym' => $ym,
        'month_start' => $monthStart,
        'month_end' => $monthEnd,
        'blocks' => [],
        'available' => null,
        'offline' => true,
    ], 503);
}
