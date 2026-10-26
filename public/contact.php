<?php

declare(strict_types=1);

header('Content-Type: application/json; charset=UTF-8');
header('X-Content-Type-Options: nosniff');

const CONTACT_EMAIL = 'contact@poianacozieiretreat.ro';

function json_response(int $status, array $payload): void
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    header('Access-Control-Allow-Methods: POST, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type');
    http_response_code(204);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(405, ['ok' => false, 'error' => 'method']);
}

$contentType = $_SERVER['CONTENT_TYPE'] ?? '';
$data = $_POST;

if (str_contains($contentType, 'application/json')) {
    $raw = file_get_contents('php://input');
    $decoded = json_decode($raw ?: '', true);
    if (!is_array($decoded)) {
        json_response(400, ['ok' => false, 'error' => 'invalid']);
    }
    $data = $decoded;
}

// Honeypot
if (!empty($data['website'] ?? '')) {
    json_response(200, ['ok' => true]);
}

$lang = ($data['lang'] ?? 'ro') === 'en' ? 'en' : 'ro';
$name = trim((string) ($data['name'] ?? ''));
$email = trim((string) ($data['email'] ?? ''));
$message = trim((string) ($data['message'] ?? ''));

$valid = $name !== ''
    && $message !== ''
    && filter_var($email, FILTER_VALIDATE_EMAIL) !== false
    && mb_strlen($name) <= 120
    && mb_strlen($message) <= 5000;

if (!$valid) {
    json_response(422, ['ok' => false, 'error' => 'invalid']);
}

$subjects = [
    'ro' => 'Mesaj de pe Poiana Coziei Retreat',
    'en' => 'Message from Poiana Coziei Retreat',
];
$subject = $subjects[$lang];
$body = "Name: {$name}\nEmail: {$email}\nLanguage: {$lang}\n\nMessage:\n{$message}\n";

$headers = [
    'From: ' . CONTACT_EMAIL,
    'Reply-To: ' . $email,
    'X-Mailer: PHP/' . PHP_VERSION,
    'Content-Type: text/plain; charset=UTF-8',
    'Content-Transfer-Encoding: 8bit',
];

$sent = @mail(
    CONTACT_EMAIL,
    '=?UTF-8?B?' . base64_encode($subject) . '?=',
    $body,
    implode("\r\n", $headers)
);

if (!$sent) {
    json_response(500, ['ok' => false, 'error' => 'send']);
}

json_response(200, ['ok' => true]);
