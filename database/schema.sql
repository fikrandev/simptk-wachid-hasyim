-- ============================================================================
-- SIMPTK YAYASAN WACHID HASYIM SURABAYA
-- Skema Database Lengkap (Tahap 1 s.d. Tahap 5)
-- Engine: InnoDB | Charset: utf8mb4_unicode_ci
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `simptk_ywh`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `simptk_ywh`;

SET FOREIGN_KEY_CHECKS = 0;

-- ----------------------------------------------------------------------------
-- 1. TABEL REFERENSI MASTER (8 TABEL)
-- ----------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `ref_pendidikan` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `nama` VARCHAR(50) NOT NULL UNIQUE,
  `urutan` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `ref_universitas` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `nama` VARCHAR(180) NOT NULL UNIQUE,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `ref_prodi` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `nama` VARCHAR(150) NOT NULL UNIQUE,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `ref_bidang_studi` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `nama` VARCHAR(150) NOT NULL UNIQUE,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `ref_status_kepegawaian` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `nama` VARCHAR(100) NOT NULL UNIQUE,
  `kode` VARCHAR(20) NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `ref_tupoksi` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `nama` VARCHAR(120) NOT NULL UNIQUE,
  `is_guru` TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1=Guru (Pensiun 60 th), 0=Selain Guru (Pensiun 58 th)',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `ref_jabatan` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `nama` VARCHAR(150) NOT NULL UNIQUE,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `ref_bank` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `nama` VARCHAR(100) NOT NULL UNIQUE,
  `kode_bank` VARCHAR(15) NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2. KOP SURAT (PERIODE TAHUN AWAL - TAHUN AKHIR)
