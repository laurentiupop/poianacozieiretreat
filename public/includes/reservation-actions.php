<?php

declare(strict_types=1);

require_once __DIR__ . '/schema.php';
require_once __DIR__ . '/mail.php';
require_once __DIR__ . '/availability.php';

/**
 * Absolute URL for email links (works under /test and production).
 */
function pcr_absolute_url(string $path = ''): string
{
    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    $host = $_SERVER['HTTP_HOST'] ?? 'poianacozieiretreat.ro';
    if ($path === '') {
        $path = '/';
    } elseif (!str_starts_with($path, '/')) {
        $path = '/' . $path;
    }
    return ($https ? 'https' : 'http') . '://' . $host . $path;
}

function pcr_generate_action_token(): string
{
    return bin2hex(random_bytes(24));
}

/**
 * Log in as the primary admin account (for email magic links).
 * Uses the currently logged-in admin when present so decisions are attributed correctly.
 */
function pcr_admin_auto_login(): bool
{
    require_once __DIR__ . '/auth.php';

    if (pcr_admin_logged_in()) {
        return true;
    }

    $db = pcr_db();
    try {
        pcr_ensure_schema($db);
    } catch (Throwable $e) {
        // continue
    }
    $cfg = pcr_load_db_config();
    $preferred = (string) ($cfg['admin_user'] ?? 'admin');
    $hasActive = pcr_column_exists($db, 'admins', 'is_active');
    $hasName = pcr_column_exists($db, 'admins', 'name');
    $cols = 'id, username';
    if ($hasName) {
        $cols .= ', name, email';
    }
    if ($hasActive) {
        $cols .= ', is_active';
    }
    $activeSql = $hasActive ? ' AND is_active = 1' : '';

    $stmt = $db->prepare("SELECT {$cols} FROM admins WHERE username = ?{$activeSql} LIMIT 1");
    $stmt->bind_param('s', $preferred);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$row) {
        $where = $hasActive ? 'WHERE is_active = 1' : '';
        $res = $db->query("SELECT {$cols} FROM admins {$where} ORDER BY id ASC LIMIT 1");
        $row = $res ? $res->fetch_assoc() : null;
    }

    if (!$row) {
        return false;
    }

    pcr_admin_session_from_row($row);
    $_SESSION['admin_via_email'] = 1;
    return true;
}

function pcr_reservation_mark_decided(mysqli $db, int $id): void
{
    if ($id <= 0 || !pcr_column_exists($db, 'reservation_requests', 'decided_by')) {
        return;
    }
    $adminId = function_exists('pcr_current_admin_id')
        ? pcr_current_admin_id()
        : (int) ($_SESSION['admin_id'] ?? 0);
    if ($adminId <= 0) {
        return;
    }
    $stmt = $db->prepare(
        'UPDATE reservation_requests SET decided_by = ?, decided_at = NOW() WHERE id = ?'
    );
    $stmt->bind_param('ii', $adminId, $id);
    $stmt->execute();
    $stmt->close();
}

/**
 * @return array<string, mixed>|null
 */
function pcr_find_reservation_by_token(mysqli $db, string $token): ?array
{
    $token = trim($token);
    if ($token === '' || strlen($token) < 24) {
        return null;
    }
    if (!pcr_column_exists($db, 'reservation_requests', 'action_token')) {
        return null;
    }
    $stmt = $db->prepare('SELECT * FROM reservation_requests WHERE action_token = ? LIMIT 1');
    $stmt->bind_param('s', $token);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $row ?: null;
}

function pcr_reservation_block_calendar(mysqli $db, array $row): void
{
    $start = $row['check_in'];
    // If a proposal was accepted with proposed dates, prefer those
    if (!empty($row['proposed_check_in']) && !empty($row['proposed_check_out'])) {
        $start = $row['proposed_check_in'];
        $end = date('Y-m-d', strtotime($row['proposed_check_out'] . ' -1 day'));
    } else {
        $end = date('Y-m-d', strtotime($row['check_out'] . ' -1 day'));
    }
    if ($end < $start) {
        return;
    }

    $ids = [];
    if (pcr_reservation_is_complex($row)) {
        $ids = pcr_active_accommodation_ids($db);
        $noteCal = 'Rezervare #' . (int) $row['id'] . ' · ' . $row['guest_name'] . ' · complex';
    } elseif (!empty($row['accommodation_id'])) {
        $ids = [(int) $row['accommodation_id']];
        $noteCal = 'Rezervare #' . (int) $row['id'] . ' · ' . $row['guest_name'];
    } else {
        return;
    }

    $st = 'booked';
    $ins = $db->prepare(
        'INSERT INTO calendar_blocks (accommodation_id, start_date, end_date, status, note) VALUES (?, ?, ?, ?, ?)'
    );
    foreach ($ids as $accId) {
        $ins->bind_param('issss', $accId, $start, $end, $st, $noteCal);
        $ins->execute();
    }
    $ins->close();
}

