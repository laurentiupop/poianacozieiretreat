<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_once dirname(__DIR__) . '/includes/schema.php';
require_once dirname(__DIR__) . '/includes/mail.php';
require_once dirname(__DIR__) . '/includes/reservation-actions.php';

header('Content-Type: application/json; charset=UTF-8');
header('X-Content-Type-Options: nosniff');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    header('Access-Control-Allow-Methods: POST, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type');
    http_response_code(204);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    pcr_json(['ok' => false, 'error' => 'method'], 405);
}

$contentType = $_SERVER['CONTENT_TYPE'] ?? '';
$data = $_POST;
if (str_contains($contentType, 'application/json')) {
    $decoded = json_decode(file_get_contents('php://input') ?: '', true);
    if (!is_array($decoded)) {
        pcr_json(['ok' => false, 'error' => 'invalid'], 400);
    }
    $data = $decoded;
}

// Honeypot
if (!empty($data['website'] ?? '')) {
    pcr_json(['ok' => true]);
}

$langRaw = strtolower(trim((string) ($data['lang'] ?? 'ro')));
$lang = $langRaw === 'ro' ? 'ro' : 'en';
$name = trim((string) ($data['name'] ?? ''));
$email = trim((string) ($data['email'] ?? ''));
$phone = trim((string) ($data['phone'] ?? '')) ?: null;
$message = trim((string) ($data['message'] ?? '')) ?: null;
$checkIn = (string) ($data['check_in'] ?? '');
$checkOut = (string) ($data['check_out'] ?? '');
$guests = max(1, (int) ($data['guests'] ?? 2));
$accId = (int) ($data['accommodation_id'] ?? 0) ?: null;
$activityIds = $data['activity_ids'] ?? [];
if (!is_array($activityIds)) {
    $activityIds = [];
}
$activityIds = array_values(array_unique(array_map('intval', $activityIds)));
$activityIds = array_values(array_filter($activityIds, static fn(int $id): bool => $id > 0));

$valid = $name !== ''
    && filter_var($email, FILTER_VALIDATE_EMAIL)
    && preg_match('/^\d{4}-\d{2}-\d{2}$/', $checkIn)
    && preg_match('/^\d{4}-\d{2}-\d{2}$/', $checkOut)
    && $checkOut > $checkIn
    && mb_strlen($name) <= 120
    && ($message === null || mb_strlen($message) <= 5000);

if (!$valid) {
    pcr_json(['ok' => false, 'error' => 'invalid'], 422);
}

