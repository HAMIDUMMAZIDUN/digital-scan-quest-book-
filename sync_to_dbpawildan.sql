-- ============================================================
--  SCRIPT SINKRONISASI SCHEMA: dbundanganujikom → dbpawildan
--  Aman dijalankan: tidak menghapus data yang sudah ada.
--  Hanya MENAMBAHKAN tabel / kolom yang belum ada.
--  Jalankan di phpMyAdmin → pilih database: dbpawildan → tab SQL
-- ============================================================

SET FOREIGN_KEY_CHECKS = 0;

-- -------------------------------------------------------
-- 1. TABEL: cache
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS `cache` (
  `key` varchar(255) NOT NULL,
  `value` mediumtext NOT NULL,
  `expiration` int(11) NOT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------
-- 2. TABEL: cache_locks
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS `cache_locks` (
  `key` varchar(255) NOT NULL,
  `owner` varchar(255) NOT NULL,
  `expiration` int(11) NOT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------
-- 3. TABEL: failed_jobs
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS `failed_jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) NOT NULL,
  `connection` text NOT NULL,
  `queue` text NOT NULL,
  `payload` longtext NOT NULL,
  `exception` longtext NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------
-- 4. TABEL: jobs
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS `jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `attempts` tinyint(3) unsigned NOT NULL,
  `reserved_at` int(10) unsigned DEFAULT NULL,
  `available_at` int(10) unsigned NOT NULL,
  `created_at` int(10) unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------
-- 5. TABEL: job_batches
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS `job_batches` (
  `id` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `total_jobs` int(11) NOT NULL,
  `pending_jobs` int(11) NOT NULL,
  `failed_jobs` int(11) NOT NULL,
  `failed_job_ids` longtext NOT NULL,
  `options` mediumtext DEFAULT NULL,
  `cancelled_at` int(11) DEFAULT NULL,
  `created_at` int(11) NOT NULL,
  `finished_at` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------
-- 6. TABEL: password_reset_tokens
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS `password_reset_tokens` (
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------
-- 7. TABEL: sessions
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS `sessions` (
  `id` varchar(255) NOT NULL,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `payload` longtext NOT NULL,
  `last_activity` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------
-- 8. TABEL: migrations
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS `migrations` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) NOT NULL,
  `batch` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------
-- 9. TABEL: users — buat jika belum ada, lalu tambah kolom baru
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','user') NOT NULL DEFAULT 'user',
  `invitation_link` varchar(255) DEFAULT NULL,
  `event_date` varchar(255) DEFAULT NULL,
  `event_location` varchar(255) DEFAULT NULL,
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tambah kolom yang mungkin belum ada di tabel users yang sudah ada
ALTER TABLE `users`
  ADD COLUMN IF NOT EXISTS `role` enum('admin','user') NOT NULL DEFAULT 'user' AFTER `password`,
  ADD COLUMN IF NOT EXISTS `invitation_link` varchar(255) DEFAULT NULL AFTER `role`,
  ADD COLUMN IF NOT EXISTS `event_date` varchar(255) DEFAULT NULL AFTER `invitation_link`,
  ADD COLUMN IF NOT EXISTS `event_location` varchar(255) DEFAULT NULL AFTER `event_date`;

-- -------------------------------------------------------
-- 10. TABEL: guests — buat jika belum ada, lalu tambah kolom baru
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS `guests` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `name` varchar(255) NOT NULL,
  `pax` int(11) NOT NULL DEFAULT 1,
  `pax_online` int(11) NOT NULL DEFAULT 0,
  `pax_physical` int(11) NOT NULL DEFAULT 0,
  `actual_pax` int(11) NOT NULL DEFAULT 0,
  `souvenir_pax` int(11) NOT NULL DEFAULT 0,
  `is_online_invited` tinyint(1) NOT NULL DEFAULT 0,
  `is_physical_invited` tinyint(1) NOT NULL DEFAULT 0,
  `server_number` int(11) DEFAULT NULL,
  `photo_path` varchar(255) DEFAULT NULL,
  `check_in_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `guests_user_id_foreign` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tambah kolom yang mungkin belum ada di tabel guests yang sudah ada
ALTER TABLE `guests`
  ADD COLUMN IF NOT EXISTS `user_id` bigint(20) unsigned DEFAULT NULL AFTER `id`,
  ADD COLUMN IF NOT EXISTS `pax_online` int(11) NOT NULL DEFAULT 0 AFTER `pax`,
  ADD COLUMN IF NOT EXISTS `pax_physical` int(11) NOT NULL DEFAULT 0 AFTER `pax_online`,
  ADD COLUMN IF NOT EXISTS `actual_pax` int(11) NOT NULL DEFAULT 0 AFTER `pax_physical`,
  ADD COLUMN IF NOT EXISTS `souvenir_pax` int(11) NOT NULL DEFAULT 0 AFTER `actual_pax`,
  ADD COLUMN IF NOT EXISTS `is_online_invited` tinyint(1) NOT NULL DEFAULT 0 AFTER `souvenir_pax`,
  ADD COLUMN IF NOT EXISTS `is_physical_invited` tinyint(1) NOT NULL DEFAULT 0 AFTER `is_online_invited`,
  ADD COLUMN IF NOT EXISTS `server_number` int(11) DEFAULT NULL AFTER `is_physical_invited`,
  ADD COLUMN IF NOT EXISTS `photo_path` varchar(255) DEFAULT NULL AFTER `server_number`,
  ADD COLUMN IF NOT EXISTS `check_in_at` timestamp NULL DEFAULT NULL AFTER `photo_path`;

-- Tambah foreign key jika belum ada (aman, akan error jika sudah ada — bisa diabaikan)
ALTER TABLE `guests`
  ADD CONSTRAINT `guests_user_id_foreign`
  FOREIGN KEY IF NOT EXISTS (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

-- -------------------------------------------------------
-- 11. TABEL: guest_logs — buat jika belum ada
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS `guest_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `guest_id` bigint(20) unsigned NOT NULL,
  `pax` int(11) NOT NULL,
  `activity` varchar(255) NOT NULL DEFAULT 'attendance',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `guest_logs_guest_id_foreign` (`guest_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tambah kolom activity jika belum ada
ALTER TABLE `guest_logs`
  ADD COLUMN IF NOT EXISTS `activity` varchar(255) NOT NULL DEFAULT 'attendance' AFTER `pax`;

-- Tambah foreign key jika belum ada
ALTER TABLE `guest_logs`
  ADD CONSTRAINT `guest_logs_guest_id_foreign`
  FOREIGN KEY IF NOT EXISTS (`guest_id`) REFERENCES `guests` (`id`) ON DELETE CASCADE;

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================
--  SELESAI. Semua data yang sudah ada di dbpawildan AMAN.
-- ============================================================
