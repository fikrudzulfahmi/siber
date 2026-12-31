-- ============================================================================
-- SIBER — SQL UNTUK SERVER: Tabel Penerima WA Pejabat
-- Menyimpan daftar nomor WhatsApp pejabat untuk menerima notifikasi:
--   1. Rekap Keterlambatan Harian (public/cron_jobs/rekap_terlambat.php)
--   2. Pengajuan Perizinan Guru/Pegawai (app/controllers/IzinGuruController.php)
--
-- CARA PAKAI (pilih salah satu):
--   A. phpMyAdmin : pilih database -> menu "Import" -> pilih file ini -> Go
--   B. Tab "SQL"  : buka file ini, copy seluruh isinya, tempel, lalu Go
--   C. CLI/SSH    : mysql -u USER -p NAMA_DATABASE < wa_penerima_pejabat.sql
--
-- Aman dijalankan berulang kali (IF NOT EXISTS & INSERT IGNORE).
-- ============================================================================

-- ---------------------------------------------------------------------------
-- 1. TABEL UTAMA
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `wa_penerima_pejabat` (
  `id`               INT(11)      NOT NULL AUTO_INCREMENT,
  `nama`             VARCHAR(100) NOT NULL     COMMENT 'Nama pejabat penerima notifikasi WA',
  `jabatan`          VARCHAR(100) DEFAULT NULL COMMENT 'Jabatan/keterangan (opsional)',
  `no_wa`            VARCHAR(25)  NOT NULL     COMMENT 'Nomor WA format 628xxxxxxxxxx',
  `terima_terlambat` TINYINT(1)   NOT NULL DEFAULT 1 COMMENT '1 = terima rekap terlambat, 0 = tidak',
  `terima_perizinan` TINYINT(1)   NOT NULL DEFAULT 1 COMMENT '1 = terima notif pengajuan izin guru, 0 = tidak',
  `aktif`            TINYINT(1)   NOT NULL DEFAULT 1 COMMENT '1 = aktif, 0 = nonaktif',
  `created_at`       TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`       TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_no_wa` (`no_wa`),
  KEY `idx_aktif_fitur` (`aktif`, `terima_terlambat`, `terima_perizinan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------------------------------------------------------------------------
-- 2. DATA AWAL (migrasi dari nomor hardcode di config.php & rekap_terlambat.php)
-- ---------------------------------------------------------------------------
INSERT IGNORE INTO `wa_penerima_pejabat`
  (`nama`, `jabatan`, `no_wa`, `terima_terlambat`, `terima_perizinan`, `aktif`)
VALUES
  ('Pejabat 1', NULL, '6285790900076', 1, 1, 1),
  ('Pejabat 2', NULL, '6285645810609', 1, 1, 1),
  ('Pejabat 3', NULL, '6285815543137', 1, 1, 1),
  ('Pejabat 4', NULL, '6285735119674', 1, 1, 1),
  ('Pejabat 5', NULL, '6282139315007', 1, 1, 1);

-- ---------------------------------------------------------------------------
-- 3. VERIFIKASI — pastikan tabel & data awal sudah terbentuk
-- ---------------------------------------------------------------------------
SELECT `id`, `nama`, `jabatan`, `no_wa`, `terima_terlambat`, `terima_perizinan`, `aktif`
FROM `wa_penerima_pejabat`
ORDER BY `id` ASC;
