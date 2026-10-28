<?php

declare(strict_types=1);

/**
 * Key/value site settings (under construction, etc.).
 */

function pcr_ensure_site_settings(mysqli $db): void
{
    $db->query(
        "CREATE TABLE IF NOT EXISTS site_settings (
          setting_key VARCHAR(64) NOT NULL,
          setting_value TEXT NOT NULL,
          updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
          PRIMARY KEY (setting_key)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
}

function pcr_setting_get(string $key, string $default = ''): string
{
    try {
        $db = pcr_db();
        pcr_ensure_site_settings($db);
        $stmt = $db->prepare('SELECT setting_value FROM site_settings WHERE setting_key = ? LIMIT 1');
        $stmt->bind_param('s', $key);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if ($row && array_key_exists('setting_value', $row)) {
            return (string) $row['setting_value'];
        }
    } catch (Throwable $e) {
        // Fail open — missing DB should not break the public site.
    }
    return $default;
}

function pcr_setting_set(string $key, string $value): void
{
    $db = pcr_db();
    pcr_ensure_site_settings($db);
    $stmt = $db->prepare(
        'INSERT INTO site_settings (setting_key, setting_value) VALUES (?, ?)
         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
    );
    $stmt->bind_param('ss', $key, $value);
    $stmt->execute();
    $stmt->close();
}

function pcr_under_construction_enabled(): bool
{
    return pcr_setting_get('under_construction', '0') === '1';
}

/** Relative path under public/media/, e.g. hero/summer/summer-01.jpg */
function pcr_homepage_hero_image(): string
{
    $rel = trim(pcr_setting_get('homepage_hero_image', ''));
    if ($rel === '' || !pcr_is_safe_media_rel($rel)) {
        return '';
    }
    return $rel;
}

/**
 * Validate a relative media path (no traversal; must exist as image file).
 */
function pcr_is_safe_media_rel(string $rel): bool
{
    $rel = str_replace('\\', '/', trim($rel));
    if ($rel === '' || str_contains($rel, '..') || str_starts_with($rel, '/')) {
        return false;
    }
    if (!preg_match('/^[a-zA-Z0-9._\/-]+\.(jpe?g|png|webp)$/i', $rel)) {
        return false;
    }
    if (!function_exists('pcr_media_root')) {
        return false;
    }
    $root = realpath(pcr_media_root());
    if ($root === false) {
        return false;
    }
    $full = realpath(pcr_media_root() . '/' . $rel);
    if ($full === false || !is_file($full)) {
        return false;
    }
    $prefix = $root . DIRECTORY_SEPARATOR;
    return str_starts_with($full, $prefix) || $full === $root;
}

/**
 * List image files under public/media for the admin picker.
 *
 * @return list<array{path:string,url:string,group:string}>
 */
function pcr_list_media_images_for_picker(int $limit = 240): array
{
    if (!function_exists('pcr_media_root')) {
        return [];
    }
    $root = pcr_media_root();
    if (!is_dir($root)) {
        return [];
    }

    $skipDirs = ['social' => true];
    $out = [];
    $iter = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS)
    );
    foreach ($iter as $file) {
        if (!$file->isFile()) {
            continue;
        }
        $name = $file->getFilename();
        if (!preg_match('/\.(jpe?g|png|webp)$/i', $name)) {
            continue;
        }
        $full = $file->getPathname();
        $rel = ltrim(str_replace('\\', '/', substr($full, strlen($root))), '/');
        if ($rel === '' || str_contains($rel, '..')) {
            continue;
        }
        $parts = explode('/', $rel);
        $top = strtolower((string) ($parts[0] ?? ''));
        if (isset($skipDirs[$top])) {
            continue;
        }
        $group = match (true) {
            $top === 'homepage' => 'Pagina principală (încărcate)',
            $top === 'hero' => 'Hero sezonier',
            default => $top !== '' ? $top : 'Altele',
        };
        $out[] = [
            'path' => $rel,
            'url' => pcr_url('media/' . $rel),
            'group' => $group,
            'mtime' => (int) $file->getMTime(),
        ];
        if (count($out) >= $limit * 2) {
            break;
        }
    }

    usort(
        $out,
        static function (array $a, array $b): int {
            $prio = static function (string $g): int {
                if (str_starts_with($g, 'Pagina')) {
                    return 0;
                }
                if ($g === 'Hero sezonier') {
                    return 1;
                }
                return 2;
            };
            $pa = $prio($a['group']);
            $pb = $prio($b['group']);
            if ($pa !== $pb) {
                return $pa <=> $pb;
            }
            if ($a['group'] !== $b['group']) {
                return strcmp($a['group'], $b['group']);
            }
            return ($b['mtime'] ?? 0) <=> ($a['mtime'] ?? 0);
        }
    );

    if (count($out) > $limit) {
        $out = array_slice($out, 0, $limit);
    }

    return array_map(
        static function (array $row): array {
            return [
                'path' => $row['path'],
                'url' => $row['url'],
                'group' => $row['group'],
            ];
        },
        $out
    );
}

