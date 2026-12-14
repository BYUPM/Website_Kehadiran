-- ============================================================================
-- Sistem Absensi Siswa PKL (Mobile-First PWA Look-Alike)
-- Database: db_absensi_pkl
-- Engine: MySQL 8.0+ / MariaDB 10.4+ (InnoDB, utf8mb4)
-- ============================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE DATABASE IF NOT EXISTS `db_absensi_pkl`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `db_absensi_pkl`;

-- ----------------------------------------------------------------------------
-- 1. Tabel Kelas
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `activity_logs`;
DROP TABLE IF EXISTS `auth_role_logs`;
DROP TABLE IF EXISTS `leave_requests`;
DROP TABLE IF EXISTS `attendances`;
DROP TABLE IF EXISTS `attendance_sessions`;
DROP TABLE IF EXISTS `teacher_classes`;
DROP TABLE IF EXISTS `user_roles`;
DROP TABLE IF EXISTS `users`;
DROP TABLE IF EXISTS `classes`;

CREATE TABLE `classes` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `code` VARCHAR(20) NOT NULL,
  `name` VARCHAR(100) NOT NULL,
  `department` VARCHAR(100) NOT NULL,
  `academic_year` VARCHAR(20) NOT NULL DEFAULT '2026/2027',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_classes_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2. Tabel Pengguna (Users)
