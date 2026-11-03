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
    if (!pcr_column_exists($db, 'prices', 'rate_kind')) {
        $db->query(
            "ALTER TABLE prices
             ADD COLUMN rate_kind ENUM('standard','weekday','weekend') NOT NULL DEFAULT 'standard'
             AFTER currency"
        );
        // Backfill from existing Romanian labels
        $db->query(
            "UPDATE prices
             SET rate_kind = 'weekday'
             WHERE is_offer = 0
               AND (label_ro LIKE 'Tarif săptămână%' OR label_en LIKE 'Weekday%')"
        );
        $db->query(
            "UPDATE prices
             SET rate_kind = 'weekend'
             WHERE is_offer = 0
               AND (label_ro LIKE 'Tarif weekend%' OR label_en LIKE 'Weekend%')"
        );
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

    $db->query(
        "CREATE TABLE IF NOT EXISTS activities (
          id INT UNSIGNED NOT NULL AUTO_INCREMENT,
          slug VARCHAR(80) NOT NULL,
          name_ro VARCHAR(160) NOT NULL,
          name_en VARCHAR(160) NOT NULL DEFAULT '',
          description_ro TEXT NULL,
          description_en TEXT NULL,
          price DECIMAL(10,2) NOT NULL DEFAULT 0,
          currency CHAR(3) NOT NULL DEFAULT 'RON',
          unit ENUM('per_booking','per_person','per_night','per_hour','on_request') NOT NULL DEFAULT 'per_booking',
          sort_order INT NOT NULL DEFAULT 0,
          is_active TINYINT(1) NOT NULL DEFAULT 1,
          created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
          updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
          PRIMARY KEY (id),
          UNIQUE KEY uq_activity_slug (slug),
          KEY idx_activities_active (is_active, sort_order)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    pcr_ensure_activity_units($db);

    $db->query(
        "CREATE TABLE IF NOT EXISTS reservation_activities (
          id INT UNSIGNED NOT NULL AUTO_INCREMENT,
          reservation_id INT UNSIGNED NOT NULL,
          activity_id INT UNSIGNED NULL,
          label_ro VARCHAR(160) NOT NULL DEFAULT '',
          label_en VARCHAR(160) NOT NULL DEFAULT '',
          unit ENUM('per_booking','per_person','per_night','per_hour','on_request') NOT NULL DEFAULT 'per_booking',
          quantity INT UNSIGNED NOT NULL DEFAULT 1,
          unit_price DECIMAL(10,2) NOT NULL DEFAULT 0,
          line_total DECIMAL(10,2) NOT NULL DEFAULT 0,
          currency CHAR(3) NOT NULL DEFAULT 'RON',
          PRIMARY KEY (id),
          KEY idx_res_act_res (reservation_id),
          CONSTRAINT fk_res_act_res FOREIGN KEY (reservation_id) REFERENCES reservation_requests (id) ON DELETE CASCADE,
          CONSTRAINT fk_res_act_act FOREIGN KEY (activity_id) REFERENCES activities (id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    $db->query(
        "CREATE TABLE IF NOT EXISTS email_templates (
          id INT UNSIGNED NOT NULL AUTO_INCREMENT,
          template_key VARCHAR(64) NOT NULL,
          lang CHAR(5) NOT NULL,
          subject VARCHAR(255) NOT NULL,
          body MEDIUMTEXT NOT NULL,
          updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
          PRIMARY KEY (id),
          UNIQUE KEY uq_email_tpl (template_key, lang)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    pcr_seed_activities($db);
    pcr_sync_activity_catalog($db);
    pcr_seed_email_templates($db);

    require_once __DIR__ . '/settings.php';
    pcr_ensure_site_settings($db);

    if (pcr_table_exists($db, 'admins')) {
        if (!pcr_column_exists($db, 'admins', 'name')) {
            $db->query(
                "ALTER TABLE admins
                 ADD COLUMN name VARCHAR(120) NOT NULL DEFAULT '' AFTER username"
            );
        }
        if (!pcr_column_exists($db, 'admins', 'email')) {
            $db->query(
                'ALTER TABLE admins
                 ADD COLUMN email VARCHAR(180) NULL AFTER name'
            );
            // Unique allows multiple NULLs
            @$db->query('ALTER TABLE admins ADD UNIQUE KEY uq_admins_email (email)');
        }
        if (!pcr_column_exists($db, 'admins', 'phone')) {
            $db->query(
                'ALTER TABLE admins
                 ADD COLUMN phone VARCHAR(40) NULL AFTER email'
            );
        }
        if (!pcr_column_exists($db, 'admins', 'notes')) {
            $db->query(
                'ALTER TABLE admins
                 ADD COLUMN notes TEXT NULL AFTER phone'
            );
        }
        if (!pcr_column_exists($db, 'admins', 'is_active')) {
            $db->query(
                'ALTER TABLE admins
                 ADD COLUMN is_active TINYINT(1) NOT NULL DEFAULT 1 AFTER notes'
            );
        }
        if (!pcr_column_exists($db, 'admins', 'updated_at')) {
            $db->query(
                'ALTER TABLE admins
                 ADD COLUMN updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
                 ON UPDATE CURRENT_TIMESTAMP AFTER created_at'
            );
        }
    }

    if (pcr_table_exists($db, 'accommodations')) {
        $accCopyCols = [
            'lead_ro' => "ALTER TABLE accommodations ADD COLUMN lead_ro TEXT NULL AFTER name_en",
            'lead_en' => "ALTER TABLE accommodations ADD COLUMN lead_en TEXT NULL AFTER lead_ro",
            'body_ro' => "ALTER TABLE accommodations ADD COLUMN body_ro TEXT NULL AFTER lead_en",
            'body_en' => "ALTER TABLE accommodations ADD COLUMN body_en TEXT NULL AFTER body_ro",
            'features_ro' => "ALTER TABLE accommodations ADD COLUMN features_ro TEXT NULL AFTER body_en",
            'features_en' => "ALTER TABLE accommodations ADD COLUMN features_en TEXT NULL AFTER features_ro",
            'about_title_ro' => "ALTER TABLE accommodations ADD COLUMN about_title_ro VARCHAR(160) NOT NULL DEFAULT '' AFTER features_en",
            'about_title_en' => "ALTER TABLE accommodations ADD COLUMN about_title_en VARCHAR(160) NOT NULL DEFAULT '' AFTER about_title_ro",
        ];
        foreach ($accCopyCols as $col => $sql) {
            if (!pcr_column_exists($db, 'accommodations', $col)) {
                $db->query($sql);
            }
        }
    }

    if (pcr_table_exists($db, 'reservation_requests')) {
        if (!pcr_column_exists($db, 'reservation_requests', 'action_token')) {
            $db->query(
                'ALTER TABLE reservation_requests
                 ADD COLUMN action_token CHAR(48) NULL AFTER admin_note,
                 ADD UNIQUE KEY uq_req_action_token (action_token)'
            );
        }
        if (!pcr_column_exists($db, 'reservation_requests', 'proposed_check_in')) {
            $db->query(
                'ALTER TABLE reservation_requests
                 ADD COLUMN proposed_check_in DATE NULL AFTER action_token,
                 ADD COLUMN proposed_check_out DATE NULL AFTER proposed_check_in,
                 ADD COLUMN proposed_price DECIMAL(10,2) NULL AFTER proposed_check_out,
                 ADD COLUMN proposed_currency CHAR(3) NULL AFTER proposed_price,
                 ADD COLUMN proposed_note TEXT NULL AFTER proposed_currency'
            );
        }
        if (!pcr_column_exists($db, 'reservation_requests', 'guest_lang')) {
            $db->query(
                "ALTER TABLE reservation_requests
                 ADD COLUMN guest_lang CHAR(5) NOT NULL DEFAULT 'ro' AFTER proposed_note"
            );
        }
        if (!pcr_column_exists($db, 'reservation_requests', 'booking_scope')) {
            $db->query(
                "ALTER TABLE reservation_requests
                 ADD COLUMN booking_scope ENUM('single','complex') NOT NULL DEFAULT 'single'
                 AFTER accommodation_id"
            );
        }
        if (!pcr_column_exists($db, 'reservation_requests', 'decided_by')) {
            $db->query(
                'ALTER TABLE reservation_requests
                 ADD COLUMN decided_by INT UNSIGNED NULL AFTER admin_note,
                 ADD COLUMN decided_at TIMESTAMP NULL DEFAULT NULL AFTER decided_by,
                 ADD KEY idx_req_decided_by (decided_by)'
            );
            // Best-effort FK (ignore if it fails on older MySQL)
            @$db->query(
                'ALTER TABLE reservation_requests
                 ADD CONSTRAINT fk_req_decided_by
                 FOREIGN KEY (decided_by) REFERENCES admins (id) ON DELETE SET NULL'
            );
        }
        // Expand status enum with "proposed"
        $db->query(
            "ALTER TABLE reservation_requests
             MODIFY COLUMN status ENUM('pending','confirmed','rejected','cancelled','proposed')
             NOT NULL DEFAULT 'pending'"
        );
    }
}

function pcr_activity_unit_enum_sql(): string
{
    return "ENUM('per_booking','per_person','per_night','per_hour','on_request') NOT NULL DEFAULT 'per_booking'";
}

function pcr_ensure_activity_units(mysqli $db): void
{
    if (!pcr_table_exists($db, 'activities')) {
        return;
    }
    $enum = pcr_activity_unit_enum_sql();
    $db->query("ALTER TABLE activities MODIFY COLUMN unit {$enum}");
    if (pcr_table_exists($db, 'reservation_activities')) {
        $db->query("ALTER TABLE reservation_activities MODIFY COLUMN unit {$enum}");
    }
}

/**
 * Keep known catalog rows aligned with client pricing rules (idempotent).
 */
function pcr_sync_activity_catalog(mysqli $db): void
{
    if (!pcr_table_exists($db, 'activities')) {
        return;
    }
    pcr_ensure_activity_units($db);

    $catalog = [
        [
            'slug' => 'atv',
            'name_ro' => 'Tur ATV',
            'name_en' => 'ATV tour',
            'description_ro' => 'Tururi ATV pe crestele din jurul Poienii, doar însoțite de ghid (nu se închiriază individual) — 250 lei / oră.',
            'description_en' => 'Guided ATV tours on the ridges around Poiana only — not rented individually — 250 RON / hour.',
            'price' => 250.00,
            'unit' => 'per_hour',
            'sort_order' => 10,
        ],
        [
            'slug' => 'gastronomie',
            'name_ro' => 'Masă / gastronomie',
            'name_en' => 'Dining / gastronomy',
            'description_ro' => 'Bifați dacă doriți opțiunea de masă — vă trimitem prețurile și meniul când luăm legătura.',
            'description_en' => 'Tick if you want the dining option — we send prices and the menu when we contact you.',
            'price' => 0.00,
            'unit' => 'on_request',
            'sort_order' => 20,
        ],
        [
            'slug' => 'zona-relaxare',
            'name_ro' => 'Centru Spa (jacuzzi)',
            'name_en' => 'Spa centre (jacuzzi)',
            'description_ro' => 'Aero jacuzzi, hidromasaj, aromaterapie și salină — 100 lei / persoană pe ședință, pe bază de programare, doar pentru oaspeții cazați. La sejururi de 4+ nopți: o singură ședință inclusă (nu pe toată durata sejurului).',
            'description_en' => 'Aero jacuzzi, hydromassage, aromatherapy and salt room — 100 RON / person per session, by appointment, guests only. On 4+ night stays: one session included (not for the whole stay).',
            'price' => 100.00,
            'unit' => 'per_person',
            'sort_order' => 30,
        ],
    ];

    $stmt = $db->prepare(
        'UPDATE activities
         SET name_ro = ?, name_en = ?, description_ro = ?, description_en = ?,
             price = ?, currency = \'RON\', unit = ?, sort_order = ?, is_active = 1
         WHERE slug = ?'
    );
    foreach ($catalog as $row) {
        $price = $row['price'];
        $sort = $row['sort_order'];
        $stmt->bind_param(
            'ssssdsis',
            $row['name_ro'],
            $row['name_en'],
            $row['description_ro'],
            $row['description_en'],
            $price,
            $row['unit'],
            $sort,
            $row['slug']
        );
        $stmt->execute();
    }
    $stmt->close();
}

function pcr_seed_activities(mysqli $db): void
{
    $count = $db->query('SELECT COUNT(*) AS c FROM activities');
    $row = $count ? $count->fetch_assoc() : null;
    if ($row && (int) $row['c'] > 0) {
        return;
    }

    $seeds = [
        ['atv', 'Tur ATV', 'ATV tour', 'Tururi ATV pe crestele din jurul Poienii, doar însoțite de ghid (nu se închiriază individual) — 250 lei / oră.', 'Guided ATV tours on the ridges around Poiana only — not rented individually — 250 RON / hour.', 250.00, 'per_hour', 10],
        ['gastronomie', 'Masă / gastronomie', 'Dining / gastronomy', 'Bifați dacă doriți opțiunea de masă — vă trimitem prețurile și meniul când luăm legătura.', 'Tick if you want the dining option — we send prices and the menu when we contact you.', 0.00, 'on_request', 20],
        ['zona-relaxare', 'Centru Spa (jacuzzi)', 'Spa centre (jacuzzi)', 'Aero jacuzzi, hidromasaj, aromaterapie și salină — 100 lei / persoană pe ședință, pe bază de programare, doar pentru oaspeții cazați. La sejururi de 4+ nopți: o singură ședință inclusă (nu pe toată durata sejurului).', 'Aero jacuzzi, hydromassage, aromatherapy and salt room — 100 RON / person per session, by appointment, guests only. On 4+ night stays: one session included (not for the whole stay).', 100.00, 'per_person', 30],
    ];

    $stmt = $db->prepare(
        'INSERT INTO activities (slug, name_ro, name_en, description_ro, description_en, price, currency, unit, sort_order, is_active)
         VALUES (?, ?, ?, ?, ?, ?, \'RON\', ?, ?, 1)'
    );
    foreach ($seeds as $seed) {
        [$slug, $ro, $en, $dro, $den, $price, $unit, $sort] = $seed;
        $stmt->bind_param('sssssdsi', $slug, $ro, $en, $dro, $den, $price, $unit, $sort);
        $stmt->execute();
    }
    $stmt->close();
}

function pcr_seed_email_templates(mysqli $db): void
{
    require_once __DIR__ . '/mail.php';
    $keys = [
        'reservation_guest',
        'reservation_admin',
        'reservation_guest_accepted',
        'reservation_guest_rejected',
        'reservation_guest_proposed',
    ];
    $langs = ['ro', 'en'];
    $stmt = $db->prepare(
        'INSERT IGNORE INTO email_templates (template_key, lang, subject, body) VALUES (?, ?, ?, ?)'
    );
    foreach ($keys as $key) {
        foreach ($langs as $lang) {
            $tpl = pcr_default_email_template($key, $lang);
            $subject = $tpl['subject'];
            $body = $tpl['body'];
            $stmt->bind_param('ssss', $key, $lang, $subject, $body);
            $stmt->execute();
        }
    }
    $stmt->close();

    // Upgrade older templates that predate new placeholders
    $upgrades = [
        'reservation_admin' => '{{link_accept}}',
        'reservation_guest_accepted' => '{{link_google_calendar}}',
    ];
    foreach ($upgrades as $key => $needle) {
        foreach ($langs as $lang) {
            $safeKey = $db->real_escape_string($key);
            $safeLang = $db->real_escape_string($lang);
            $res = $db->query(
                "SELECT id, body FROM email_templates
                 WHERE template_key = '{$safeKey}' AND lang = '{$safeLang}' LIMIT 1"
            );
            $row = $res ? $res->fetch_assoc() : null;
            if ($row && !str_contains((string) $row['body'], $needle)) {
                $tpl = pcr_default_email_template($key, $lang);
                $upd = $db->prepare(
                    'UPDATE email_templates SET subject = ?, body = ? WHERE id = ?'
                );
                $id = (int) $row['id'];
                $subject = $tpl['subject'];
                $body = $tpl['body'];
                $upd->bind_param('ssi', $subject, $body, $id);
                $upd->execute();
                $upd->close();
            }
        }
    }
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
