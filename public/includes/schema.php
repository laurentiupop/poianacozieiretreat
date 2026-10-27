<?php

declare(strict_types=1);

/**
 * Idempotent schema upgrades for offers + cabin photos.
 */
function pcr_ensure_schema(?mysqli $db = null): void
{
    $db = $db ?? pcr_db();

    if (!pcr_table_exists($db, 'prices')) {
        return;
    }

    if (!pcr_column_exists($db, 'prices', 'is_offer')) {
        $db->query('ALTER TABLE prices ADD COLUMN is_offer TINYINT(1) NOT NULL DEFAULT 0 AFTER notes');
    }
    if (!pcr_column_exists($db, 'prices', 'compare_at_price')) {
        $db->query('ALTER TABLE prices ADD COLUMN compare_at_price DECIMAL(10,2) NULL AFTER is_offer');
    }

    $db->query(
        "CREATE TABLE IF NOT EXISTS cabin_photos (
          id INT UNSIGNED NOT NULL AUTO_INCREMENT,
          accommodation_id INT UNSIGNED NOT NULL,
          filename VARCHAR(190) NOT NULL,
          category VARCHAR(40) NOT NULL DEFAULT 'extra',
          alt_ro VARCHAR(255) NOT NULL DEFAULT '',
          alt_en VARCHAR(255) NOT NULL DEFAULT '',
          sort_order INT NOT NULL DEFAULT 0,
          is_active TINYINT(1) NOT NULL DEFAULT 1,
          created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
          PRIMARY KEY (id),
          UNIQUE KEY uq_cabin_photo (accommodation_id, filename),
          KEY idx_cabin_photos_acc (accommodation_id, category, sort_order),
          CONSTRAINT fk_cabin_photos_acc FOREIGN KEY (accommodation_id) REFERENCES accommodations (id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
}

function pcr_table_exists(mysqli $db, string $table): bool
{
    $safe = $db->real_escape_string($table);
    $res = $db->query("SHOW TABLES LIKE '{$safe}'");
    return $res instanceof mysqli_result && $res->num_rows > 0;
}

function pcr_column_exists(mysqli $db, string $table, string $column): bool
{
    $safeTable = $db->real_escape_string($table);
    $safeCol = $db->real_escape_string($column);
    $res = $db->query("SHOW COLUMNS FROM `{$safeTable}` LIKE '{$safeCol}'");
    return $res instanceof mysqli_result && $res->num_rows > 0;
}

function pcr_media_root(): string
{
    return dirname(__DIR__) . '/media';
}

function pcr_cabin_media_dir(string $slug): string
{
    $slug = preg_replace('/[^a-z0-9\-]/', '', strtolower($slug)) ?: 'unknown';
    return pcr_media_root() . '/' . $slug;
}