-- ----------------------------------------------------------------------------
CREATE TABLE `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nis_nip` VARCHAR(30) NOT NULL,
  `full_name` VARCHAR(120) NOT NULL,
  `username` VARCHAR(60) NOT NULL,
  `email` VARCHAR(120) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `phone` VARCHAR(25) DEFAULT NULL,
  `class_id` INT UNSIGNED DEFAULT NULL,
  `default_role` ENUM('murid','guru','admin') NOT NULL DEFAULT 'murid',
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `last_login_at` DATETIME(3) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_username` (`username`),
  UNIQUE KEY `uq_users_email` (`email`),
  UNIQUE KEY `uq_users_nis_nip` (`nis_nip`),
  KEY `idx_users_class_id` (`class_id`),
  CONSTRAINT `fk_users_class` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. Tabel Multi-Role Pengguna
-- ----------------------------------------------------------------------------
CREATE TABLE `user_roles` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `role` ENUM('murid','guru','admin') NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_user_role` (`user_id`, `role`),
  CONSTRAINT `fk_user_roles_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 4. Tabel Relasi Guru & Kelas Binaan
-- ----------------------------------------------------------------------------
CREATE TABLE `teacher_classes` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `teacher_id` INT UNSIGNED NOT NULL,
  `class_id` INT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_teacher_class` (`teacher_id`, `class_id`),
  KEY `idx_tc_class` (`class_id`),
  CONSTRAINT `fk_tc_teacher` FOREIGN KEY (`teacher_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_tc_class` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 5. Tabel Sesi Absensi Guru (Pembukaan Sesi + Selfie Mengajar & Foto Kelas)
-- ----------------------------------------------------------------------------
CREATE TABLE `attendance_sessions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `teacher_id` INT UNSIGNED NOT NULL,
  `class_id` INT UNSIGNED NOT NULL,
  `session_date` DATE NOT NULL,
  `title` VARCHAR(150) NOT NULL,
  `teacher_selfie_path` VARCHAR(255) NOT NULL,
  `class_doc_photo_path` VARCHAR(255) DEFAULT NULL,
  `latitude` DECIMAL(10,7) DEFAULT NULL,
  `longitude` DECIMAL(10,7) DEFAULT NULL,
  `notes` TEXT DEFAULT NULL,
  `status` ENUM('open','closed') NOT NULL DEFAULT 'open',
  `opened_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  `closed_at` DATETIME(3) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_sessions_teacher_date` (`teacher_id`, `session_date`),
  KEY `idx_sessions_class_date` (`class_id`, `session_date`),
  CONSTRAINT `fk_sessions_teacher` FOREIGN KEY (`teacher_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_sessions_class` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 6. Tabel Absensi Harian Siswa (Selfie Check-In/Out + Koordinat GPS)
-- ----------------------------------------------------------------------------
CREATE TABLE `attendances` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `class_id` INT UNSIGNED NOT NULL,
  `session_id` BIGINT UNSIGNED DEFAULT NULL,
  `attendance_date` DATE NOT NULL,
  `check_in_time` DATETIME(3) DEFAULT NULL,
  `check_out_time` DATETIME(3) DEFAULT NULL,
  `check_in_photo_path` VARCHAR(255) DEFAULT NULL,
  `check_out_photo_path` VARCHAR(255) DEFAULT NULL,
  `check_in_lat` DECIMAL(10,7) DEFAULT NULL,
  `check_in_lng` DECIMAL(10,7) DEFAULT NULL,
  `check_out_lat` DECIMAL(10,7) DEFAULT NULL,
  `check_out_lng` DECIMAL(10,7) DEFAULT NULL,
  `status` ENUM('hadir','telat','izin','sakit','alpha') NOT NULL DEFAULT 'hadir',
  `notes` TEXT DEFAULT NULL,
  `created_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  `updated_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_attendance_user_date` (`user_id`, `attendance_date`),
  KEY `idx_att_class_date` (`class_id`, `attendance_date`),
  KEY `idx_att_session` (`session_id`),
  CONSTRAINT `fk_att_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_att_class` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_att_session` FOREIGN KEY (`session_id`) REFERENCES `attendance_sessions` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 7. Tabel Pengajuan Izin & Lampiran Surat
-- ----------------------------------------------------------------------------
CREATE TABLE `leave_requests` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `class_id` INT UNSIGNED NOT NULL,
  `leave_type` ENUM('izin','sakit','dispen') NOT NULL DEFAULT 'izin',
  `start_date` DATE NOT NULL,
  `end_date` DATE NOT NULL,
  `reason` TEXT NOT NULL,
  `attachment_path` VARCHAR(255) NOT NULL,
  `status` ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `reviewed_by` INT UNSIGNED DEFAULT NULL,
  `reviewed_at` DATETIME(3) DEFAULT NULL,
  `review_note` TEXT DEFAULT NULL,
  `created_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  `updated_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  PRIMARY KEY (`id`),
  KEY `idx_leave_user` (`user_id`),
  KEY `idx_leave_class_status` (`class_id`, `status`),
  KEY `idx_leave_reviewer` (`reviewed_by`),
  CONSTRAINT `fk_leave_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_leave_class` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_leave_reviewer` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 8. Tabel Log Sesi Login, Gagal Login, Logout & Perpindahan Role
-- ----------------------------------------------------------------------------
CREATE TABLE `auth_role_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED DEFAULT NULL,
  `username_attempted` VARCHAR(100) NOT NULL,
  `event_type` ENUM('login_success','login_failed','logout','role_switch') NOT NULL,
  `role_before` VARCHAR(20) DEFAULT NULL,
  `role_after` VARCHAR(20) DEFAULT NULL,
  `ip_address` VARCHAR(45) NOT NULL,
  `user_agent` TEXT NOT NULL,
  `device_summary` VARCHAR(120) NOT NULL,
  `created_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  PRIMARY KEY (`id`),
  KEY `idx_arl_event_time` (`event_type`, `created_at`),
  KEY `idx_arl_user` (`user_id`),
  CONSTRAINT `fk_arl_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 9. Tabel Log Aktivitas Harian (CREATE, UPDATE, DELETE, UPLOAD_FOTO)
-- ----------------------------------------------------------------------------
CREATE TABLE `activity_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED DEFAULT NULL,
  `active_role` VARCHAR(20) NOT NULL,
  `action_type` ENUM('CREATE','UPDATE','DELETE','UPLOAD_FOTO') NOT NULL,
  `module` VARCHAR(50) NOT NULL,
  `target_table` VARCHAR(60) DEFAULT NULL,
  `target_id` BIGINT UNSIGNED DEFAULT NULL,
  `description` TEXT NOT NULL,
  `meta_json` JSON DEFAULT NULL,
  `ip_address` VARCHAR(45) NOT NULL,
  `user_agent` TEXT NOT NULL,
  `created_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  PRIMARY KEY (`id`),
  KEY `idx_act_action_time` (`action_type`, `created_at`),
  KEY `idx_act_user` (`user_id`),
  CONSTRAINT `fk_act_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- DATA DUMMY REALISTIS
-- Password default:
--   admin123 -> akun 'admin' (multi-role: admin, guru, murid)
--   guru123  -> akun 'budi.santoso' (multi-role: guru, murid) & 'siti.rahma' (guru, admin)
--   murid123 -> akun 'andi.pratama', 'nadia.putri', 'rizky.fauzan', 'dewi.lestari' (murid)
-- ============================================================================

INSERT INTO `classes` (`id`, `code`, `name`, `department`, `academic_year`) VALUES
(1, 'XII-RPL-1', 'XII Rekayasa Perangkat Lunak 1', 'Rekayasa Perangkat Lunak', '2026/2027'),
(2, 'XII-RPL-2', 'XII Rekayasa Perangkat Lunak 2', 'Rekayasa Perangkat Lunak', '2026/2027'),
(3, 'XII-TKJ-1', 'XII Teknik Komputer & Jaringan 1', 'Teknik Komputer & Jaringan', '2026/2027');

INSERT INTO `users` (`id`, `nis_nip`, `full_name`, `username`, `email`, `password_hash`, `phone`, `class_id`, `default_role`, `is_active`, `last_login_at`) VALUES
(1, 'ADM-001', 'Raka Mahendra, S.Kom', 'admin', 'admin@smkpkl.sch.id', '$2y$10$RB/LH6fCv45i1SMX4.M9x.EXoAct3sP7llFJw5GyBoNvUeQBuF/Ba', '081234560001', 1, 'admin', 1, NOW(3) - INTERVAL 15 MINUTE),
(2, '198704122015031002', 'Budi Santoso, S.Pd', 'budi.santoso', 'budi.santoso@smkpkl.sch.id', '$2y$10$xRZNwVJU4x8K32gHgsgtgus5cv2TP3uORt.xtaD20TPm1rghMFICi', '081234560002', 1, 'guru', 1, NOW(3) - INTERVAL 1 HOUR),
(3, '199008212018022004', 'Siti Rahmawati, M.Kom', 'siti.rahma', 'siti.rahma@smkpkl.sch.id', '$2y$10$xRZNwVJU4x8K32gHgsgtgus5cv2TP3uORt.xtaD20TPm1rghMFICi', '081234560003', 2, 'guru', 1, NOW(3) - INTERVAL 2 HOUR),
(4, '24251001', 'Andi Pratama', 'andi.pratama', 'andi.pratama@siswa.smkpkl.sch.id', '$2y$10$tmxXVckjbhhKcfVXtPfXfue/NK7JJgOiBOp8kj5q7NOCbPjS2sqdq', '085611223301', 1, 'murid', 1, NOW(3) - INTERVAL 3 HOUR),
(5, '24251002', 'Nadia Putri Azzahra', 'nadia.putri', 'nadia.putri@siswa.smkpkl.sch.id', '$2y$10$tmxXVckjbhhKcfVXtPfXfue/NK7JJgOiBOp8kj5q7NOCbPjS2sqdq', '085611223302', 1, 'murid', 1, NOW(3) - INTERVAL 4 HOUR),
(6, '24251003', 'Rizky Fauzan Hakim', 'rizky.fauzan', 'rizky.fauzan@siswa.smkpkl.sch.id', '$2y$10$tmxXVckjbhhKcfVXtPfXfue/NK7JJgOiBOp8kj5q7NOCbPjS2sqdq', '085611223303', 2, 'murid', 1, NOW(3) - INTERVAL 1 DAY),
(7, '24251004', 'Dewi Lestari', 'dewi.lestari', 'dewi.lestari@siswa.smkpkl.sch.id', '$2y$10$tmxXVckjbhhKcfVXtPfXfue/NK7JJgOiBOp8kj5q7NOCbPjS2sqdq', '085611223304', 3, 'murid', 1, NOW(3) - INTERVAL 1 DAY);

-- Multi-role assignments (admin punya semua 3 role untuk uji Dynamic Role-Switcher!)
INSERT INTO `user_roles` (`user_id`, `role`) VALUES
(1, 'admin'),
(1, 'guru'),
(1, 'murid'),
(2, 'guru'),
(2, 'murid'),
(3, 'guru'),
(3, 'admin'),
(4, 'murid'),
(5, 'murid'),
(6, 'murid'),
(7, 'murid');

-- Guru Binaan Kelas
INSERT INTO `teacher_classes` (`teacher_id`, `class_id`) VALUES
(1, 1),
(1, 2),
(2, 1),
(2, 3),
(3, 2);

-- Sesi Absensi Guru
INSERT INTO `attendance_sessions` (`id`, `teacher_id`, `class_id`, `session_date`, `title`, `teacher_selfie_path`, `class_doc_photo_path`, `latitude`, `longitude`, `notes`, `status`, `opened_at`) VALUES
(1, 2, 1, CURDATE(), 'Monitoring PKL Pagi - XII RPL 1', 'uploads/sessions/demo_guru_selfie.svg', 'uploads/sessions/demo_kelas_doc.svg', -6.2087634, 106.8455990, 'Sesi pembukaan PKL hari ini di Lab RPL 1 & mitra industri.', 'open', CONCAT(CURDATE(), ' 07:15:00.000')),
(2, 3, 2, DATE_SUB(CURDATE(), INTERVAL 1 DAY), 'Monitoring PKL Harian - XII RPL 2', 'uploads/sessions/demo_guru_selfie.svg', 'uploads/sessions/demo_kelas_doc.svg', -6.2115440, 106.8451720, 'Semua siswa hadir tepat waktu di tempat PKL masing-masing.', 'closed', CONCAT(DATE_SUB(CURDATE(), INTERVAL 1 DAY), ' 07:30:00.000'));

-- Data Absensi Siswa
INSERT INTO `attendances` (`id`, `user_id`, `class_id`, `session_id`, `attendance_date`, `check_in_time`, `check_out_time`, `check_in_photo_path`, `check_out_photo_path`, `check_in_lat`, `check_in_lng`, `check_out_lat`, `check_out_lng`, `status`, `notes`) VALUES
(1, 4, 1, 1, CURDATE(), CONCAT(CURDATE(), ' 07:42:18.120'), NULL, 'uploads/attendance/demo_selfie_andi.svg', NULL, -6.2088100, 106.8456200, NULL, NULL, 'hadir', 'Check-in PKL di PT Teknologi Nusantara'),
(2, 5, 1, 1, CURDATE(), CONCAT(CURDATE(), ' 08:12:45.410'), NULL, 'uploads/attendance/demo_selfie_nadia.svg', NULL, -6.2091200, 106.8460100, NULL, NULL, 'telat', 'Terlambat 12 menit karena kendala transportasi'),
(3, 4, 1, NULL, DATE_SUB(CURDATE(), INTERVAL 1 DAY), CONCAT(DATE_SUB(CURDATE(), INTERVAL 1 DAY), ' 07:35:05.000'), CONCAT(DATE_SUB(CURDATE(), INTERVAL 1 DAY), ' 16:05:19.000'), 'uploads/attendance/demo_selfie_andi.svg', 'uploads/attendance/demo_selfie_andi_out.svg', -6.2088100, 106.8456200, -6.2088120, 106.8456210, 'hadir', 'Hadir penuh sesuai jam PKL'),
(4, 6, 2, 2, DATE_SUB(CURDATE(), INTERVAL 1 DAY), CONCAT(DATE_SUB(CURDATE(), INTERVAL 1 DAY), ' 07:48:22.000'), CONCAT(DATE_SUB(CURDATE(), INTERVAL 1 DAY), ' 16:12:00.000'), 'uploads/attendance/demo_selfie_nadia.svg', 'uploads/attendance/demo_selfie_andi_out.svg', -6.2115000, 106.8451000, -6.2115100, 106.8451100, 'hadir', 'Selesai tugas harian modul API');

-- Data Pengajuan Izin & Surat Lampiran
INSERT INTO `leave_requests` (`id`, `user_id`, `class_id`, `leave_type`, `start_date`, `end_date`, `reason`, `attachment_path`, `status`, `reviewed_by`, `reviewed_at`, `review_note`) VALUES
(1, 5, 1, 'sakit', DATE_ADD(CURDATE(), INTERVAL 1 DAY), DATE_ADD(CURDATE(), INTERVAL 1 DAY), 'Kontrol kesehatan lanjutan ke klinik, surat dokter terlampir.', 'uploads/leave/demo_surat_dokter.svg', 'pending', NULL, NULL, NULL),
(2, 6, 2, 'izin', DATE_SUB(CURDATE(), INTERVAL 2 DAY), DATE_SUB(CURDATE(), INTERVAL 2 DAY), 'Mengurus administrasi kartu pelajar dan berkas PKL di sekolah.', 'uploads/leave/demo_surat_izin.svg', 'approved', 3, CONCAT(DATE_SUB(CURDATE(), INTERVAL 2 DAY), ' 08:20:00.000'), 'Disetujui, harap serahkan salinan berkas ke pembimbing.');

-- Log Sesi Login & Perpindahan Role
INSERT INTO `auth_role_logs` (`user_id`, `username_attempted`, `event_type`, `role_before`, `role_after`, `ip_address`, `user_agent`, `device_summary`, `created_at`) VALUES
(4, 'andi.pratama', 'login_success', NULL, 'murid', '192.168.1.24', 'Mozilla/5.0 (Linux; Android 14; Pixel 8) AppleWebKit/537.36 Chrome/126.0 Mobile Safari/537.36', 'Android Mobile • Chrome', NOW(3) - INTERVAL 3 HOUR),
(2, 'budi.santoso', 'login_success', NULL, 'guru', '192.168.1.18', 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_5 like Mac OS X) AppleWebKit/605.1.15 Safari/604.1', 'iPhone iOS • Safari', NOW(3) - INTERVAL 1 HOUR),
(1, 'admin', 'login_success', NULL, 'admin', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/126.0.0.0 Safari/537.36', 'Windows Desktop • Chrome', NOW(3) - INTERVAL 40 MINUTE),
(1, 'admin', 'role_switch', 'admin', 'guru', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/126.0.0.0 Safari/537.36', 'Windows Desktop • Chrome', NOW(3) - INTERVAL 32 MINUTE),
(1, 'admin', 'role_switch', 'guru', 'admin', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/126.0.0.0 Safari/537.36', 'Windows Desktop • Chrome', NOW(3) - INTERVAL 25 MINUTE),
(NULL, 'hacker_test', 'login_failed', NULL, NULL, '192.168.1.99', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Firefox/128.0', 'Windows Desktop • Firefox', NOW(3) - INTERVAL 12 MINUTE);

-- Log Aktivitas Harian
INSERT INTO `activity_logs` (`user_id`, `active_role`, `action_type`, `module`, `target_table`, `target_id`, `description`, `meta_json`, `ip_address`, `user_agent`, `created_at`) VALUES
(2, 'guru', 'UPLOAD_FOTO', 'sesi_kelas', 'attendance_sessions', 1, 'Guru mengunggah foto selfie mengajar & dokumentasi kelas XII RPL 1.', '{"session_id": 1, "class_code": "XII-RPL-1"}', '192.168.1.18', 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_5)', NOW(3) - INTERVAL 55 MINUTE),
(2, 'guru', 'CREATE', 'sesi_kelas', 'attendance_sessions', 1, 'Membuka sesi absensi: Monitoring PKL Pagi - XII RPL 1.', '{"class_id": 1}', '192.168.1.18', 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_5)', NOW(3) - INTERVAL 55 MINUTE),
(4, 'murid', 'UPLOAD_FOTO', 'absensi', 'attendances', 1, 'Andi Pratama mengunggah foto selfie Check-In via kamera WebRTC.', '{"lat": -6.20881, "lng": 106.84562}', '192.168.1.24', 'Mozilla/5.0 (Linux; Android 14; Pixel 8)', NOW(3) - INTERVAL 45 MINUTE),
(4, 'murid', 'CREATE', 'absensi', 'attendances', 1, 'Andi Pratama melakukan Check-In PKL (Status: hadir).', '{"status": "hadir"}', '192.168.1.24', 'Mozilla/5.0 (Linux; Android 14; Pixel 8)', NOW(3) - INTERVAL 45 MINUTE),
(5, 'murid', 'UPLOAD_FOTO', 'izin', 'leave_requests', 1, 'Nadia Putri Azzahra mengunggah lampiran surat keterangan sakit.', '{"leave_type": "sakit"}', '192.168.1.31', 'Mozilla/5.0 (Linux; Android 13)', NOW(3) - INTERVAL 20 MINUTE),
(3, 'guru', 'UPDATE', 'izin', 'leave_requests', 2, 'Siti Rahmawati menyetujui (approved) pengajuan izin Rizky Fauzan Hakim.', '{"status": "approved"}', '192.168.1.19', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)', NOW(3) - INTERVAL 10 MINUTE);

SET FOREIGN_KEY_CHECKS = 1;
