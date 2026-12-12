CREATE DATABASE IF NOT EXISTS geo_sigap CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE geo_sigap;

CREATE TABLE IF NOT EXISTS api_cache (
  cache_key VARCHAR(160) PRIMARY KEY,
  payload LONGTEXT NOT NULL,
  fetched_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS population_zones (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  zone_code VARCHAR(40) NOT NULL UNIQUE,
  zone_category VARCHAR(30) NOT NULL DEFAULT 'dekat_gunung',
  kecamatan VARCHAR(100) NOT NULL,
  desa VARCHAR(100) NOT NULL,
  kab_kota VARCHAR(100) NOT NULL,
  provinsi VARCHAR(80) NOT NULL,
  latitude DECIMAL(10,6) NOT NULL,
  longitude DECIMAL(10,6) NOT NULL,
  total_penduduk INT UNSIGNED NOT NULL DEFAULT 0,
  jumlah_kk INT UNSIGNED NOT NULL DEFAULT 0,
  kelompok_rentan INT UNSIGNED NOT NULL DEFAULT 0,
  titik_kumpul_resmi VARCHAR(160) NOT NULL,
  titik_kumpul_lat DECIMAL(10,6) NOT NULL,
  titik_kumpul_lng DECIMAL(10,6) NOT NULL,
  kapasitas_pengungsi INT UNSIGNED NOT NULL DEFAULT 1000,
  gunung_referensi VARCHAR(100) NOT NULL,
  jarak_gunung_km DECIMAL(7,1) NOT NULL DEFAULT 0.0,
  INDEX idx_pop_cat (zone_category),
  INDEX idx_pop_volcano (gunung_referensi)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS citizens_registry (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  zone_id INT UNSIGNED NOT NULL,
  nama_lengkap VARCHAR(120) NOT NULL,
  nik_masked VARCHAR(24) NULL,
  no_wa VARCHAR(25) NOT NULL,
  email VARCHAR(140) NULL,
  kategori_rentan VARCHAR(30) NOT NULL DEFAULT 'umum',
  is_verified_live TINYINT(1) NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_citizens_zone
    FOREIGN KEY (zone_id) REFERENCES population_zones(id) ON DELETE CASCADE,
  INDEX idx_citizen_zone (zone_id),
  INDEX idx_citizen_live (is_verified_live, is_active),
  INDEX idx_citizen_wa (no_wa)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS alert_dispatch_logs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  event_ref VARCHAR(120) NOT NULL,
  hazard_type VARCHAR(40) NOT NULL DEFAULT 'volcano',
  citizen_id BIGINT UNSIGNED NULL,
  zone_id INT UNSIGNED NULL,
  delivery_mode VARCHAR(40) NOT NULL DEFAULT 'alert_darurat',
  channel VARCHAR(30) NOT NULL,
  target_contact VARCHAR(140) NOT NULL,
  message_preview TEXT NOT NULL,
  delivery_status VARCHAR(40) NOT NULL DEFAULT 'simulated',
  error_message VARCHAR(255) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_dispatch_created (created_at),
  INDEX idx_dispatch_mode (delivery_mode)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS sar_beacons (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  beacon_uid VARCHAR(80) NOT NULL UNIQUE,
  source_platform VARCHAR(30) NOT NULL DEFAULT 'android_apk',
  user_label VARCHAR(120) NOT NULL DEFAULT 'Warga GEO-SIGAP',
  device_info VARCHAR(140) NULL,
  event_id VARCHAR(120) NULL,
  event_title VARCHAR(180) NOT NULL,
  hazard_type VARCHAR(40) NOT NULL DEFAULT 'volcano',
  last_lat DECIMAL(10,7) NOT NULL,
  last_lng DECIMAL(10,7) NOT NULL,
  location_label VARCHAR(200) NULL,
  accuracy_m INT NULL,
  battery_pct INT NULL,
  schedule_mode VARCHAR(30) NOT NULL DEFAULT 'standard_13m',
  alarm_phase TINYINT UNSIGNED NOT NULL DEFAULT 1,
  status VARCHAR(30) NOT NULL DEFAULT 'monitoring',
  notes VARCHAR(255) NULL,
  triggered_at DATETIME NOT NULL,
  last_heartbeat_at DATETIME NOT NULL,
  escalated_at DATETIME NULL,
  dismissed_at DATETIME NULL,
  INDEX idx_sar_status (status),
  INDEX idx_sar_triggered (triggered_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS victim_confirmations (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  beacon_uid VARCHAR(80) NULL,
  reporter_name VARCHAR(120) NOT NULL,
  phone VARCHAR(30) NULL,
  email VARCHAR(140) NULL,
  condition_status VARCHAR(30) NOT NULL DEFAULT 'selamat',
  injured_count INT NOT NULL DEFAULT 0,
  casualty_count INT NOT NULL DEFAULT 0,
  latitude DECIMAL(10,7) NOT NULL,
  longitude DECIMAL(10,7) NOT NULL,
  location_label VARCHAR(200) NULL,
  notes TEXT NULL,
  event_level TINYINT UNSIGNED NOT NULL DEFAULT 3,
  event_title VARCHAR(180) NULL,
  source_platform VARCHAR(30) NOT NULL DEFAULT 'web_client',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_vc_status (condition_status),
  INDEX idx_vc_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


CREATE TABLE IF NOT EXISTS users (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(255) NOT NULL,
  email VARCHAR(255) NOT NULL UNIQUE,
  role VARCHAR(40) NOT NULL DEFAULT 'operator_bpbd',
  phone VARCHAR(30) NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  last_login_at DATETIME NULL,
  email_verified_at TIMESTAMP NULL,
  password VARCHAR(255) NOT NULL,
  remember_token VARCHAR(100) NULL,
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS api_usage_logs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  method VARCHAR(10) NOT NULL,
  endpoint VARCHAR(180) NOT NULL,
  query_string VARCHAR(255) NULL,
  status_code SMALLINT UNSIGNED NOT NULL DEFAULT 200,
  duration_ms INT UNSIGNED NOT NULL DEFAULT 0,
  ip_address VARCHAR(45) NULL,
  source_type VARCHAR(30) NOT NULL DEFAULT 'web_browser',
  user_agent VARCHAR(255) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_api_endpoint (endpoint),
  INDEX idx_api_status (status_code),
  INDEX idx_api_source (source_type),
  INDEX idx_api_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
