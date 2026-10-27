-- Poiana Coziei Retreat — admin / booking schema (MariaDB)

CREATE TABLE IF NOT EXISTS admins (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  username VARCHAR(64) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_admins_username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS accommodations (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  slug VARCHAR(64) NOT NULL,
  name_ro VARCHAR(160) NOT NULL,
  name_en VARCHAR(160) NOT NULL,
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
  guest_name VARCHAR(120) NOT NULL,
  email VARCHAR(180) NOT NULL,
  phone VARCHAR(40) NULL,
  check_in DATE NOT NULL,
  check_out DATE NOT NULL,
  guests INT UNSIGNED NOT NULL DEFAULT 2,
  message TEXT NULL,
  status ENUM('pending','confirmed','rejected','cancelled') NOT NULL DEFAULT 'pending',
  admin_note TEXT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_req_status (status, created_at),
  KEY idx_req_acc (accommodation_id),
  CONSTRAINT fk_req_acc FOREIGN KEY (accommodation_id) REFERENCES accommodations (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
