<?php

declare(strict_types=1);

/**
 * On-server UI locale JSON files (written by admin translations page).
 * Path: {siteRoot}/i18n/{lang}.json  (next to admin/, api/).
 */

const PCR_I18N_LANGS = ['ro', 'en', 'it', 'hu', 'de', 'fr', 'zh', 'bg', 'el', 'sr'];
const PCR_I18N_BASE = 'ro';
const PCR_I18N_PIVOT = 'en';

function pcr_i18n_dir(): string
{
    return dirname(__DIR__) . '/i18n';
}

function pcr_i18n_path(string $lang): string
{
    return pcr_i18n_dir() . '/' . $lang . '.json';
}

/**
 * @return array<string, string>
 */
function pcr_i18n_load(string $lang): array
{
    $path = pcr_i18n_path($lang);
    if (!is_file($path)) {
        return [];
    }
    $raw = file_get_contents($path);
    if ($raw === false || $raw === '') {
        return [];
    }
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

/**
 * @param array<string, string> $data
 */
function pcr_i18n_save(string $lang, array $data): void
{
    $dir = pcr_i18n_dir();
    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
        throw new RuntimeException('Nu pot crea folderul i18n pe server.');
    }
    if (!is_writable($dir)) {
        throw new RuntimeException('Folderul i18n nu este scriabil pe server.');
    }

    $base = pcr_i18n_load(PCR_I18N_BASE);
    $ordered = [];
    foreach ($base as $key => $_) {
        if (array_key_exists($key, $data)) {
            $ordered[$key] = $data[$key];
        }
    }
    foreach ($data as $key => $value) {
        if (!array_key_exists($key, $ordered)) {
            $ordered[$key] = $value;
        }
    }

    $json = json_encode($ordered, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    if ($json === false) {
        throw new RuntimeException('JSON invalid la salvare (' . $lang . ').');
    }
    $path = pcr_i18n_path($lang);
    if (file_put_contents($path, $json . "\n", LOCK_EX) === false) {
        throw new RuntimeException('Nu pot scrie ' . $lang . '.json');
    }
}

/**
 * @return array{lang: string, keys: int, mtime: ?int, writable: bool}[]
 */
function pcr_i18n_status(): array
{
    $dir = pcr_i18n_dir();
    $writable = is_dir($dir) ? is_writable($dir) : is_writable(dirname($dir));
    $out = [];
    foreach (PCR_I18N_LANGS as $lang) {
        $path = pcr_i18n_path($lang);
        $data = pcr_i18n_load($lang);
        $out[] = [
            'lang' => $lang,
            'keys' => count($data),
            'mtime' => is_file($path) ? (filemtime($path) ?: null) : null,
            'writable' => $writable && (!is_file($path) || is_writable($path)),
        ];
    }
    return $out;
}

function pcr_i18n_protect_placeholders(string $text): array
{
    $found = [];
    $protected = preg_replace_callback(
        '/(\{\{[a-zA-Z0-9_]+\}\}|\{[a-zA-Z0-9_]+\})/',
        static function (array $m) use (&$found): string {
            $found[] = $m[0];
            return '⟦' . (count($found) - 1) . '⟧';
        },
        $text
    );
    return [$protected ?? $text, $found];
}

/**
 * @param list<string> $found
 */
function pcr_i18n_restore_placeholders(string $text, array $found): string
{
    foreach ($found as $i => $token) {
        foreach (['⟦' . $i . '⟧', '[[' . $i . ']]', '[' . $i . ']'] as $needle) {
            $text = str_replace($needle, $token, $text);
        }
    }
    return $text;
}

function pcr_i18n_mymemory_lang(string $lang): string
{
    $map = [
        'ro' => 'ro',
        'en' => 'en',
        'it' => 'it',
        'hu' => 'hu',
        'de' => 'de',
        'fr' => 'fr',
        'zh' => 'zh-CN',
        'bg' => 'bg',
        'el' => 'el',
        'sr' => 'sr-Latn',
    ];
    return $map[$lang] ?? $lang;
}

function pcr_i18n_translate_text(string $text, string $sourceLang, string $targetLang): string
{
    $text = (string) $text;
    if (trim($text) === '' || $sourceLang === $targetLang) {
        return $text;
    }

    [$protected, $found] = pcr_i18n_protect_placeholders($text);
    $src = pcr_i18n_mymemory_lang($sourceLang);
    $tgt = pcr_i18n_mymemory_lang($targetLang);
    $url = 'https://api.mymemory.translated.net/get?' . http_build_query([
        'q' => $protected,
        'langpair' => $src . '|' . $tgt,
        'de' => 'contact@poianacozieiretreat.ro',
    ]);

    $raw = null;
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 25,
            CURLOPT_FOLLOWLOCATION => true,
        ]);
        $raw = curl_exec($ch);
        $err = curl_error($ch);
        curl_close($ch);
        if ($raw === false) {
            throw new RuntimeException('Traducere eșuată (curl): ' . $err);
        }
    } else {
        $ctx = stream_context_create(['http' => ['timeout' => 25]]);
        $raw = @file_get_contents($url, false, $ctx);
        if ($raw === false) {
            throw new RuntimeException('Traducere eșuată: nu pot contacta serviciul MyMemory.');
        }
    }

    $payload = json_decode($raw, true);
    $translated = is_array($payload)
        ? (string) ($payload['responseData']['translatedText'] ?? '')
        : '';
    if ($translated === '' || str_starts_with(strtoupper($translated), 'MYMEMORY WARNING')) {
        throw new RuntimeException('Răspuns invalid de la serviciul de traducere.');
    }

    return pcr_i18n_restore_placeholders($translated, $found);
}

