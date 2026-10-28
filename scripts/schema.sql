-- Poiana Coziei Retreat — admin / booking schema (MariaDB)

CREATE TABLE IF NOT EXISTS admins (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  username VARCHAR(64) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  name VARCHAR(120) NOT NULL DEFAULT '',
  email VARCHAR(180) NULL,
  phone VARCHAR(40) NULL,
  notes TEXT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_admins_username (username),
  UNIQUE KEY uq_admins_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS accommodations (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  slug VARCHAR(64) NOT NULL,
  name_ro VARCHAR(160) NOT NULL,
  name_en VARCHAR(160) NOT NULL,
  lead_ro TEXT NULL,
  lead_en TEXT NULL,
  body_ro TEXT NULL,
  body_en TEXT NULL,
  features_ro TEXT NULL,
  features_en TEXT NULL,
  about_title_ro VARCHAR(160) NOT NULL DEFAULT '',
  about_title_en VARCHAR(160) NOT NULL DEFAULT '',
  sort_order INT NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (id),
  UNIQUE KEY uq_accommodations_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS prices (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  accommodation_id INT UNSIGNED NOT NULL,
  label_ro VARCHAR(120) NOT NULL DEFAULT 'Tarif standard',
  label_en VARCHAR(120) NOT NULL DEFAULT 'Standard rate',
  price_per_night DECIMAL(10,2) NOT NULL,
  currency CHAR(3) NOT NULL DEFAULT 'RON',
  min_nights INT UNSIGNED NOT NULL DEFAULT 1,
  valid_from DATE NULL,
  valid_to DATE NULL,
  notes TEXT NULL,
  is_offer TINYINT(1) NOT NULL DEFAULT 0,
  compare_at_price DECIMAL(10,2) NULL,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_prices_acc (accommodation_id),
  CONSTRAINT fk_prices_acc FOREIGN KEY (accommodation_id) REFERENCES accommodations (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cabin_photos (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS calendar_blocks (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  accommodation_id INT UNSIGNED NOT NULL,
  start_date DATE NOT NULL,
  end_date DATE NOT NULL,
  status ENUM('blocked','booked','hold') NOT NULL DEFAULT 'blocked',
  note VARCHAR(255) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_cal_acc_dates (accommodation_id, start_date, end_date),
  CONSTRAINT fk_cal_acc FOREIGN KEY (accommodation_id) REFERENCES accommodations (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS reservation_requests (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  accommodation_id INT UNSIGNED NULL,
  booking_scope ENUM('single','complex') NOT NULL DEFAULT 'single',
  guest_name VARCHAR(120) NOT NULL,
  email VARCHAR(180) NOT NULL,
  phone VARCHAR(40) NULL,
  check_in DATE NOT NULL,
  check_out DATE NOT NULL,
  guests INT UNSIGNED NOT NULL DEFAULT 2,
  message TEXT NULL,
  status ENUM('pending','confirmed','rejected','cancelled') NOT NULL DEFAULT 'pending',
  admin_note TEXT NULL,
  decided_by INT UNSIGNED NULL,
  decided_at TIMESTAMP NULL DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_req_status (status, created_at),
  KEY idx_req_acc (accommodation_id),
  KEY idx_req_decided_by (decided_by),
  CONSTRAINT fk_req_acc FOREIGN KEY (accommodation_id) REFERENCES accommodations (id) ON DELETE SET NULL,
  CONSTRAINT fk_req_decided_by FOREIGN KEY (decided_by) REFERENCES admins (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS activities (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  slug VARCHAR(80) NOT NULL,
  name_ro VARCHAR(160) NOT NULL,
  name_en VARCHAR(160) NOT NULL DEFAULT '',
  description_ro TEXT NULL,
  description_en TEXT NULL,
  price DECIMAL(10,2) NOT NULL DEFAULT 0,
  currency CHAR(3) NOT NULL DEFAULT 'RON',
  unit ENUM('per_booking','per_person','per_night') NOT NULL DEFAULT 'per_booking',
  sort_order INT NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_activity_slug (slug),
  KEY idx_activities_active (is_active, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS reservation_activities (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  reservation_id INT UNSIGNED NOT NULL,
  activity_id INT UNSIGNED NULL,
  label_ro VARCHAR(160) NOT NULL DEFAULT '',
  label_en VARCHAR(160) NOT NULL DEFAULT '',
  unit ENUM('per_booking','per_person','per_night') NOT NULL DEFAULT 'per_booking',
  quantity INT UNSIGNED NOT NULL DEFAULT 1,
  unit_price DECIMAL(10,2) NOT NULL DEFAULT 0,
  line_total DECIMAL(10,2) NOT NULL DEFAULT 0,
  currency CHAR(3) NOT NULL DEFAULT 'RON',
  PRIMARY KEY (id),
  KEY idx_res_act_res (reservation_id),
  CONSTRAINT fk_res_act_res FOREIGN KEY (reservation_id) REFERENCES reservation_requests (id) ON DELETE CASCADE,
  CONSTRAINT fk_res_act_act FOREIGN KEY (activity_id) REFERENCES activities (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS email_templates (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  template_key VARCHAR(64) NOT NULL,
  lang CHAR(5) NOT NULL,
  subject VARCHAR(255) NOT NULL,
  body MEDIUMTEXT NOT NULL,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_email_tpl (template_key, lang)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
