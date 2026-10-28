<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');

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

/**
 * Prefer booked > blocked > hold when the same day is covered by multiple rows.
 *
 * @param list<array{start_date:string,end_date:string,status:string,note:?string,source?:string}> $blocks
 * @return list<array{start_date:string,end_date:string,status:string,note:?string,source?:string}>
 */
function pcr_normalize_blocks(array $blocks): array
{
    $rank = ['booked' => 3, 'blocked' => 2, 'hold' => 1];
    usort(
        $blocks,
        static function (array $a, array $b) use ($rank): int {
            $ra = $rank[$a['status']] ?? 0;
            $rb = $rank[$b['status']] ?? 0;
            if ($ra !== $rb) {
                return $rb <=> $ra;
            }
            return strcmp($a['start_date'], $b['start_date']);
        }
    );
    return $blocks;
}

/**
 * @return list<array{start_date:string,end_date:string,status:string,note:?string,source:string}>
 */
function pcr_blocks_from_reservations(mysqli $db, int $accId, string $monthStart, string $monthEnd): array
{
    if (!pcr_table_exists($db, 'reservation_requests')) {
        return [];
    }

    $out = [];
    // Confirmed stays → booked (nights = check_in .. check_out-1)
    $hasProposed = pcr_column_exists($db, 'reservation_requests', 'proposed_check_in');
    $proposedSelect = $hasProposed
        ? 'proposed_check_in, proposed_check_out'
        : 'NULL AS proposed_check_in, NULL AS proposed_check_out';
    $overlapSql = $hasProposed
        ? '( (check_in <= ? AND check_out > ?)
            OR (proposed_check_in IS NOT NULL AND proposed_check_in <= ? AND proposed_check_out > ?) )'
        : '(check_in <= ? AND check_out > ?)';

    $stmt = $db->prepare(
        "SELECT id, guest_name, check_in, check_out, {$proposedSelect}, status
         FROM reservation_requests
         WHERE accommodation_id = ?
           AND status IN ('confirmed', 'pending', 'proposed')
           AND {$overlapSql}"
    );
    if ($hasProposed) {
        $stmt->bind_param('issss', $accId, $monthEnd, $monthStart, $monthEnd, $monthStart);
    } else {
        $stmt->bind_param('iss', $accId, $monthEnd, $monthStart);
    }
    $stmt->execute();
    $res = $stmt->get_result();
    while ($row = $res->fetch_assoc()) {
        $status = (string) $row['status'];
        $start = (string) $row['check_in'];
        $outDate = (string) $row['check_out'];
        if (
            $status === 'proposed'
            && !empty($row['proposed_check_in'])
            && !empty($row['proposed_check_out'])
        ) {
            $start = (string) $row['proposed_check_in'];
            $outDate = (string) $row['proposed_check_out'];
        }
        $end = date('Y-m-d', strtotime($outDate . ' -1 day'));
        if ($end < $start) {
            continue;
        }
        // Skip if outside the visible month after conversion
        if ($end < $monthStart || $start > $monthEnd) {
            continue;
        }
        $mapStatus = $status === 'confirmed' ? 'booked' : 'hold';
        $out[] = [
            'start_date' => $start,
            'end_date' => $end,
            'status' => $mapStatus,
            'note' => 'Rezervare #' . (int) $row['id'] . ' · ' . (string) $row['guest_name'],
            'source' => 'reservation',
        ];
    }
    $stmt->close();
    return $out;
}

/**
 * True when any booked/blocked night overlaps [checkIn, checkOut).
 */
function pcr_range_is_free(mysqli $db, int $accId, string $checkIn, string $checkOut): bool
{
    $lastNight = date('Y-m-d', strtotime($checkOut . ' -1 day'));
    if ($lastNight < $checkIn) {
        return false;
    }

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
    if ($conflict->get_result()->fetch_assoc()) {
        $conflict->close();
        return false;
    }
    $conflict->close();

    if (!pcr_table_exists($db, 'reservation_requests')) {
        return true;
    }

    // Confirmed (and pending/proposed soft-holds) block new bookings
    $resConflict = $db->prepare(
        "SELECT id FROM reservation_requests
         WHERE accommodation_id = ?
           AND status IN ('confirmed', 'pending', 'proposed')
           AND check_in < ?
           AND check_out > ?
         LIMIT 1"
    );
    $resConflict->bind_param('iss', $accId, $checkOut, $checkIn);
    $resConflict->execute();
    $busy = (bool) $resConflict->get_result()->fetch_assoc();
    $resConflict->close();
    return !$busy;
}

try {
    require_once dirname(__DIR__) . '/includes/schema.php';
    try {
        pcr_ensure_schema();
    } catch (Throwable $e) {
        // best effort
    }

    $db = pcr_db();
    $blocks = [];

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
    while ($row = $res->fetch_assoc()) {
        $blocks[] = [
            'start_date' => $row['start_date'],
            'end_date' => $row['end_date'],
            'status' => $row['status'],
            'note' => $row['note'],
            'source' => 'calendar',
        ];
    }
    $stmt->close();

    $fromReservations = pcr_blocks_from_reservations($db, $accId, $monthStart, $monthEnd);
    $blocks = pcr_normalize_blocks(array_merge($blocks, $fromReservations));

    $checkIn = (string) ($_GET['check_in'] ?? '');
    $checkOut = (string) ($_GET['check_out'] ?? '');
    $available = null;
    if (
        preg_match('/^\d{4}-\d{2}-\d{2}$/', $checkIn)
        && preg_match('/^\d{4}-\d{2}-\d{2}$/', $checkOut)
        && $checkOut > $checkIn
    ) {
        $available = pcr_range_is_free($db, $accId, $checkIn, $checkOut);
    }

    pcr_json([
        'ok' => true,
        'accommodation_id' => $accId,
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
