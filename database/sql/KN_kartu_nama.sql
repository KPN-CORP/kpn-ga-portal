-- Modul Kartu Nama (KN). SUDAH dijalankan ke DB produksi 28-12-2026, jangan dijalankan lagi.
-- Hanya menambah tabel, kolom berdefault 0, dan satu menu dashboard. Data lama tidak diubah.

ALTER TABLE tb_access_dash
  ADD COLUMN `KN_dash` TINYINT(1) NOT NULL DEFAULT 0;

ALTER TABLE tb_access_menu
  ADD COLUMN `KN_user` TINYINT(1) NOT NULL DEFAULT 0,
  ADD COLUMN `KN_admin` TINYINT(1) NOT NULL DEFAULT 0,
  ADD COLUMN `KN_superadmin` TINYINT(1) NOT NULL DEFAULT 0;

-- BU yang dipegang admin dan BU tempat pemohon boleh mengajukan
CREATE TABLE `KN_akses_bu` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `bisnis_unit_id` INT NOT NULL,
  `peran` ENUM('pemohon','admin') NOT NULL,
  `created_by` BIGINT UNSIGNED NULL,
  `created_at` TIMESTAMP NULL,
  `updated_at` TIMESTAMP NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `KN_akses_unik` (`user_id`,`bisnis_unit_id`,`peran`),
  KEY `KN_akses_bu_peran` (`bisnis_unit_id`,`peran`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `KN_draf` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `bisnis_unit_id` INT NOT NULL,
  `nama` VARCHAR(80) NOT NULL,
  `keterangan` VARCHAR(200) NULL,
  `status` ENUM('draf','aktif','nonaktif') NOT NULL DEFAULT 'draf',
  `lebar_mm` DECIMAL(5,1) NOT NULL DEFAULT 90.0,
  `tinggi_mm` DECIMAL(5,1) NOT NULL DEFAULT 55.0,
  `contoh_depan` VARCHAR(190) NULL,
  `contoh_belakang` VARCHAR(190) NULL,
  `kosong_depan` VARCHAR(190) NULL,
  `kosong_belakang` VARCHAR(190) NULL,
  `fields` JSON NULL,
  `versi` INT UNSIGNED NOT NULL DEFAULT 1,
  `created_by` BIGINT UNSIGNED NULL,
  `updated_by` BIGINT UNSIGNED NULL,
  `created_at` TIMESTAMP NULL,
  `updated_at` TIMESTAMP NULL,
  PRIMARY KEY (`id`),
  KEY `KN_draf_bu_status` (`bisnis_unit_id`,`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `KN_pengajuan` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `bisnis_unit_id` INT NOT NULL,
  `draf_id` INT UNSIGNED NOT NULL,
  `desain` JSON NOT NULL COMMENT 'salinan draf saat diajukan',
  `isi` JSON NOT NULL,
  `jumlah` INT UNSIGNED NOT NULL,
  `catatan` VARCHAR(500) NULL,
  `status` ENUM('menunggu_l1','menunggu_admin','revisi','ditolak','disetujui','dicetak','siap','selesai','batal') NOT NULL,
  `approver_id` BIGINT UNSIGNED NOT NULL COMMENT 'atasan L1',
  `alasan` VARCHAR(500) NULL COMMENT 'alasan revisi / tolak terakhir',
  `lokasi_ambil` VARCHAR(200) NULL,
  `status_at` TIMESTAMP NULL COMMENT 'kapan status terakhir berubah',
  `email_status` VARCHAR(20) NULL COMMENT 'status terakhir yang sudah diemail',
  `created_at` TIMESTAMP NULL,
  `updated_at` TIMESTAMP NULL,
  PRIMARY KEY (`id`),
  KEY `KN_pengajuan_user` (`user_id`),
  KEY `KN_pengajuan_bu_status` (`bisnis_unit_id`,`status`),
  KEY `KN_pengajuan_approver` (`approver_id`,`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `KN_riwayat` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `pengajuan_id` INT UNSIGNED NOT NULL,
  `user_id` BIGINT UNSIGNED NULL,
  `aksi` VARCHAR(60) NOT NULL,
  `catatan` VARCHAR(500) NULL,
  `created_at` TIMESTAMP NULL,
  PRIMARY KEY (`id`),
  KEY `KN_riwayat_pengajuan` (`pengajuan_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO tb_dashboard_menu (menu_key, type, field, title, url, route_name, color, icon, sort_order, is_active)
VALUES ('KN_kartunama', 'main', 'KN_dash', 'Kartu Nama', '', 'KN_beranda', '#0b6b57',
 'M3 7a2 2 0 012-2h14a2 2 0 012 2v10a2 2 0 01-2 2H5a2 2 0 01-2-2V7zM7 10h5M7 14h3M16 10h1M16 14h1', 33, 1);
