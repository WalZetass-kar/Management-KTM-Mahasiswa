-- Database Schema untuk Management KTM Mahasiswa
-- Target: MySQL/MariaDB XAMPP, cPanel, dan shared hosting

CREATE DATABASE IF NOT EXISTS management_ktm_mahasiswa
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE management_ktm_mahasiswa;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE IF NOT EXISTS migrations (
  id INT NOT NULL AUTO_INCREMENT,
  name VARCHAR(255) NOT NULL,
  executed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_migrations_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS user_profiles (
  id VARCHAR(36) NOT NULL,
  username VARCHAR(100) NOT NULL,
  email VARCHAR(190) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('admin', 'super_admin') NOT NULL DEFAULT 'admin',
  photo_url TEXT NULL,
  last_sign_in_at TIMESTAMP NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_user_profiles_username (username),
  UNIQUE KEY uq_user_profiles_email (email),
  KEY idx_user_profiles_role (role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS jurusan (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_jurusan VARCHAR(20) NULL,
  kode_jurusan VARCHAR(20) NOT NULL,
  kode VARCHAR(50) NULL,
  nama VARCHAR(255) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_jurusan_kode_jurusan (kode_jurusan),
  UNIQUE KEY uq_jurusan_kode (kode),
  KEY idx_jurusan_id_jurusan (id_jurusan),
  UNIQUE KEY uq_jurusan_nama (nama)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS angkatan (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  tahun VARCHAR(10) NOT NULL,
  berlaku_sampai VARCHAR(10) NULL,
  nama_angkatan VARCHAR(100) NOT NULL,
  status ENUM('Aktif', 'Tidak Aktif') NOT NULL DEFAULT 'Aktif',
  keterangan TEXT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_angkatan_tahun (tahun),
  KEY idx_angkatan_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS mahasiswa (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  nim VARCHAR(50) NOT NULL,
  nama VARCHAR(255) NOT NULL,
  tempat_lahir VARCHAR(100) NULL,
  tanggal_lahir DATE NULL,
  jenis_kelamin ENUM('Laki-laki', 'Perempuan') NULL,
  agama VARCHAR(50) NULL,
  alamat TEXT NOT NULL,
  no_hp VARCHAR(20) NOT NULL,
  email VARCHAR(190) NULL,
  jurusan VARCHAR(255) NOT NULL,
  angkatan VARCHAR(10) NOT NULL,
  jurusan_id BIGINT UNSIGNED NULL,
  angkatan_id BIGINT UNSIGNED NULL,
  foto_url TEXT NULL,
  status ENUM('Aktif', 'Menunggu', 'Tidak Aktif', 'Cuti', 'Alumni') NOT NULL DEFAULT 'Menunggu',
  tahun_lulus VARCHAR(10) NULL,
  pekerjaan_saat_ini VARCHAR(255) NULL,
  perusahaan_saat_ini VARCHAR(255) NULL,
  lokasi_saat_ini VARCHAR(255) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_mahasiswa_nim (nim),
  KEY idx_mahasiswa_status (status),
  KEY idx_mahasiswa_jurusan_text (jurusan),
  KEY idx_mahasiswa_angkatan_text (angkatan),
  KEY idx_mahasiswa_jurusan_id (jurusan_id),
  KEY idx_mahasiswa_angkatan_id (angkatan_id),
  CONSTRAINT fk_mahasiswa_jurusan
    FOREIGN KEY (jurusan_id) REFERENCES jurusan(id)
    ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT fk_mahasiswa_angkatan
    FOREIGN KEY (angkatan_id) REFERENCES angkatan(id)
    ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ktm_settings (
  setting_key VARCHAR(80) NOT NULL,
  setting_value TEXT NOT NULL,
  setting_group VARCHAR(40) NOT NULL DEFAULT 'ktm',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (setting_key),
  KEY idx_ktm_settings_group (setting_group)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS sessions (
  id VARCHAR(255) NOT NULL,
  user_id VARCHAR(36) NOT NULL,
  expires_at TIMESTAMP NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_sessions_user_id (user_id),
  KEY idx_sessions_expires_at (expires_at),
  CONSTRAINT fk_sessions_user
    FOREIGN KEY (user_id) REFERENCES user_profiles(id)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS audit_logs (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id VARCHAR(36) NULL,
  action VARCHAR(50) NOT NULL,
  resource_type VARCHAR(100) NULL,
  resource_id VARCHAR(100) NULL,
  ip_address VARCHAR(45) NULL,
  user_agent TEXT NULL,
  details JSON NULL,
  status ENUM('success', 'failed') NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_audit_user_id (user_id),
  KEY idx_audit_action (action),
  KEY idx_audit_created_at (created_at),
  CONSTRAINT fk_audit_user
    FOREIGN KEY (user_id) REFERENCES user_profiles(id)
    ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

INSERT INTO user_profiles (id, username, email, password_hash, role) VALUES
  (
    '00000000-0000-4000-8000-000000000001',
    'admin',
    'admin@politeknik.ac.id',
    '$2y$12$AD93KT2V.JYFcRAV9872LOZvBuIsLtBpGdXNvMGubcSuhtB2RvRUG',
    'super_admin'
  )
ON DUPLICATE KEY UPDATE
  username = VALUES(username),
  role = VALUES(role);

INSERT INTO jurusan (id_jurusan, kode_jurusan, kode, nama) VALUES
  ('21', 'HM', 'HM', 'Hubungan Masyarakat'),
  ('22', 'MI', 'MI', 'Management Informatika'),
  ('23', 'KA', 'KA', 'Komputerisasi Akuntansi'),
  ('24', 'AB', 'AB', 'Administrasi Bisnis')
ON DUPLICATE KEY UPDATE
  id_jurusan = VALUES(id_jurusan),
  kode_jurusan = VALUES(kode_jurusan),
  kode = VALUES(kode),
  nama = VALUES(nama);

INSERT INTO angkatan (tahun, berlaku_sampai, nama_angkatan, status) VALUES
  ('2020', '2023', 'Angkatan 2020', 'Aktif'),
  ('2021', '2024', 'Angkatan 2021', 'Aktif'),
  ('2022', '2025', 'Angkatan 2022', 'Aktif'),
  ('2023', '2026', 'Angkatan 2023', 'Aktif'),
  ('2024', '2027', 'Angkatan 2024', 'Aktif'),
  ('2025', '2028', 'Angkatan 2025', 'Aktif'),
  ('2026', '2029', 'Angkatan 2026', 'Aktif')
ON DUPLICATE KEY UPDATE
  berlaku_sampai = VALUES(berlaku_sampai),
  nama_angkatan = VALUES(nama_angkatan),
  status = VALUES(status);

-- Query migrasi aman untuk database lama:
-- ALTER TABLE angkatan ADD COLUMN berlaku_sampai VARCHAR(10) NULL AFTER tahun;
-- ALTER TABLE jurusan ADD COLUMN id_jurusan VARCHAR(20) NULL AFTER id;
-- ALTER TABLE jurusan ADD COLUMN kode_jurusan VARCHAR(20) NULL AFTER id;
-- ALTER TABLE mahasiswa ADD COLUMN alamat TEXT NULL AFTER agama;

INSERT INTO ktm_settings (setting_key, setting_value, setting_group) VALUES
  ('campus_name', 'Politeknik LP3I Bandung Kampus Pekanbaru', 'ktm'),
  ('card_title', 'Student ID Card', 'ktm'),
  ('card_subtitle', 'Politeknik LP3I Bandung Kampus Pekanbaru', 'ktm'),
  ('footer_label', 'Berlaku sampai', 'ktm'),
  ('signature_city', 'Pekanbaru', 'ktm'),
  ('signature_role', 'Direktur', 'ktm'),
  ('back_title', 'Informasi Kartu', 'ktm'),
  ('back_instruction_1', 'Kartu ini milik mahasiswa Politeknik LP3I Pekanbaru dan apabila ditemukan, harap dikembalikan kepada LP3I Pekanbaru.', 'ktm'),
  ('back_instruction_2', 'Kartu ini tidak dapat dipindahtangankan.', 'ktm'),
  ('back_instruction_3', 'Penggunaan kartu ini diatur dan tunduk pada ketentuan yang berlaku di LP3I Pekanbaru.', 'ktm'),
  ('contact_line', 'Politeknik LP3I Pekanbaru', 'ktm'),
  ('address_line', 'Jl. Taman Sari No.11 Kel. Tangkerang Selatan, Kec. Bukit Raya, Pekanbaru', 'ktm'),
  ('instagram_url', 'https://instagram.com/lp3ipekanbaru', 'ktm'),
  ('facebook_url', '', 'ktm'),
  ('youtube_url', '', 'ktm'),
  ('tiktok_url', '', 'ktm'),
  ('back_background_url', '', 'ktm'),
  ('primary_color', '#00476f', 'ktm'),
  ('accent_color', '#f5b323', 'ktm')
ON DUPLICATE KEY UPDATE
  setting_value = VALUES(setting_value),
  setting_group = VALUES(setting_group);
