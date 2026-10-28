<?php

declare(strict_types=1);

/**
 * Shared availability helpers (calendar + booking conflict checks).
 * accommodation_id = 0 means “entire complex” (all active cabins).
 */

/** Sentinel used by public API / UI for whole-complex booking. */
const PCR_COMPLEX_ACC_ID = 0;

/**
 * @return list<int>
 */
function pcr_active_accommodation_ids(mysqli $db): array
{
    $ids = [];
    if (!pcr_table_exists($db, 'accommodations')) {
        return $ids;
    }
    $res = $db->query('SELECT id FROM accommodations WHERE is_active = 1 ORDER BY sort_order ASC, id ASC');
    if (!$res) {
        return $ids;
    }
    while ($row = $res->fetch_assoc()) {
        $ids[] = (int) $row['id'];
    }
    return $ids;
}

function pcr_reservation_is_complex(array $row): bool
{
    if (!empty($row['booking_scope']) && (string) $row['booking_scope'] === 'complex') {
        return true;
    }
    return false;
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
function pcr_calendar_blocks_for_acc(mysqli $db, int $accId, string $monthStart, string $monthEnd): array
{
    $blocks = [];
    if (!pcr_table_exists($db, 'calendar_blocks')) {
        return $blocks;
    }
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
    return $blocks;
}

/**
 * Reservation holds/bookings for one cabin and/or whole-complex requests.
 *
 * @return list<array{start_date:string,end_date:string,status:string,note:?string,source:string}>
 */
function pcr_blocks_from_reservations(
    mysqli $db,
    ?int $accId,
    string $monthStart,
    string $monthEnd,
    bool $includeComplex = true
): array {
    if (!pcr_table_exists($db, 'reservation_requests')) {
        return [];
    }

    $out = [];
    $hasProposed = pcr_column_exists($db, 'reservation_requests', 'proposed_check_in');
    $hasScope = pcr_column_exists($db, 'reservation_requests', 'booking_scope');
    $proposedSelect = $hasProposed
        ? 'proposed_check_in, proposed_check_out'
        : 'NULL AS proposed_check_in, NULL AS proposed_check_out';
    $overlapSql = $hasProposed
        ? '( (check_in <= ? AND check_out > ?)
            OR (proposed_check_in IS NOT NULL AND proposed_check_in <= ? AND proposed_check_out > ?) )'
        : '(check_in <= ? AND check_out > ?)';

    $scopeSelect = $hasScope ? 'booking_scope' : "'single' AS booking_scope";

    $whereParts = [];
    $types = '';
    $params = [];

    if ($accId !== null && $accId > 0) {
        $whereParts[] = 'accommodation_id = ?';
        $types .= 'i';
        $params[] = $accId;
    }

    if ($includeComplex && $hasScope) {
        $whereParts[] = "booking_scope = 'complex'";
    }

    if (!$whereParts) {
        // Complex calendar: all cabin reservations + complex scope
        if ($hasScope) {
            $whereSql = "(accommodation_id IS NOT NULL OR booking_scope = 'complex')";
        } else {
            $whereSql = 'accommodation_id IS NOT NULL';
        }
    } else {
        $whereSql = '(' . implode(' OR ', $whereParts) . ')';
    }

    $sql = "SELECT id, guest_name, check_in, check_out, {$proposedSelect}, status, {$scopeSelect}
            FROM reservation_requests
            WHERE {$whereSql}
              AND status IN ('confirmed', 'pending', 'proposed')
              AND {$overlapSql}";

    $stmt = $db->prepare($sql);
    if ($hasProposed) {
        $types .= 'ssss';
        array_push($params, $monthEnd, $monthStart, $monthEnd, $monthStart);
    } else {
        $types .= 'ss';
        array_push($params, $monthEnd, $monthStart);
    }
    if ($types !== '') {
        $stmt->bind_param($types, ...$params);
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
        if ($end < $monthStart || $start > $monthEnd) {
            continue;
        }
        $mapStatus = $status === 'confirmed' ? 'booked' : 'hold';
        $label = 'Rezervare #' . (int) $row['id'] . ' · ' . (string) $row['guest_name'];
        if (($row['booking_scope'] ?? '') === 'complex') {
            $label .= ' · complex';
        }
        $out[] = [
            'start_date' => $start,
            'end_date' => $end,
            'status' => $mapStatus,
            'note' => $label,
            'source' => 'reservation',
        ];
    }
    $stmt->close();
    return $out;
}

/**
 * True when any booked/blocked night overlaps [checkIn, checkOut) for one cabin
 * (also blocked by overlapping whole-complex requests).
 */
function pcr_range_is_free(mysqli $db, int $accId, string $checkIn, string $checkOut): bool
{
    $lastNight = date('Y-m-d', strtotime($checkOut . ' -1 day'));
    if ($lastNight < $checkIn) {
        return false;
    }

    if (pcr_table_exists($db, 'calendar_blocks')) {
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
    }

    if (!pcr_table_exists($db, 'reservation_requests')) {
        return true;
    }

    $hasScope = pcr_column_exists($db, 'reservation_requests', 'booking_scope');
    if ($hasScope) {
        $resConflict = $db->prepare(
            "SELECT id FROM reservation_requests
             WHERE status IN ('confirmed', 'pending', 'proposed')
               AND check_in < ?
               AND check_out > ?
               AND (
                 accommodation_id = ?
                 OR booking_scope = 'complex'
               )
             LIMIT 1"
        );
        $resConflict->bind_param('ssi', $checkOut, $checkIn, $accId);
    } else {
        $resConflict = $db->prepare(
            "SELECT id FROM reservation_requests
             WHERE accommodation_id = ?
               AND status IN ('confirmed', 'pending', 'proposed')
               AND check_in < ?
               AND check_out > ?
             LIMIT 1"
        );
        $resConflict->bind_param('iss', $accId, $checkOut, $checkIn);
    }
    $resConflict->execute();
    $busy = (bool) $resConflict->get_result()->fetch_assoc();
    $resConflict->close();
    return !$busy;
}

/** Entire complex free only when every active cabin is free for the range. */
function pcr_complex_range_is_free(mysqli $db, string $checkIn, string $checkOut): bool
{
    $ids = pcr_active_accommodation_ids($db);
    if (!$ids) {
        return false;
    }
    foreach ($ids as $id) {
        if (!pcr_range_is_free($db, $id, $checkIn, $checkOut)) {
            return false;
        }
    }
    return true;
}

/**
 * @return list<array{start_date:string,end_date:string,status:string,note:?string,source?:string}>
 */
function pcr_availability_blocks(mysqli $db, int $accId, string $monthStart, string $monthEnd): array
{
    $blocks = [];
    if ($accId === PCR_COMPLEX_ACC_ID) {
        foreach (pcr_active_accommodation_ids($db) as $id) {
            $blocks = array_merge($blocks, pcr_calendar_blocks_for_acc($db, $id, $monthStart, $monthEnd));
        }
        $blocks = array_merge(
            $blocks,
            pcr_blocks_from_reservations($db, null, $monthStart, $monthEnd, true)
        );
    } else {
        $blocks = array_merge(
            pcr_calendar_blocks_for_acc($db, $accId, $monthStart, $monthEnd),
            pcr_blocks_from_reservations($db, $accId, $monthStart, $monthEnd, true)
        );
    }
    return pcr_normalize_blocks($blocks);
}
