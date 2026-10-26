<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

header('Content-Type: application/json; charset=UTF-8');

$accId = (int) ($_GET['accommodation_id'] ?? 0);
$ym = (string) ($_GET['ym'] ?? date('Y-m'));
if (!preg_match('/^\d{4}-\d{2}$/', $ym)) {
    $ym = date('Y-m');
}

$monthStart = $ym . '-01';
$monthEnd = date('Y-m-t', strtotime($monthStart));

if ($accId < 1) {
    pcr_json(['ok' => false, 'error' => 'invalid'], 422);
}

try {
    $db = pcr_db();
    $stmt = $db->prepare(
        "SELECT start_date, end_date, status, note
         FROM calendar_blocks
         WHERE accommodation_id = ?
           AND start_date <= ?
           AND end_date >= ?
           AND status IN ('blocked','booked','hold')
         ORDER BY start_date"
    );
    $stmt->bind_param('iss', $accId, $monthEnd, $monthStart);
    $stmt->execute();
    $res = $stmt->get_result();
    $blocks = [];
    while ($row = $res->fetch_assoc()) {
        $blocks[] = [
            'start_date' => $row['start_date'],
            'end_date' => $row['end_date'],
            'status' => $row['status'],
            'note' => $row['note'],
        ];
    }
    $stmt->close();

    // Optional range check for booking form
    $checkIn = (string) ($_GET['check_in'] ?? '');
    $checkOut = (string) ($_GET['check_out'] ?? '');
    $available = null;
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $checkIn) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $checkOut) && $checkOut > $checkIn) {
        $lastNight = date('Y-m-d', strtotime($checkOut . ' -1 day'));
        $conflict = $db->prepare(
            "SELECT id FROM calendar_blocks
             WHERE accommodation_id = ?
               AND status IN ('booked','blocked')
               AND start_date <= ?
               AND end_date >= ?
             LIMIT 1"
        );
        $conflict->bind_param('iss', $accId, $lastNight, $checkIn);
        $conflict->execute();
        $available = !$conflict->get_result()->fetch_assoc();
        $conflict->close();
    }

    pcr_json([
        'ok' => true,
        'accommodation_id' => $accId,
        'ym' => $ym,
        'month_start' => $monthStart,
        'month_end' => $monthEnd,
        'blocks' => $blocks,
        'available' => $available,
    ]);
} catch (Throwable $e) {
    pcr_json([
        'ok' => true,
        'accommodation_id' => $accId,
        'ym' => $ym,
        'month_start' => $monthStart,
        'month_end' => $monthEnd,
        'blocks' => [],
        'available' => null,
        'offline' => true,
    ]);
}