-- ----------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `kop_surat` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `nama_kop` VARCHAR(150) NOT NULL,
  `tahun_awal` YEAR NOT NULL,
  `tahun_akhir` YEAR NOT NULL,
  `file_path` VARCHAR(255) NOT NULL,
  `keterangan` TEXT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_by` INT UNSIGNED NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_kop_tahun` (`tahun_awal`, `tahun_akhir`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. DATA SEKOLAH
-- ----------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `sekolah` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `npsn` VARCHAR(20) NOT NULL UNIQUE,
  `nss` VARCHAR(30) NULL,
  `nama_sekolah` VARCHAR(180) NOT NULL,
  `akreditasi` VARCHAR(20) NULL,
  `tgl_berlaku_akreditasi` DATE NULL,
  `no_ijin_operasional` VARCHAR(100) NULL,
  `tgl_berlaku_ijin_operasional` DATE NULL,
  `alamat` TEXT NULL,
  `no_telepon` VARCHAR(30) NULL,
  `kepala_sekolah_ptk_id` INT UNSIGNED NULL,
  `dokumen_akreditasi` VARCHAR(255) NULL,
  `dokumen_ijin_operasional` VARCHAR(255) NULL,
  `is_submitted` TINYINT(1) NOT NULL DEFAULT 0,
  `submitted_at` DATETIME NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_sekolah_nama` (`nama_sekolah`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 4. DATA PTK
-- ----------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `ptk` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `sekolah_id` INT UNSIGNED NOT NULL,
  `nik` VARCHAR(20) NOT NULL UNIQUE,
  `pegawai_id` VARCHAR(10) NULL COMMENT '4 digit nomor urut untuk NIY',
  `niy` VARCHAR(30) NULL UNIQUE COMMENT 'Auto jika masa kerja >= 1 tahun: YYYYMMDD+YYYYMM+4digitPegawaiID',
  `nama_ptk` VARCHAR(150) NOT NULL,
  `gelar_depan` VARCHAR(40) NULL,
  `gelar_belakang` VARCHAR(60) NULL,
  `tempat_lahir` VARCHAR(100) NULL,
  `tanggal_lahir` DATE NULL,
  `pendidikan_id` INT UNSIGNED NULL,
  `universitas_id` INT UNSIGNED NULL,
  `prodi_id` INT UNSIGNED NULL,
  `status_kepegawaian_id` INT UNSIGNED NULL,
  `tupoksi_id` INT UNSIGNED NULL,
  `bidang_studi_id` INT UNSIGNED NULL,
  `tmt` DATE NULL COMMENT 'Tanggal Mulai Tugas',
  `tmt_gty_pty` DATE NULL COMMENT 'Tanggal Mulai Tugas GTY/PTY',
  `tanggal_pensiun` DATE NULL COMMENT 'Auto: Guru 60 th, Selain Guru 58 th',
  `alamat_kk` TEXT NULL,
  `alamat_domisili` TEXT NULL,
  `bank_id` INT UNSIGNED NULL,
  `no_rekening` VARCHAR(50) NULL,
  `no_hp_aktif` VARCHAR(25) NULL,
  `no_hp_wa` VARCHAR(25) NULL,
  `email_belajar` VARCHAR(150) NULL,
  `email_pribadi` VARCHAR(150) NULL,
  `foto` VARCHAR(255) NULL,
  `status_ptk` ENUM('Aktif','Mengundurkan Diri','Pensiun','Pengaktifan Kembali') NOT NULL DEFAULT 'Aktif',
  `is_submitted` TINYINT(1) NOT NULL DEFAULT 0,
  `submitted_at` DATETIME NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_ptk_sekolah` (`sekolah_id`),
  INDEX `idx_ptk_status` (`status_ptk`),
  INDEX `idx_ptk_pensiun` (`tanggal_pensiun`),
  INDEX `idx_ptk_nama` (`nama_ptk`),
  CONSTRAINT `fk_ptk_sekolah` FOREIGN KEY (`sekolah_id`) REFERENCES `sekolah`(`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_ptk_pendidikan` FOREIGN KEY (`pendidikan_id`) REFERENCES `ref_pendidikan`(`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_ptk_univ` FOREIGN KEY (`universitas_id`) REFERENCES `ref_universitas`(`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_ptk_prodi` FOREIGN KEY (`prodi_id`) REFERENCES `ref_prodi`(`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_ptk_status_peg` FOREIGN KEY (`status_kepegawaian_id`) REFERENCES `ref_status_kepegawaian`(`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_ptk_tupoksi` FOREIGN KEY (`tupoksi_id`) REFERENCES `ref_tupoksi`(`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_ptk_bidang` FOREIGN KEY (`bidang_studi_id`) REFERENCES `ref_bidang_studi`(`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_ptk_bank` FOREIGN KEY (`bank_id`) REFERENCES `ref_bank`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 5. AKUN PENGGUNA (3 ROLE: ADMIN, KEPALA SEKOLAH, PTK)
-- ----------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `users` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(60) NOT NULL UNIQUE,
  `password_hash` VARCHAR(255) NOT NULL,
  `role` ENUM('admin','kepala_sekolah','ptk') NOT NULL DEFAULT 'ptk',
  `nama_lengkap` VARCHAR(150) NOT NULL,
  `ptk_id` INT UNSIGNED NULL,
  `sekolah_id` INT UNSIGNED NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `last_login` DATETIME NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_users_role` (`role`),
  INDEX `idx_users_sekolah` (`sekolah_id`),
  CONSTRAINT `fk_users_ptk` FOREIGN KEY (`ptk_id`) REFERENCES `ptk`(`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_users_sekolah` FOREIGN KEY (`sekolah_id`) REFERENCES `sekolah`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 6. PENGAJUAN PERUBAHAN DATA SEKOLAH & DATA PTK (TAHAP 2)
-- ----------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `pengajuan_perubahan_sekolah` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `sekolah_id` INT UNSIGNED NOT NULL,
  `diajukan_oleh` INT UNSIGNED NOT NULL,
  `data_sebelum` LONGTEXT NULL,
  `data_usulan` LONGTEXT NOT NULL,
  `alasan` TEXT NOT NULL,
  `status` ENUM('pending','disetujui','ditolak') NOT NULL DEFAULT 'pending',
  `catatan_admin` TEXT NULL,
  `diproses_oleh` INT UNSIGNED NULL,
  `diproses_at` DATETIME NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_pps_sekolah_status` (`sekolah_id`, `status`),
  CONSTRAINT `fk_pps_sekolah` FOREIGN KEY (`sekolah_id`) REFERENCES `sekolah`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_pps_user` FOREIGN KEY (`diajukan_oleh`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `pengajuan_perubahan_ptk` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `ptk_id` INT UNSIGNED NOT NULL,
  `diajukan_oleh` INT UNSIGNED NOT NULL,
  `data_sebelum` LONGTEXT NULL,
  `data_usulan` LONGTEXT NOT NULL,
  `alasan` TEXT NULL,
  `status` ENUM('pending','disetujui','ditolak') NOT NULL DEFAULT 'pending',
  `catatan_admin` TEXT NULL,
  `diproses_oleh` INT UNSIGNED NULL,
  `diproses_at` DATETIME NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_ppp_ptk_status` (`ptk_id`, `status`),
  CONSTRAINT `fk_ppp_ptk` FOREIGN KEY (`ptk_id`) REFERENCES `ptk`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_ppp_user` FOREIGN KEY (`diajukan_oleh`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 7. REGISTRASI PERIODIK (TAHAP 3)
-- ----------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `periode_registrasi` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `nama_periode` VARCHAR(120) NOT NULL,
  `tanggal_mulai` DATE NOT NULL,
  `tanggal_selesai` DATE NOT NULL,
  `format_registrasi` TEXT NULL,
  `pernyataan_json` LONGTEXT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 0,
  `created_by` INT UNSIGNED NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_periode_aktif` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `registrasi_ptk` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `periode_id` INT UNSIGNED NOT NULL,
  `ptk_id` INT UNSIGNED NOT NULL,
  `sekolah_id` INT UNSIGNED NOT NULL,
  `pernyataan_checked` TINYINT(1) NOT NULL DEFAULT 0,
  `status` ENUM('draft','submitted_ptk','approved_kepsek','rejected_kepsek','approved_admin','rejected_admin','sk_terbit') NOT NULL DEFAULT 'draft',
  `catatan_kepsek` TEXT NULL,
  `kepsek_draft_status` ENUM('approved','rejected') NULL,
  `kepsek_saved_at` DATETIME NULL,
  `catatan_admin` TEXT NULL,
  `submitted_ptk_at` DATETIME NULL,
  `approved_kepsek_at` DATETIME NULL,
  `approved_admin_at` DATETIME NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY `uniq_reg_periode_ptk` (`periode_id`, `ptk_id`),
  INDEX `idx_reg_sekolah_status` (`sekolah_id`, `status`),
  CONSTRAINT `fk_reg_periode` FOREIGN KEY (`periode_id`) REFERENCES `periode_registrasi`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_reg_ptk` FOREIGN KEY (`ptk_id`) REFERENCES `ptk`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_reg_sekolah` FOREIGN KEY (`sekolah_id`) REFERENCES `sekolah`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 8. PENERBITAN SK TUGAS (5 JENIS SK + PERBAIKAN - TAHAP 4)
-- ----------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `sk_tugas` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `jenis_sk` ENUM('periodik','sk_0_tahun','aktif_kembali','pensiun','struktural','perbaikan') NOT NULL,
  `periode_id` INT UNSIGNED NULL,
  `kop_surat_id` INT UNSIGNED NULL,
  `sekolah_id` INT UNSIGNED NOT NULL,
  `ptk_id` INT UNSIGNED NOT NULL,
  `registrasi_id` INT UNSIGNED NULL,
  `pengajuan_tambah_ptk_id` INT UNSIGNED NULL,
  `pengajuan_perbaikan_id` INT UNSIGNED NULL,
  `format_nomor` VARCHAR(120) NULL,
  `nomor_urut` INT UNSIGNED NULL,
  `nomor_sk` VARCHAR(150) NOT NULL,
  `jabatan_id` INT UNSIGNED NULL,
  `tmt_sk` DATE NULL,
  `tst_sk` DATE NULL,
  `keterangan` TEXT NULL,
  `status_ttd` ENUM('specimen','resmi') NOT NULL DEFAULT 'specimen',
  `generated_by` INT UNSIGNED NULL,
  `generated_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_sk_jenis_sekolah` (`jenis_sk`, `sekolah_id`),
  INDEX `idx_sk_ptk` (`ptk_id`),
  INDEX `idx_sk_periode` (`periode_id`),
  CONSTRAINT `fk_sk_periode` FOREIGN KEY (`periode_id`) REFERENCES `periode_registrasi`(`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_sk_kop` FOREIGN KEY (`kop_surat_id`) REFERENCES `kop_surat`(`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_sk_sekolah` FOREIGN KEY (`sekolah_id`) REFERENCES `sekolah`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_sk_ptk` FOREIGN KEY (`ptk_id`) REFERENCES `ptk`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_sk_jabatan` FOREIGN KEY (`jabatan_id`) REFERENCES `ref_jabatan`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 9. PENGAJUAN KHUSUS: TAMBAH PTK, DAPODIK, PERBAIKAN SK (TAHAP 5)
-- ----------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `pengajuan_tambah_ptk` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `sekolah_id` INT UNSIGNED NOT NULL,
  `diajukan_oleh` INT UNSIGNED NOT NULL,
  `data_ptk_json` LONGTEXT NOT NULL,
  `foto_path` VARCHAR(255) NULL,
  `surat_pengajuan_path` VARCHAR(255) NULL,
  `status` ENUM('draft','submitted','disetujui','ditolak') NOT NULL DEFAULT 'draft',
  `catatan_admin` TEXT NULL,
  `ptk_created_id` INT UNSIGNED NULL,
  `diproses_oleh` INT UNSIGNED NULL,
  `diproses_at` DATETIME NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_ptptk_sekolah_status` (`sekolah_id`, `status`),
  CONSTRAINT `fk_ptptk_sekolah` FOREIGN KEY (`sekolah_id`) REFERENCES `sekolah`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_ptptk_user` FOREIGN KEY (`diajukan_oleh`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `pengajuan_dapodik` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `sekolah_id` INT UNSIGNED NOT NULL,
  `diajukan_oleh` INT UNSIGNED NOT NULL,
  `ptk_id` INT UNSIGNED NULL,
  `data_verval_json` LONGTEXT NOT NULL,
  `surat_permohonan_path` VARCHAR(255) NULL,
  `skpbm_path` VARCHAR(255) NULL COMMENT 'Compress maksimal 1 MB',
  `status` ENUM('draft','submitted','diproses','selesai','ditolak') NOT NULL DEFAULT 'draft',
  `catatan_admin` TEXT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_dapodik_sekolah_status` (`sekolah_id`, `status`),
  CONSTRAINT `fk_dapodik_sekolah` FOREIGN KEY (`sekolah_id`) REFERENCES `sekolah`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_dapodik_user` FOREIGN KEY (`diajukan_oleh`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `pengajuan_perbaikan_sk` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `ptk_id` INT UNSIGNED NOT NULL,
  `sekolah_id` INT UNSIGNED NOT NULL,
  `sk_asal_id` INT UNSIGNED NULL,
  `alasan_perbaikan` TEXT NOT NULL,
  `file_sk_salah_path` VARCHAR(255) NULL COMMENT 'Maksimal 1 MB',
  `status` ENUM('submitted_ptk','approved_kepsek','rejected_kepsek','sk_terbit','rejected_admin') NOT NULL DEFAULT 'submitted_ptk',
  `catatan_kepsek` TEXT NULL,
  `catatan_admin` TEXT NULL,
  `tahun_kop_dipilih` YEAR NULL,
  `sk_baru_id` INT UNSIGNED NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_perbaikan_sekolah_status` (`sekolah_id`, `status`),
  CONSTRAINT `fk_perbaikan_ptk` FOREIGN KEY (`ptk_id`) REFERENCES `ptk`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_perbaikan_sekolah` FOREIGN KEY (`sekolah_id`) REFERENCES `sekolah`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 10. AUDIT LOG (KEAMANAN & TRACKING AKTIVITAS)
-- ----------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `audit_logs` (
  `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NULL,
  `action` VARCHAR(60) NOT NULL,
  `module` VARCHAR(60) NOT NULL,
  `detail` TEXT NULL,
  `ip_address` VARCHAR(45) NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_audit_module` (`module`, `created_at`),
  INDEX `idx_audit_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `app_settings` (
  `key_name` VARCHAR(60) NOT NULL PRIMARY KEY,
  `key_value` TEXT NULL,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================================
-- SEEDER DATA AWAL REFERENSI (SESUAI GUIDELINE HALAMAN 7 - 8)
-- ============================================================================

INSERT IGNORE INTO `ref_pendidikan` (`nama`, `urutan`) VALUES
  ('SMP', 1), ('SMA', 2), ('SMK', 3), ('DI', 4), ('DII', 5),
  ('DIII', 6), ('DIV', 7), ('S1', 8), ('S2', 9), ('S3', 10);

INSERT IGNORE INTO `ref_universitas` (`nama`) VALUES
  ('Universitas Negeri Surabaya'),
  ('Universitas Airlangga Surabaya');

INSERT IGNORE INTO `ref_prodi` (`nama`) VALUES
  ('Pendidikan Bahasa Indonesia');

INSERT IGNORE INTO `ref_bidang_studi` (`nama`) VALUES
  ('Pendidikan Agama Islam dan Budipekerti (PAIDB)'),
  ('PKN'),
  ('Bahasa Indonesia'),
  ('Bahasa Inggris'),
  ('Produktif DKV');

INSERT IGNORE INTO `ref_status_kepegawaian` (`nama`, `kode`) VALUES
  ('Guru Honor Sekolah (GTT)', 'GTT'),
  ('Guru Tetap Yayasan (GTY)', 'GTY'),
  ('Pegawai Honor Sekolah (PTT)', 'PTT'),
  ('Pegawai Tetap Yayasan (PTY)', 'PTY');

INSERT IGNORE INTO `ref_tupoksi` (`nama`, `is_guru`) VALUES
  ('Guru Mata Pelajaran', 1),
  ('Guru BK', 1),
  ('Guru TIK', 1),
  ('Tenaga Administrasi', 0),
  ('Tenaga Kebersihan', 0),
  ('Tenaga Keamanan', 0),
  ('Tukang Taman', 0),
  ('Driver', 0),
  ('Pustakawan', 0),
  ('IT-Support', 0);

INSERT IGNORE INTO `ref_jabatan` (`nama`) VALUES
  ('Kepala Sekolah'),
  ('Wakil Kepala Sekolah'),
  ('Kepala Urusan Kurikulum'),
  ('Kepala Urusan Kesiswaan'),
  ('Kepala Urusan Humas'),
  ('Kepala Urusan Sarana dan Prasarana'),
  ('Wakil Kepala Sekolah Kurikulum'),
  ('Wakil Kepala Sekolah Kesiswaan'),
  ('Wakil Kepala Sekolah Humas'),
  ('Wakil Kepala Sekolah Sarana dan Prasarana'),
  ('Bendahara Sekolah'),
  ('Kepala Tata Usaha');

INSERT IGNORE INTO `ref_bank` (`nama`, `kode_bank`) VALUES
  ('Bank Jatim', '114'),
  ('Bank Rakyat Indonesia (BRI)', '002'),
  ('Bank Negara Indonesia (BNI)', '009'),
  ('Bank Mandiri', '008'),
  ('Bank Syariah Indonesia (BSI)', '451'),
  ('Bank Central Asia (BCA)', '014');

-- ============================================================================
-- SEEDER DATA CONTOH SEKOLAH, PTK & AKUN DEMO (Password: admin123)
-- ============================================================================

INSERT IGNORE INTO `sekolah` (`id`, `npsn`, `nss`, `nama_sekolah`, `akreditasi`, `tgl_berlaku_akreditasi`, `no_ijin_operasional`, `tgl_berlaku_ijin_operasional`, `alamat`, `no_telepon`, `is_submitted`) VALUES
  (1, '20532201', '202056001001', 'SMA Wachid Hasyim 1 Surabaya', 'A', '2028-12-31', '421.3/1204/101.6.1/2023', '2028-07-01', 'Jl. Sidotopo Wetan Baru No. 37, Surabaya', '(031) 3761234', 0),
  (2, '20532202', '322056002002', 'SMK Wachid Hasyim Surabaya', 'A', '2029-06-30', '421.5/2089/101.6.1/2024', '2029-06-30', 'Jl. Sidotopo Wetan Baru No. 37, Surabaya', '(031) 3765678', 0);

INSERT IGNORE INTO `ptk` (`id`, `sekolah_id`, `nik`, `pegawai_id`, `niy`, `nama_ptk`, `gelar_depan`, `gelar_belakang`, `tempat_lahir`, `tanggal_lahir`, `pendidikan_id`, `universitas_id`, `prodi_id`, `status_kepegawaian_id`, `tupoksi_id`, `bidang_studi_id`, `tmt`, `tmt_gty_pty`, `tanggal_pensiun`, `alamat_kk`, `bank_id`, `no_rekening`, `no_hp_aktif`, `no_hp_wa`, `email_pribadi`, `status_ptk`) VALUES
  (1, 1, '3578011508800001', '0001', '198008152015070001', 'Drs. Ahmad Fauzi', '', 'M.Pd.', 'Surabaya', '1980-08-15', 9, 1, 1, 2, 1, 3, '2015-07-01', '2017-07-01', '2040-08-15', 'Jl. Sidotopo Wetan No. 12, Surabaya', 1, '0012345678', '081234567890', '081234567890', 'kepsek@ywh-sby.sch.id', 'Aktif'),
  (2, 1, '3578022005920002', '0002', '199205202021070002', 'Siti Nur Halimah', '', 'S.Pd.', 'Surabaya', '1992-05-20', 8, 2, 1, 2, 1, 4, '2021-07-01', '2023-07-01', '2052-05-20', 'Jl. Kenjeran No. 45, Surabaya', 1, '0019876543', '085612345678', '085612345678', 'siti.halimah@ywh-sby.sch.id', 'Aktif');

UPDATE `sekolah` SET `kepala_sekolah_ptk_id` = 1 WHERE `id` = 1;

INSERT IGNORE INTO `users` (`id`, `username`, `password_hash`, `role`, `nama_lengkap`, `ptk_id`, `sekolah_id`, `is_active`) VALUES
  (1, 'admin', '$2y$12$Ybsmg5vshSpN/ZTNBOXeme6cPHxDljm49ZqteMP0hKR9AKDSwDf7a', 'admin', 'Administrator Yayasan Wachid Hasyim', NULL, NULL, 1),
  (2, 'kepsek', '$2y$12$Ybsmg5vshSpN/ZTNBOXeme6cPHxDljm49ZqteMP0hKR9AKDSwDf7a', 'kepala_sekolah', 'Drs. Ahmad Fauzi, M.Pd.', 1, 1, 1),
  (3, 'ptk', '$2y$12$Ybsmg5vshSpN/ZTNBOXeme6cPHxDljm49ZqteMP0hKR9AKDSwDf7a', 'ptk', 'Siti Nur Halimah, S.Pd.', 2, 1, 1);

INSERT IGNORE INTO `periode_registrasi` (`id`, `nama_periode`, `tanggal_mulai`, `tanggal_selesai`, `format_registrasi`, `is_active`, `created_by`) VALUES
  (1, '01 Juli 2026 s.d 30 Juni 2027', '2026-07-01', '2027-06-30', 'Formulir Registrasi Ulang PTK Yayasan Wachid Hasyim Surabaya Tahun Pelajaran 2026/2027', 1, 1);