try {
    try {
        pcr_ensure_schema();
    } catch (Throwable $e) {
        // continue
    }

    $db = pcr_db();
    $stayName = $lang === 'ro' ? 'Cazare' : 'Stay';

    if ($accId !== null) {
        $nameCol = $lang === 'ro' ? 'name_ro' : 'name_en';
        $check = $db->prepare("SELECT id, {$nameCol} AS name FROM accommodations WHERE id = ? AND is_active = 1");
        $check->bind_param('i', $accId);
        $check->execute();
        $accRow = $check->get_result()->fetch_assoc();
        $check->close();
        if (!$accRow) {
            $accId = null;
        } else {
            $stayName = (string) ($accRow['name'] ?: $stayName);
        }
    }

    // Conflict if overlapping booked/blocked
    if ($accId !== null) {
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
        if ($conflict->get_result()->fetch_assoc()) {
            pcr_json(['ok' => false, 'error' => 'unavailable'], 409);
        }
        $conflict->close();
    }

    $nights = max(1, (int) round((strtotime($checkOut) - strtotime($checkIn)) / 86400));

    $selectedActivities = [];
    if ($activityIds && pcr_table_exists($db, 'activities')) {
        $placeholders = implode(',', array_fill(0, count($activityIds), '?'));
        $types = str_repeat('i', count($activityIds));
        $sql = "SELECT id, name_ro, name_en, price, currency, unit
                FROM activities
                WHERE is_active = 1 AND id IN ({$placeholders})";
        $actStmt = $db->prepare($sql);
        $actStmt->bind_param($types, ...$activityIds);
        $actStmt->execute();
        $actRes = $actStmt->get_result();
        while ($a = $actRes->fetch_assoc()) {
            $unit = $a['unit'] ?: 'per_booking';
            $qty = 1;
            if ($unit === 'per_person') {
                $qty = $guests;
            } elseif ($unit === 'per_night') {
                $qty = $nights;
            }
            $unitPrice = (float) $a['price'];
            $selectedActivities[] = [
                'id' => (int) $a['id'],
                'label_ro' => (string) $a['name_ro'],
                'label_en' => (string) ($a['name_en'] ?: $a['name_ro']),
                'unit' => $unit,
                'quantity' => $qty,
                'unit_price' => $unitPrice,
                'line_total' => round($unitPrice * $qty, 2),
                'currency' => $a['currency'] ?: 'RON',
            ];
        }
        $actStmt->close();
    }

    $db->begin_transaction();

    $actionToken = pcr_generate_action_token();
    $hasTokenCol = pcr_column_exists($db, 'reservation_requests', 'action_token');
    $hasLangCol = pcr_column_exists($db, 'reservation_requests', 'guest_lang');

    if ($hasTokenCol && $hasLangCol) {
        $stmt = $db->prepare(
            'INSERT INTO reservation_requests
              (accommodation_id, guest_name, email, phone, check_in, check_out, guests, message, status, action_token, guest_lang)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, \'pending\', ?, ?)'
        );
        $stmt->bind_param(
            'isssssisss',
            $accId,
            $name,
            $email,
            $phone,
            $checkIn,
            $checkOut,
            $guests,
            $message,
            $actionToken,
            $lang
        );
    } elseif ($hasTokenCol) {
        $stmt = $db->prepare(
            'INSERT INTO reservation_requests
              (accommodation_id, guest_name, email, phone, check_in, check_out, guests, message, status, action_token)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, \'pending\', ?)'
        );
        $stmt->bind_param(
            'isssssiss',
            $accId,
            $name,
            $email,
            $phone,
            $checkIn,
            $checkOut,
            $guests,
            $message,
            $actionToken
        );
    } else {
        $stmt = $db->prepare(
            'INSERT INTO reservation_requests
              (accommodation_id, guest_name, email, phone, check_in, check_out, guests, message, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, \'pending\')'
        );
        $stmt->bind_param('isssssis', $accId, $name, $email, $phone, $checkIn, $checkOut, $guests, $message);
    }
    $stmt->execute();
    $id = (int) $stmt->insert_id;
    $stmt->close();

    if ($selectedActivities && pcr_table_exists($db, 'reservation_activities')) {
        $ins = $db->prepare(
            'INSERT INTO reservation_activities
              (reservation_id, activity_id, label_ro, label_en, unit, quantity, unit_price, line_total, currency)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        foreach ($selectedActivities as $a) {
            $aid = $a['id'];
            $lro = $a['label_ro'];
            $len = $a['label_en'];
            $unit = $a['unit'];
            $qty = $a['quantity'];
            $up = $a['unit_price'];
            $lt = $a['line_total'];
            $cur = $a['currency'];
            $ins->bind_param('iisssidds', $id, $aid, $lro, $len, $unit, $qty, $up, $lt, $cur);
            $ins->execute();
        }
        $ins->close();
    }

    $db->commit();

    $saved = $db->query('SELECT * FROM reservation_requests WHERE id = ' . $id)->fetch_assoc();
    if (!$saved) {
        $saved = [
            'id' => $id,
            'accommodation_id' => $accId,
            'guest_name' => $name,
            'email' => $email,
            'phone' => $phone,
            'check_in' => $checkIn,
            'check_out' => $checkOut,
            'guests' => $guests,
            'message' => $message,
            'action_token' => $hasTokenCol ? $actionToken : null,
        ];
    }

    $vars = pcr_reservation_mail_vars($db, $saved, $lang);
    // Prefer the stay name already resolved for guest lang
    $vars['stay'] = $stayName;

    // Notify property (RO) with Accept / Reject / Propose links
    pcr_send_templated_mail(
        $db,
        'reservation_admin',
        'ro',
        PCR_CONTACT_EMAIL,
        $vars,
        $email
    );

    // Pending confirmation to guest
    pcr_send_templated_mail(
        $db,
        'reservation_guest',
        $lang,
        $email,
        $vars,
        PCR_CONTACT_EMAIL
    );

    pcr_json(['ok' => true, 'id' => $id, 'status' => 'pending']);
} catch (Throwable $e) {
    try {
        if (isset($db) && $db instanceof mysqli) {
            $db->rollback();
        }
    } catch (Throwable $ignored) {
    }
    pcr_json(['ok' => false, 'error' => 'server'], 500);
}