/**
 * Ensure every language has all RO keys (fill from EN/RO), return pending map.
 *
 * @return array<string, list<string>>
 */
function pcr_i18n_sync_missing(): array
{
    $base = pcr_i18n_load(PCR_I18N_BASE);
    if (!$base) {
        throw new RuntimeException('Lipsește i18n/ro.json pe server. Rulează un deploy mai întâi.');
    }
    $pivot = pcr_i18n_load(PCR_I18N_PIVOT);
    $pending = [];

    foreach (PCR_I18N_LANGS as $lang) {
        if ($lang === PCR_I18N_BASE) {
            continue;
        }
        $data = pcr_i18n_load($lang);
        $changed = false;
        foreach ($base as $key => $roVal) {
            if (isset($data[$key]) && trim((string) $data[$key]) !== '') {
                continue;
            }
            $data[$key] = $pivot[$key] ?? $roVal;
            $pending[$lang][] = $key;
            $changed = true;
        }
        if ($changed || $lang === PCR_I18N_PIVOT) {
            pcr_i18n_save($lang, $data);
        }
    }

    return $pending;
}

/**
 * Translate pending keys (or all keys that still equal the English pivot for target langs).
 *
 * @param array<string, list<string>>|null $pending
 * @param list<string>|null $onlyLangs
 * @return array{translated: int, errors: list<string>}
 */
function pcr_i18n_translate_pending(?array $pending = null, ?array $onlyLangs = null): array
{
    @set_time_limit(300);
    $base = pcr_i18n_load(PCR_I18N_BASE);
    $pivot = pcr_i18n_load(PCR_I18N_PIVOT);
    if ($pending === null) {
        $pending = pcr_i18n_sync_missing();
    }

    $translated = 0;
    $errors = [];

    foreach ($pending as $lang => $keys) {
        if ($onlyLangs !== null && !in_array($lang, $onlyLangs, true)) {
            continue;
        }
        if ($lang === PCR_I18N_BASE) {
            continue;
        }
        $data = pcr_i18n_load($lang);
        foreach ($keys as $key) {
            if (!isset($base[$key])) {
                continue;
            }
            $sourceLang = isset($pivot[$key]) && trim((string) $pivot[$key]) !== ''
                ? PCR_I18N_PIVOT
                : PCR_I18N_BASE;
            $sourceText = $sourceLang === PCR_I18N_PIVOT
                ? (string) $pivot[$key]
                : (string) $base[$key];
            if ($lang === $sourceLang) {
                $data[$key] = $sourceText;
                $translated++;
                continue;
            }
            try {
                $data[$key] = pcr_i18n_translate_text($sourceText, $sourceLang, $lang);
                $translated++;
                usleep(350000);
            } catch (Throwable $e) {
                $errors[] = $lang . '.' . $key . ': ' . $e->getMessage();
            }
        }
        pcr_i18n_save($lang, $data);
    }

    return ['translated' => $translated, 'errors' => $errors];
}

/**
 * Add or update a UI string in RO (+ optional EN) and queue other languages.
 *
 * @return array{translated: int, errors: list<string>}
 */
function pcr_i18n_upsert_and_translate(string $key, string $ro, string $en = ''): array
{
    $key = trim($key);
    if ($key === '' || !preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $key)) {
        throw new RuntimeException('Cheia trebuie să fie de forma: locationTitle (fără spații).');
    }
    $ro = trim($ro);
    if ($ro === '') {
        throw new RuntimeException('Textul în română este obligatoriu.');
    }
    $en = trim($en) !== '' ? trim($en) : $ro;

    $base = pcr_i18n_load(PCR_I18N_BASE);
    $pivot = pcr_i18n_load(PCR_I18N_PIVOT);
    $base[$key] = $ro;
    $pivot[$key] = $en;
    pcr_i18n_save(PCR_I18N_BASE, $base);
    pcr_i18n_save(PCR_I18N_PIVOT, $pivot);

    $pending = [];
    foreach (PCR_I18N_LANGS as $lang) {
        if ($lang === PCR_I18N_BASE || $lang === PCR_I18N_PIVOT) {
            continue;
        }
        $pending[$lang] = [$key];
    }

    return pcr_i18n_translate_pending($pending);
}
