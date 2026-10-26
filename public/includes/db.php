<?php

declare(strict_types=1);

/**
 * Load DB settings and open a mysqli connection.
 *
 * Looks for config in this order:
 * 1. PCR_DB_CONFIG env path (PHP return-array file)
 * 2. config.db.php above the site (cPanel home / project root)
 * 3. Project root configDB key=value file (local)
 */
function pcr_load_db_config(): array
{
    $defaults = [
        'host' => 'localhost',
        'name' => '',
        'user' => '',
        'pass' => '',
        'charset' => 'utf8mb4',
        'socket' => '',
        'admin_user' => 'admin',
        'admin_pass' => '',
        'install_token' => '',
    ];

    $candidates = [];
    $envPath = getenv('PCR_DB_CONFIG');
    if (is_string($envPath) && $envPath !== '') {
        $candidates[] = $envPath;
    }

    // public_html/includes → home/config.db.php
    // public_html/test/includes → home/config.db.php (3 levels up)
    $candidates[] = dirname(__DIR__, 2) . '/config.db.php';
    $candidates[] = dirname(__DIR__, 3) . '/config.db.php';
    $candidates[] = dirname(__DIR__, 4) . '/config.db.php';
    $candidates[] = __DIR__ . '/config.db.php';

    foreach (array_unique($candidates) as $phpConfig) {
        if (!is_file($phpConfig)) {
            continue;
        }
        $loaded = require $phpConfig;
        if (is_array($loaded)) {
            return array_merge($defaults, $loaded);
        }
    }

    $iniCandidates = [
        dirname(__DIR__, 2) . '/configDB',
        dirname(__DIR__, 3) . '/configDB',
        dirname(__DIR__, 4) . '/configDB',
    ];
    foreach ($iniCandidates as $ini) {
        if (!is_file($ini)) {
            continue;
        }
        $parsed = [];
        foreach (file($ini, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
                continue;
            }
            [$key, $value] = explode('=', $line, 2);
            $parsed[trim($key)] = trim($value);
        }
        return array_merge($defaults, [
            'host' => $parsed['DB_HOST'] ?? $defaults['host'],
            'name' => $parsed['DB_NAME'] ?? '',
            'user' => $parsed['DB_USER'] ?? '',
            'pass' => $parsed['DB_PASS'] ?? '',
            'charset' => $parsed['DB_CHARSET'] ?? $defaults['charset'],
            'socket' => $parsed['DB_SOCKET'] ?? '',
            'admin_user' => $parsed['ADMIN_USER'] ?? $defaults['admin_user'],
            'admin_pass' => $parsed['ADMIN_PASS'] ?? '',
            'install_token' => $parsed['INSTALL_TOKEN'] ?? '',
        ]);
    }

    throw new RuntimeException('Database config not found. Create configDB or config.db.php.');
}

function pcr_db(): mysqli
{
    static $db = null;
    if ($db instanceof mysqli) {
        return $db;
    }

    $cfg = pcr_load_db_config();
    if ($cfg['name'] === '' || $cfg['user'] === '') {
        throw new RuntimeException('Database name/user missing in config.');
    }

    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

    if ($cfg['socket'] !== '') {
        $db = mysqli_connect(
            $cfg['host'],
            $cfg['user'],
            $cfg['pass'],
            $cfg['name'],
            null,
            $cfg['socket']
        );
    } else {
        $db = mysqli_connect($cfg['host'], $cfg['user'], $cfg['pass'], $cfg['name']);
    }

    if (!$db instanceof mysqli) {
        throw new RuntimeException('Could not connect to the database.');
    }

    $db->set_charset($cfg['charset'] ?: 'utf8mb4');
    return $db;
}
