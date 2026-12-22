-- Pengingat bulanan per template memo: tiap user mengatur sendiri tanggal mulai & sampai.
-- Hanya menambah 1 tabel baru; tabel yang sudah ada tidak diubah.
CREATE TABLE IF NOT EXISTS `memo_template_reminders` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `template_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `day_from` tinyint unsigned NOT NULL COMMENT 'tanggal 1-31',
  `day_until` tinyint unsigned NOT NULL COMMENT 'tanggal 1-31; lebih kecil dari day_from = bulan berikutnya',
  `done_for` date DEFAULT NULL COMMENT 'tanggal mulai periode yang sudah selesai',
  `last_emailed_on` date DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `memo_template_reminders_unique` (`template_id`, `user_id`),
  KEY `memo_template_reminders_user_index` (`user_id`),
  CONSTRAINT `memo_template_reminders_template_foreign` FOREIGN KEY (`template_id`) REFERENCES `memo_templates` (`id`) ON DELETE CASCADE,
  CONSTRAINT `memo_template_reminders_user_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
