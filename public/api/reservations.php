<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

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

$name = trim((string) ($data['name'] ?? ''));
$email = trim((string) ($data['email'] ?? ''));
$phone = trim((string) ($data['phone'] ?? '')) ?: null;
$message = trim((string) ($data['message'] ?? '')) ?: null;
$checkIn = (string) ($data['check_in'] ?? '');
$checkOut = (string) ($data['check_out'] ?? '');
$guests = max(1, (int) ($data['guests'] ?? 2));
$accId = (int) ($data['accommodation_id'] ?? 0) ?: null;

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
    $db = pcr_db();

    if ($accId !== null) {
        $check = $db->prepare('SELECT id FROM accommodations WHERE id = ? AND is_active = 1');
        $check->bind_param('i', $accId);
        $check->execute();
        if (!$check->get_result()->fetch_assoc()) {
            $accId = null;
        }
        $check->close();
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

    $stmt = $db->prepare(
        'INSERT INTO reservation_requests
          (accommodation_id, guest_name, email, phone, check_in, check_out, guests, message, status)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, \'pending\')'
    );
    $stmt->bind_param('isssssis', $accId, $name, $email, $phone, $checkIn, $checkOut, $guests, $message);
    $stmt->execute();
    $id = (int) $stmt->insert_id;
    $stmt->close();

    pcr_json(['ok' => true, 'id' => $id]);
} catch (Throwable $e) {
    pcr_json(['ok' => false, 'error' => 'server'], 500);
}
