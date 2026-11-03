<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_once dirname(__DIR__) . '/includes/schema.php';
require_once dirname(__DIR__) . '/includes/mail.php';
require_once dirname(__DIR__) . '/includes/availability.php';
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
$rawAcc = array_key_exists('accommodation_id', $data) ? (int) $data['accommodation_id'] : -1;
$isComplex = $rawAcc === PCR_COMPLEX_ACC_ID;
$accId = (!$isComplex && $rawAcc > 0) ? $rawAcc : null;
$activityIds = $data['activity_ids'] ?? [];
if (!is_array($activityIds)) {
    $activityIds = [];
}
$activityIds = array_values(array_unique(array_map('intval', $activityIds)));
$activityIds = array_values(array_filter($activityIds, static fn(int $id): bool => $id > 0));
$complimentaryActivityId = (int) ($data['complimentary_activity_id'] ?? 0);
if ($complimentaryActivityId < 1) {
    $complimentaryActivityId = 0;
}

$valid = $name !== ''
    && filter_var($email, FILTER_VALIDATE_EMAIL)
    && preg_match('/^\d{4}-\d{2}-\d{2}$/', $checkIn)
    && preg_match('/^\d{4}-\d{2}-\d{2}$/', $checkOut)
    && $checkOut > $checkIn
    && mb_strlen($name) <= 120
    && ($message === null || mb_strlen($message) <= 5000)
    && ($isComplex || $accId !== null);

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
    $bookingScope = $isComplex ? 'complex' : 'single';

    if ($isComplex) {
        $stayName = $lang === 'ro' ? 'Întregul complex' : 'Entire complex';
        if (!pcr_complex_range_is_free($db, $checkIn, $checkOut)) {
            pcr_json(['ok' => false, 'error' => 'unavailable'], 409);
        }
    } else {
        $nameCol = $lang === 'ro' ? 'name_ro' : 'name_en';
        $check = $db->prepare("SELECT id, {$nameCol} AS name FROM accommodations WHERE id = ? AND is_active = 1");
        $check->bind_param('i', $accId);
        $check->execute();
        $accRow = $check->get_result()->fetch_assoc();
        $check->close();
        if (!$accRow) {
            pcr_json(['ok' => false, 'error' => 'invalid'], 422);
        }
        $stayName = (string) ($accRow['name'] ?: $stayName);
        if (!pcr_range_is_free($db, (int) $accId, $checkIn, $checkOut)) {
            pcr_json(['ok' => false, 'error' => 'unavailable'], 409);
        }
    }

    $nights = max(1, (int) round((strtotime($checkOut) - strtotime($checkIn)) / 86400));
    // 4+ nights → one usually-paid extra can be complimentary
    $perkEligible = $nights >= 4;
    if (!$perkEligible || ($complimentaryActivityId > 0 && !in_array($complimentaryActivityId, $activityIds, true))) {
        $complimentaryActivityId = 0;
    }

    $selectedActivities = [];
    if ($activityIds && pcr_table_exists($db, 'activities')) {
        $placeholders = implode(',', array_fill(0, count($activityIds), '?'));
        $types = str_repeat('i', count($activityIds));
        $sql = "SELECT id, slug, name_ro, name_en, price, currency, unit
                FROM activities
                WHERE is_active = 1 AND id IN ({$placeholders})";
        $actStmt = $db->prepare($sql);
        $actStmt->bind_param($types, ...$activityIds);
        $actStmt->execute();
        $actRes = $actStmt->get_result();
        while ($a = $actRes->fetch_assoc()) {
            $aid = (int) $a['id'];
            $slug = (string) ($a['slug'] ?? '');
            $unit = $a['unit'] ?: 'per_booking';
            $qty = 1;
            if ($unit === 'per_person') {
                $qty = $guests;
            } elseif ($unit === 'per_night') {
                $qty = $nights;
            }
            $isComplimentary = $perkEligible && $complimentaryActivityId === $aid;
            $isOnRequest = $unit === 'on_request';
            $unitPrice = ($isComplimentary || $isOnRequest) ? 0.0 : (float) $a['price'];
            $labelRo = (string) $a['name_ro'];
            $labelEn = (string) ($a['name_en'] ?: $a['name_ro']);
            if ($isComplimentary) {
                if ($slug === 'zona-relaxare') {
                    $labelRo .= ' (1 ședință inclusă, 4+ nopți)';
                    $labelEn .= ' (1 session included, 4+ nights)';
                } else {
                    $labelRo .= ' (inclus 4+ nopți)';
                    $labelEn .= ' (included 4+ nights)';
                }
            } elseif ($isOnRequest) {
                $labelRo .= ' (la cerere)';
                $labelEn .= ' (on request)';
            }
            $selectedActivities[] = [
                'id' => $aid,
                'label_ro' => $labelRo,
                'label_en' => $labelEn,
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
    $hasScopeCol = pcr_column_exists($db, 'reservation_requests', 'booking_scope');

    if ($isComplex) {
        // accommodation_id must be SQL NULL (mysqli "i" would coerce null → 0)
        if ($hasTokenCol && $hasLangCol && $hasScopeCol) {
            $stmt = $db->prepare(
                'INSERT INTO reservation_requests
                  (accommodation_id, booking_scope, guest_name, email, phone, check_in, check_out, guests, message, status, action_token, guest_lang)
                 VALUES (NULL, ?, ?, ?, ?, ?, ?, ?, ?, \'pending\', ?, ?)'
            );
            $stmt->bind_param(
                'ssssssisss',
                $bookingScope,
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
        } elseif ($hasTokenCol && $hasScopeCol) {
            $stmt = $db->prepare(
                'INSERT INTO reservation_requests
                  (accommodation_id, booking_scope, guest_name, email, phone, check_in, check_out, guests, message, status, action_token)
                 VALUES (NULL, ?, ?, ?, ?, ?, ?, ?, ?, \'pending\', ?)'
            );
            $stmt->bind_param(
                'ssssssiss',
                $bookingScope,
                $name,
                $email,
                $phone,
                $checkIn,
                $checkOut,
                $guests,
                $message,
                $actionToken
            );
        } elseif ($hasScopeCol) {
            $stmt = $db->prepare(
                'INSERT INTO reservation_requests
                  (accommodation_id, booking_scope, guest_name, email, phone, check_in, check_out, guests, message, status)
                 VALUES (NULL, ?, ?, ?, ?, ?, ?, ?, ?, \'pending\')'
            );
            $stmt->bind_param(
                'ssssssis',
                $bookingScope,
                $name,
                $email,
                $phone,
                $checkIn,
                $checkOut,
                $guests,
                $message
            );
        } else {
            // Schema without booking_scope — cannot store complex cleanly
            pcr_json(['ok' => false, 'error' => 'server'], 500);
        }
    } elseif ($hasTokenCol && $hasLangCol && $hasScopeCol) {
        $stmt = $db->prepare(
            'INSERT INTO reservation_requests
              (accommodation_id, booking_scope, guest_name, email, phone, check_in, check_out, guests, message, status, action_token, guest_lang)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, \'pending\', ?, ?)'
        );
        $stmt->bind_param(
            'issssssisss',
            $accId,
            $bookingScope,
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
    } elseif ($hasTokenCol && $hasLangCol) {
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
            'booking_scope' => $bookingScope,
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
    $vars['stay'] = $stayName;

    pcr_send_templated_mail(
        $db,
        'reservation_admin',
        'ro',
        PCR_CONTACT_EMAIL,
        $vars,
        $email
    );

    pcr_send_templated_mail(
        $db,
        'reservation_guest',
        $lang,
        $email,
        $vars,
        PCR_CONTACT_EMAIL
    );

    pcr_json(['ok' => true, 'id' => $id, 'status' => 'pending', 'booking_scope' => $bookingScope]);
} catch (Throwable $e) {
    try {
        if (isset($db) && $db instanceof mysqli) {
            $db->rollback();
        }
    } catch (Throwable $ignored) {
    }
    pcr_json(['ok' => false, 'error' => 'server'], 500);
}
