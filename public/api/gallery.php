<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_once dirname(__DIR__) . '/includes/schema.php';

header('Content-Type: application/json; charset=UTF-8');

$slug = preg_replace('/[^a-z0-9\-]/', '', strtolower((string) ($_GET['slug'] ?? ''))) ?: '';
$langRaw = strtolower(trim((string) ($_GET['lang'] ?? 'ro')));
$lang = $langRaw === 'ro' ? 'ro' : 'en';

if ($slug === '') {
    pcr_json(['ok' => false, 'error' => 'missing_slug'], 400);
}

try {
    $db = pcr_db();
    try {
        pcr_ensure_schema($db);
    } catch (Throwable $e) {
        // ignore
    }

    $stmt = $db->prepare('SELECT id FROM accommodations WHERE slug = ? AND is_active = 1 LIMIT 1');
    $stmt->bind_param('s', $slug);
    $stmt->execute();
    $acc = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$acc) {
        pcr_json(['ok' => true, 'slug' => $slug, 'categories' => [], 'source' => 'none']);
    }

    $accId = (int) $acc['id'];
    $altCol = $lang === 'en' ? 'alt_en' : 'alt_ro';
    $q = $db->prepare(
        "SELECT filename, category, {$altCol} AS alt_text, sort_order
         FROM cabin_photos
         WHERE accommodation_id = ? AND is_active = 1
         ORDER BY sort_order ASC, id ASC"
    );
    $q->bind_param('i', $accId);
    $q->execute();
    $res = $q->get_result();

    $grouped = [];
    $hero = null;
    while ($row = $res->fetch_assoc()) {
        $cat = $row['category'] ?: 'extra';
        if (!isset($grouped[$cat])) {
            $grouped[$cat] = [];
        }
        $src = pcr_url('media/' . $slug . '/' . $row['filename']);
        $photo = [
            'src' => $src,
            'alt' => $row['alt_text'] ?: $row['filename'],
            'filename' => $row['filename'],
        ];
        $grouped[$cat][] = $photo;
        if ($hero === null) {
            $hero = $src;
        }
    }
    $q->close();

    $categories = [];
    foreach ($grouped as $id => $photos) {
        $categories[] = ['id' => $id, 'photos' => $photos];
    }

    pcr_json([
        'ok' => true,
        'slug' => $slug,
        'hero' => $hero,
        'cover' => $hero,
        'categories' => $categories,
        'source' => $categories ? 'db' : 'empty',
    ]);
} catch (Throwable $e) {
    pcr_json(['ok' => true, 'slug' => $slug, 'categories' => [], 'source' => 'error']);
}