function pcr_under_construction_message(): string
{
    $msg = trim(pcr_setting_get('under_construction_message', ''));
    if ($msg !== '') {
        return $msg;
    }
    return 'Site-ul este în construcție. Revenim în curând cu Poiana Coziei Retreat.';
}

/**
 * True when the public production site should show the construction gate.
 * Always shown when enabled — including for logged-in admins — unless
 * they explicitly open ?site_preview=1 while authenticated.
 */
function pcr_should_show_under_construction(): bool
{
    if (!pcr_under_construction_enabled()) {
        return false;
    }
    $preview = isset($_GET['site_preview']) && (string) $_GET['site_preview'] === '1';
    if (
        $preview
        && function_exists('pcr_admin_logged_in')
        && pcr_admin_logged_in()
    ) {
        return false;
    }
    return true;
}

function pcr_render_under_construction(): never
{
    $message = pcr_under_construction_message();
    $email = defined('PCR_CONTACT_EMAIL') ? PCR_CONTACT_EMAIL : 'contact@poianacozieiretreat.ro';
    $phone = '0737017806';
    $phoneTel = '+40737017806';
    $adminUrl = function_exists('pcr_admin_url') ? pcr_admin_url('login.php') : '/admin/login';

    http_response_code(503);
    header('Content-Type: text/html; charset=UTF-8');
    header('Retry-After: 3600');
    header('Cache-Control: no-store');
    header('X-Robots-Tag: noindex, nofollow');

    $h = static function (string $v): string {
        return htmlspecialchars($v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    };

    echo '<!DOCTYPE html><html lang="ro"><head><meta charset="UTF-8" />'
        . '<meta name="viewport" content="width=device-width, initial-scale=1.0" />'
        . '<meta name="robots" content="noindex, nofollow" />'
        . '<title>În construcție · Poiana Coziei Retreat</title>'
        . '<style>
:root { --forest:#1a3326; --sand:#c4a574; --ivory:#f4f0e8; --ink:#243028; --muted:#5f6d64; }
*{box-sizing:border-box} body{margin:0;min-height:100vh;font-family:"Segoe UI",system-ui,sans-serif;
background:radial-gradient(ellipse at 20% 10%,rgba(196,165,116,.28),transparent 45%),
radial-gradient(ellipse at 90% 80%,rgba(26,51,38,.14),transparent 40%),
linear-gradient(165deg,#efe8db,#f7f4ef 45%,#e7eee8);color:var(--ink);
display:grid;place-items:center;padding:1.5rem}
.card{width:min(34rem,100%);text-align:center;padding:2.4rem 1.6rem}
.mark{width:3.2rem;height:3.2rem;margin:0 auto 1.1rem;border-radius:0.85rem;
background:linear-gradient(145deg,var(--sand),#8f7044);box-shadow:0 10px 28px rgba(26,51,38,.18)}
.eyebrow{margin:0 0 .55rem;font-size:.72rem;letter-spacing:.16em;text-transform:uppercase;color:var(--sand);
font-weight:700}
h1{margin:0 0 .85rem;font-size:clamp(1.7rem,5vw,2.35rem);line-height:1.15;color:var(--forest);
font-family:Georgia,"Times New Roman",serif;font-weight:600}
p{margin:0 auto 1.4rem;max-width:28rem;color:var(--muted);line-height:1.65;font-size:1.02rem}
.links{display:flex;flex-wrap:wrap;gap:.75rem;justify-content:center}
a{color:var(--forest);font-weight:600}
.btn{display:inline-flex;align-items:center;justify-content:center;padding:.7rem 1.15rem;
border-radius:999px;background:var(--forest);color:#f7f1e6;text-decoration:none}
.btn:hover{filter:brightness(1.08)}
.ghost{background:transparent;color:var(--forest);border:1px solid rgba(26,51,38,.22)}
.admin{margin-top:1.75rem;font-size:.82rem;color:var(--muted)}
.admin a{color:var(--muted);font-weight:500}
</style></head><body><main class="card">'
        . '<div class="mark" aria-hidden="true"></div>'
        . '<p class="eyebrow">Poiana Coziei Retreat</p>'
        . '<h1>În construcție</h1>'
        . '<p>' . $h($message) . '</p>'
        . '<div class="links">'
        . '<a class="btn" href="tel:' . $h($phoneTel) . '">' . $h($phone) . '</a>'
        . '<a class="btn ghost" href="mailto:' . $h($email) . '">' . $h($email) . '</a>'
        . '</div>'
        . '<p class="admin"><a href="' . $h($adminUrl) . '">Admin</a></p>'
        . '</main></body></html>';
    exit;
}
