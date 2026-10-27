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

/**
 * @return list<string>
 */
function pcr_split_features(?string $raw): array
{
    $raw = trim((string) $raw);
    if ($raw === '') {
        return [];
    }
    $parts = preg_split('/\r\n|\r|\n|;/', $raw) ?: [];
    $out = [];
    foreach ($parts as $part) {
        $part = trim($part);
        if ($part !== '') {
            $out[] = $part;
        }
    }
    return $out;
}

try {
    $db = pcr_db();
    try {
        pcr_ensure_schema($db);
    } catch (Throwable $e) {
        // ignore
    }

    $hasLead = pcr_column_exists($db, 'accommodations', 'lead_ro');
    $select = 'id, slug, name_ro, name_en';
    if ($hasLead) {
        $select .= ', lead_ro, lead_en, body_ro, body_en, features_ro, features_en, about_title_ro, about_title_en';
    }

    $stmt = $db->prepare(
        "SELECT {$select} FROM accommodations WHERE slug = ? AND is_active = 1 LIMIT 1"
    );
    $stmt->bind_param('s', $slug);
    $stmt->execute();
    $acc = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$acc) {
        pcr_json(['ok' => true, 'slug' => $slug, 'categories' => [], 'source' => 'none']);
    }

    $accId = (int) $acc['id'];
    $name = $lang === 'en'
        ? ((string) ($acc['name_en'] ?: $acc['name_ro']))
        : (string) $acc['name_ro'];
    $lead = $hasLead
        ? (string) ($lang === 'en' ? ($acc['lead_en'] ?: $acc['lead_ro']) : $acc['lead_ro'])
        : '';
    $body = $hasLead
        ? (string) ($lang === 'en' ? ($acc['body_en'] ?: $acc['body_ro']) : $acc['body_ro'])
        : '';
    $featuresRaw = $hasLead
        ? (string) ($lang === 'en' ? ($acc['features_en'] ?: $acc['features_ro']) : $acc['features_ro'])
        : '';
    $aboutTitle = $hasLead
        ? (string) ($lang === 'en'
            ? ($acc['about_title_en'] ?: $acc['about_title_ro'] ?: $name)
            : ($acc['about_title_ro'] ?: $name))
        : $name;

    $copy = [
        'resolved' => true,
        'title' => $name,
        'lead' => $lead,
        'body' => $body,
        'features' => pcr_split_features($featuresRaw),
        'aboutEyebrow' => $lang === 'ro' ? 'Despre cazare' : 'About this stay',
        'aboutTitle' => $aboutTitle,
        'galleryLead' => $lang === 'ro'
            ? 'Explorează spațiile și atmosfera.'
            : 'Explore the spaces and atmosphere.',
        'ctaTitle' => $lang === 'ro' ? 'Rezervă ' . $name : 'Book ' . $name,
        'ctaLead' => $lang === 'ro'
            ? 'Verifică disponibilitatea și trimite o cerere — îți răspundem rapid.'
            : 'Check availability and send a request — we reply quickly.',
    ];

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
        'name' => $name,
        'hero' => $hero,
        'cover' => $hero,
        'copy' => $copy,
        'categories' => $categories,
        'source' => $categories ? 'db' : 'db-empty',
    ]);
} catch (Throwable $e) {
    pcr_json(['ok' => true, 'slug' => $slug, 'categories' => [], 'source' => 'error']);
}