/**
 * Google Calendar “add event” URL (all-day stay: check-in → check-out exclusive).
 */
function pcr_google_calendar_link(array $row, string $stay, string $lang = 'ro'): string
{
    $lang = $lang === 'ro' ? 'ro' : 'en';
    $checkIn = preg_replace('/\D+/', '', (string) ($row['check_in'] ?? '')) ?: '';
    $checkOut = preg_replace('/\D+/', '', (string) ($row['check_out'] ?? '')) ?: '';
    if (strlen($checkIn) !== 8 || strlen($checkOut) !== 8) {
        return '';
    }

    $id = (int) ($row['id'] ?? 0);
    $title = $lang === 'ro'
        ? sprintf('Rezervare %s — %s', $stay, PCR_SITE_NAME)
        : sprintf('Stay at %s — %s', $stay, PCR_SITE_NAME);

    $guests = (int) ($row['guests'] ?? 0);
    $details = $lang === 'ro'
        ? sprintf(
            "Rezervare #%d\nCazare: %s\nCheck-in: %s\nCheck-out: %s\nOaspeți: %d\n\n%s\n%s",
            $id,
            $stay,
            (string) $row['check_in'],
            (string) $row['check_out'],
            $guests,
            PCR_SITE_NAME,
            'https://poianacozieiretreat.ro/'
        )
        : sprintf(
            "Booking #%d\nStay: %s\nCheck-in: %s\nCheck-out: %s\nGuests: %d\n\n%s\n%s",
            $id,
            $stay,
            (string) $row['check_in'],
            (string) $row['check_out'],
            $guests,
            PCR_SITE_NAME,
            'https://poianacozieiretreat.ro/'
        );

    $location = 'Poiana, Vâlcea — Parcul Național Cozia, Romania';

    return 'https://calendar.google.com/calendar/render?' . http_build_query([
        'action' => 'TEMPLATE',
        'text' => $title,
        'dates' => $checkIn . '/' . $checkOut,
        'details' => $details,
        'location' => $location,
        'sf' => 'true',
        'output' => 'xml',
    ], '', '&', PHP_QUERY_RFC3986);
}

/**
 * @return array<string, string>
 */
function pcr_reservation_mail_vars(mysqli $db, array $row, string $lang = 'ro'): array
{
    $lang = $lang === 'ro' ? 'ro' : 'en';
    $nameCol = $lang === 'ro' ? 'name_ro' : 'name_en';
    $stay = $lang === 'ro' ? 'Cazare' : 'Stay';
    if (pcr_reservation_is_complex($row)) {
        $stay = $lang === 'ro' ? 'Întregul complex' : 'Entire complex';
    } elseif (!empty($row['accommodation_id'])) {
        $aid = (int) $row['accommodation_id'];
        $st = $db->prepare("SELECT {$nameCol} AS name FROM accommodations WHERE id = ?");
        $st->bind_param('i', $aid);
        $st->execute();
        $acc = $st->get_result()->fetch_assoc();
        $st->close();
        if ($acc && $acc['name']) {
            $stay = (string) $acc['name'];
        }
    }

    $activityLines = [];
    try {
        if (pcr_table_exists($db, 'reservation_activities')) {
            $rid = (int) $row['id'];
            $aq = $db->prepare(
                'SELECT label_ro, label_en, quantity, line_total, currency
                 FROM reservation_activities WHERE reservation_id = ? ORDER BY id'
            );
            $aq->bind_param('i', $rid);
            $aq->execute();
            $ares = $aq->get_result();
            while ($a = $ares->fetch_assoc()) {
                $label = $lang === 'ro' ? $a['label_ro'] : ($a['label_en'] ?: $a['label_ro']);
                $activityLines[] = sprintf(
                    '- %s × %d = %s %s',
                    $label,
                    (int) $a['quantity'],
                    number_format((float) $a['line_total'], 2, '.', ''),
                    $a['currency']
                );
            }
            $aq->close();
        }
    } catch (Throwable $e) {
        // ignore
    }
    if (!$activityLines) {
        $activityLines[] = $lang === 'ro' ? '— (niciuna)' : '— (none)';
    }

    $token = (string) ($row['action_token'] ?? '');
    $decideBase = pcr_absolute_url(pcr_admin_url('reservation-decide.php'));
    $q = $token !== '' ? ('?token=' . rawurlencode($token)) : '';

    return [
        'reservation_id' => (string) (int) $row['id'],
        'guest_name' => (string) $row['guest_name'],
        'email' => (string) $row['email'],
        'phone' => (string) ($row['phone'] ?: '—'),
        'stay' => $stay,
        'check_in' => (string) $row['check_in'],
        'check_out' => (string) $row['check_out'],
        'guests' => (string) (int) $row['guests'],
        'activities' => implode("\n", $activityLines),
        'message' => (string) ($row['message'] ?: '—'),
        'site_name' => PCR_SITE_NAME,
        'proposed_check_in' => (string) ($row['proposed_check_in'] ?? '—'),
        'proposed_check_out' => (string) ($row['proposed_check_out'] ?? '—'),
        'proposed_price' => isset($row['proposed_price']) && $row['proposed_price'] !== null
            ? number_format((float) $row['proposed_price'], 2, '.', '')
            : '—',
        'proposed_currency' => (string) ($row['proposed_currency'] ?? 'RON'),
        'proposed_note' => (string) ($row['proposed_note'] ?? '—'),
        'link_decide' => $decideBase . $q,
        'link_accept' => $decideBase . $q . ($q ? '&' : '?') . 'do=accept',
        'link_reject' => $decideBase . $q . ($q ? '&' : '?') . 'do=reject',
        'link_propose' => $decideBase . $q . ($q ? '&' : '?') . 'do=propose',
        'link_google_calendar' => pcr_google_calendar_link($row, $stay, $lang),
    ];
}

function pcr_notify_guest_decision(mysqli $db, array $row, string $templateKey, string $lang): void
{
    if (!pcr_mail_configured()) {
        throw new RuntimeException(
            'Decizia a fost salvată, dar emailul nu s-a putut trimite: lipsește parola SMTP '
            . '(SMTP_PASS în configMail pentru contact@poianacozieiretreat.ro). Adaugă parola și rulează deploy.'
        );
    }

    $vars = pcr_reservation_mail_vars($db, $row, $lang);
    $ok = pcr_send_templated_mail(
        $db,
        $templateKey,
        $lang === 'ro' ? 'ro' : 'en',
        (string) $row['email'],
        $vars,
        PCR_CONTACT_EMAIL
    );
    if (!$ok) {
        throw new RuntimeException(
            'Decizia a fost salvată, dar trimiterea emailului a eșuat. Verifică parola SMTP și logurile pe server.'
        );
    }
}

/**
 * Accept reservation (optionally using proposed dates).
 */
function pcr_reservation_accept(mysqli $db, array $row, ?string $adminNote = null): void
{
    $id = (int) $row['id'];
    $note = $adminNote !== null && $adminNote !== '' ? $adminNote : ($row['admin_note'] ?? null);
    $checkIn = $row['check_in'];
    $checkOut = $row['check_out'];
    if (!empty($row['proposed_check_in']) && !empty($row['proposed_check_out'])) {
        $checkIn = $row['proposed_check_in'];
        $checkOut = $row['proposed_check_out'];
    }
    $stmt = $db->prepare(
        "UPDATE reservation_requests
         SET status = 'confirmed', admin_note = ?, check_in = ?, check_out = ?, action_token = NULL
         WHERE id = ?"
    );
    $stmt->bind_param('sssi', $note, $checkIn, $checkOut, $id);
    $stmt->execute();
    $stmt->close();
    pcr_reservation_mark_decided($db, $id);

    $row['check_in'] = $checkIn;
    $row['check_out'] = $checkOut;
    $row['status'] = 'confirmed';
    pcr_reservation_block_calendar($db, $row);
}

function pcr_reservation_reject(mysqli $db, array $row, ?string $adminNote = null): void
{
    $id = (int) $row['id'];
    $note = $adminNote !== null && $adminNote !== '' ? $adminNote : ($row['admin_note'] ?? null);
    $stmt = $db->prepare(
        "UPDATE reservation_requests SET status = 'rejected', admin_note = ?, action_token = NULL WHERE id = ?"
    );
    $stmt->bind_param('si', $note, $id);
    $stmt->execute();
    $stmt->close();
    pcr_reservation_mark_decided($db, $id);
}

function pcr_reservation_propose(
    mysqli $db,
    array $row,
    string $proposedIn,
    string $proposedOut,
    ?float $proposedPrice,
    string $currency,
    string $proposedNote,
    ?string $adminNote = null,
): void {
    $id = (int) $row['id'];
    $note = $adminNote !== null && $adminNote !== '' ? $adminNote : ($row['admin_note'] ?? null);
    $cur = strtoupper($currency ?: 'RON');
    if ($proposedPrice === null) {
        $stmt = $db->prepare(
            "UPDATE reservation_requests
             SET status = 'proposed',
                 proposed_check_in = ?,
                 proposed_check_out = ?,
                 proposed_price = NULL,
                 proposed_currency = ?,
                 proposed_note = ?,
                 admin_note = ?
             WHERE id = ?"
        );
        $stmt->bind_param('sssssi', $proposedIn, $proposedOut, $cur, $proposedNote, $note, $id);
    } else {
        $stmt = $db->prepare(
            "UPDATE reservation_requests
             SET status = 'proposed',
                 proposed_check_in = ?,
                 proposed_check_out = ?,
                 proposed_price = ?,
                 proposed_currency = ?,
                 proposed_note = ?,
                 admin_note = ?
             WHERE id = ?"
        );
        $stmt->bind_param('ssdsssi', $proposedIn, $proposedOut, $proposedPrice, $cur, $proposedNote, $note, $id);
    }
    $stmt->execute();
    $stmt->close();
    pcr_reservation_mark_decided($db, $id);
}
