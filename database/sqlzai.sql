SET NAMES utf8mb4;
SET time_zone = '+07:00';

CREATE DATABASE IF NOT EXISTS `vr_learning_companion`
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE `vr_learning_companion`;

-- Nonaktifkan cek FK sementara agar DROP TABLE berjalan mulus jika ada tabel lama
SET FOREIGN_KEY_CHECKS = 0;

-- ---------------------------------------------------------------------
-- TABEL: admin
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `admin`;
CREATE TABLE `admin` (
  `id`            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `username`      VARCHAR(50)  NOT NULL UNIQUE,
  `password`      VARCHAR(255) NOT NULL COMMENT 'password_hash() bcrypt',
  `nama_lengkap`  VARCHAR(100) NOT NULL,
  `status`        ENUM('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
  `created_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- TABEL: instruktur
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `instruktur`;
CREATE TABLE `instruktur` (
  `id`            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `username`      VARCHAR(50)  NOT NULL UNIQUE,
  `password`      VARCHAR(255) NOT NULL COMMENT 'password_hash() bcrypt',
  `nama_lengkap`  VARCHAR(100) NOT NULL,
  `status`        ENUM('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
  `created_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- TABEL: peserta (DENGAN KOLOM UNIVERSITAS BARU)
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `peserta`;
CREATE TABLE `peserta` (
  `id`            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `nama_lengkap`  VARCHAR(150) NOT NULL,
  `nim`           VARCHAR(50)  NOT NULL,
  `universitas`   VARCHAR(150) NOT NULL DEFAULT '' COMMENT 'Nama universitas mahasiswa',
  `created_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Waktu sesi/kunjungan dibuat',
  KEY `idx_peserta_nim` (`nim`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- TABEL: jenis_test
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `jenis_test`;
CREATE TABLE `jenis_test` (
  `id`            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `nama_jenis`    VARCHAR(100) NOT NULL UNIQUE COMMENT 'Cth: Pretest, Main Test, Post Test',
  `deskripsi`     TEXT NULL,
  `urutan`        INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Urutan tampil di UI siswa',
  `status`        ENUM('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
  `created_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- TABEL: kasus (TABEL BARU - UNTUK SIMULASI VR SCENE 2)
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `kasus`;
CREATE TABLE `kasus` (
  `id`              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `jenis_test_id`   INT UNSIGNED NOT NULL,
  `judul`           VARCHAR(255) NOT NULL COMMENT 'Cth: Kasus Phishing Email, Berita Hoaks',
  `konten`          TEXT NOT NULL COMMENT 'Narasi simulasi VR yang ditampilkan sebelum soal',
  `urutan`          INT UNSIGNED NOT NULL DEFAULT 1 COMMENT 'Urutan kasus ditampilkan dalam 1 jenis tes',
  `status`          ENUM('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
  `created_at`      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT `fk_kasus_jenis_test`
    FOREIGN KEY (`jenis_test_id`) REFERENCES `jenis_test`(`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- TABEL: soal (DENGAN KOLOM KASUS_ID DAN INDIKATOR FACIONE)
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `soal`;
CREATE TABLE `soal` (
  `id`              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `jenis_test_id`   INT UNSIGNED NOT NULL,
  `kasus_id`        INT UNSIGNED NULL COMMENT 'Relasi ke kasus VR. NULL jika soal tidak pakai kasus',
  `indikator`       ENUM('Interpretation','Analysis','Evaluation','Inference','Explanation') NOT NULL DEFAULT 'Interpretation' COMMENT 'Indikator Facione yang diukur soal ini',
  `pertanyaan`      TEXT NOT NULL,
  `pilihan_a`       VARCHAR(500) NOT NULL,
  `pilihan_b`       VARCHAR(500) NOT NULL,
  `pilihan_c`       VARCHAR(500) NOT NULL,
  `pilihan_d`       VARCHAR(500) NOT NULL,
  `jawaban_benar`   ENUM('A','B','C','D') NOT NULL,
  `bobot_nilai`     DECIMAL(6,2) NOT NULL DEFAULT 10.00,
  `status`          ENUM('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
  `created_at`      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT `fk_soal_jenis_test`
    FOREIGN KEY (`jenis_test_id`) REFERENCES `jenis_test`(`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_soal_kasus`
    FOREIGN KEY (`kasus_id`) REFERENCES `kasus`(`id`)
    ON DELETE SET NULL ON UPDATE CASCADE,
  KEY `idx_soal_jenis_status` (`jenis_test_id`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- TABEL: hasil_test (DENGAN 5 KOLOM SKOR INDIKATOR FACIONE)
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `hasil_test`;
CREATE TABLE `hasil_test` (
  `id`                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `peserta_id`          INT UNSIGNED NOT NULL,
  `jenis_test_id`       INT UNSIGNED NOT NULL,
  `waktu_mulai`         DATETIME NOT NULL,
  `waktu_selesai`       DATETIME NULL,
  `nilai`               DECIMAL(6,2) NULL COMMENT 'Total nilai attempt ini',
  `skor_interpretation` DECIMAL(6,2) DEFAULT 0.00 COMMENT 'Skor indikator Facione',
  `skor_analysis`       DECIMAL(6,2) DEFAULT 0.00 COMMENT 'Skor indikator Facione',
  `skor_evaluation`     DECIMAL(6,2) DEFAULT 0.00 COMMENT 'Skor indikator Facione',
  `skor_inference`      DECIMAL(6,2) DEFAULT 0.00 COMMENT 'Skor indikator Facione',
  `skor_explanation`    DECIMAL(6,2) DEFAULT 0.00 COMMENT 'Skor indikator Facione',
  `status`              ENUM('berjalan','selesai') NOT NULL DEFAULT 'berjalan',
  `created_at`          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT `fk_hasil_peserta`
    FOREIGN KEY (`peserta_id`) REFERENCES `peserta`(`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_hasil_jenis_test`
    FOREIGN KEY (`jenis_test_id`) REFERENCES `jenis_test`(`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  KEY `idx_hasil_peserta_jenis_status` (`peserta_id`, `jenis_test_id`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- TABEL: jawaban_peserta
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `jawaban_peserta`;
CREATE TABLE `jawaban_peserta` (
  `id`               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `hasil_test_id`    INT UNSIGNED NOT NULL,
  `soal_id`          INT UNSIGNED NOT NULL,
  `jawaban_dipilih`  ENUM('A','B','C','D') NULL,
  `is_benar`         TINYINT(1) NOT NULL DEFAULT 0,
  `nilai_diperoleh`  DECIMAL(6,2) NOT NULL DEFAULT 0.00,
  `created_at`       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_jawaban_hasil_test`
    FOREIGN KEY (`hasil_test_id`) REFERENCES `hasil_test`(`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_jawaban_soal`
    FOREIGN KEY (`soal_id`) REFERENCES `soal`(`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  UNIQUE KEY `uniq_hasil_soal` (`hasil_test_id`, `soal_id`) COMMENT 'Cegah duplikasi jawaban utk soal yg sama dalam 1 attempt'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- TABEL: materi_pembelajaran
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `materi_pembelajaran`;
CREATE TABLE `materi_pembelajaran` (
  `id`            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `judul`         VARCHAR(200) NOT NULL,
  `konten`        LONGTEXT NOT NULL,
  `urutan`        INT UNSIGNED NOT NULL DEFAULT 0,
  `status`        ENUM('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
  `created_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- TABEL: berita
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `berita`;
CREATE TABLE `berita` (
  `id`            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `judul`         VARCHAR(200) NOT NULL,
  `thumbnail`     VARCHAR(255) NULL COMMENT 'Path file di /uploads',
  `ringkasan`     VARCHAR(500) NOT NULL,
  `isi`           LONGTEXT NOT NULL,
  `status`        ENUM('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
  `created_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- TABEL: tujuan_belajar
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `tujuan_belajar`;
CREATE TABLE `tujuan_belajar` (
  `id`            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `konten`        TEXT NOT NULL,
  `status`        ENUM('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
  `created_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- TABEL: rencana_belajar
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `rencana_belajar`;
CREATE TABLE `rencana_belajar` (
  `id`            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `konten`        TEXT NOT NULL,
  `status`        ENUM('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
  `created_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- TABEL: literasi_digital
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `literasi_digital`;
CREATE TABLE `literasi_digital` (
  `id`            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `judul`         VARCHAR(150) NOT NULL DEFAULT 'Literasi Digital',
  `konten`        TEXT NOT NULL,
  `status`        ENUM('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
  `created_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Nyalakan kembali cek FK
SET FOREIGN_KEY_CHECKS = 1;

-- =====================================================================
-- SEED DATA AWAL
-- =====================================================================

INSERT INTO `admin` (`username`, `password`, `nama_lengkap`, `status`) VALUES
('admin', '$2b$10$H3EGZLVAD14gGz2wp98xUu7BKqSMLinQ3SmUZE/4XZ4S1KigyWWM.', 'Administrator', 'aktif');

INSERT INTO `instruktur` (`username`, `password`, `nama_lengkap`, `status`) VALUES
('instruktur', '$2b$10$H0h.Bg0Owaj2Nhr/YonZNeZb.CCzZN4wX5Fl24pqAKz7iNFwbcxfy', 'Instruktur Demo', 'aktif');

INSERT INTO `jenis_test` (`nama_jenis`, `deskripsi`, `urutan`, `status`) VALUES
('Pretest',   'Tes awal sebelum memulai pembelajaran VR', 1, 'aktif'),
('Main Test', 'Tes utama selama sesi pembelajaran VR', 2, 'aktif'),
('Post Test', 'Tes akhir setelah pembelajaran VR selesai', 3, 'aktif');

INSERT INTO `tujuan_belajar` (`konten`, `status`) VALUES
('Peserta mampu memahami konsep dasar materi melalui simulasi Virtual Reality secara interaktif.', 'aktif');

INSERT INTO `rencana_belajar` (`konten`, `status`) VALUES
('1. Pelajari materi pengantar. 2. Ikuti simulasi VR. 3. Selesaikan investigasi kasus. 4. Kerjakan Post Test.', 'aktif');

INSERT INTO `literasi_digital` (`judul`, `konten`, `status`) VALUES
('Literasi Digital', 'Literasi digital adalah kemampuan memahami, menggunakan, dan menyaring informasi digital secara kritis dan bertanggung jawab. Melalui simulasi ini, kamu akan belajar mengenali informasi yang benar, memverifikasi sumber, dan bersikap bijak dalam berinteraksi di dunia digital.', 'aktif');

-- =====================================================================
-- SKEMA DATABASE SCENE 3 (ADAPTIVE SRL DASHBOARD & LEARNING ANALYTICS)
-- =====================================================================

-- ---------------------------------------------------------------------
-- TABEL: srl_plan
-- Menyimpan 1 rencana belajar adaptif per sesi pengerjaan.
-- Diisi saat mahasiswa menyelesaikan wizard SRL di Dashboard (Step 1-7).
-- ---------------------------------------------------------------------
CREATE TABLE `srl_plan` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `peserta_id` INT UNSIGNED NOT NULL,
  `pretest_id` INT UNSIGNED NOT NULL COMMENT 'Relasi ke hasil_test (Pretest attempt)',
  
  -- Step 2: Fokus Peningkatan
  `fokus_indikator` JSON NULL COMMENT 'Array indikator terpilih, cth: ["Analysis", "Inference"]',
  
  -- Step 3: Self-Efficacy
  `self_efficacy` ENUM('Sangat yakin','Yakin','Kurang yakin') NOT NULL DEFAULT 'Yakin',
  `difficulty_level` ENUM('Advanced','Normal','Easy') NOT NULL DEFAULT 'Normal' COMMENT 'Ditentukan oleh pilihan Self-Efficacy',
  
  -- Step 4: Target & Waktu
  `topik_pilihan` ENUM('Hoaks','Privasi','Keamanan','Etika') NOT NULL DEFAULT 'Hoaks',
  `target_skor` DECIMAL(6,2) NOT NULL DEFAULT 0.00 COMMENT 'Target skor yang diinput mahasiswa',
  `estimasi_waktu` INT UNSIGNED NOT NULL DEFAULT 30 COMMENT 'Dalam menit',
  
  -- Step 5: Gap Analysis
  `gap_data` JSON NULL COMMENT 'Hasil kalkulasi Gap per indikator, cth: {"Interpretation": 15, "Analysis": 32}',
  `recommendation_level` ENUM('Additional Learning','Normal Learning','Advanced Case') NOT NULL DEFAULT 'Normal Learning' COMMENT 'Rekomendasi berdasarkan Gap',
  
  -- Step 6: Komitmen
  `commitment_status` TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1 jika mahasiswa centang komitmen',
  
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  
  CONSTRAINT `fk_srl_peserta`
    FOREIGN KEY (`peserta_id`) REFERENCES `peserta`(`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_srl_pretest`
    FOREIGN KEY (`pretest_id`) REFERENCES `hasil_test`(`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ---------------------------------------------------------------------
-- TABEL: learning_log
-- Memantau aktivitas mahasiswa selama simulasi VR (Scene 4-7).
-- Bersifat append-only (terus bertambah seiring aktivitas).
-- ---------------------------------------------------------------------
CREATE TABLE `learning_log` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `srl_plan_id` INT UNSIGNED NOT NULL,
  `event_type` VARCHAR(50) NOT NULL COMMENT 'Cth: time_update, hint_used, navigation, decision_made, case_result',
  `event_value` TEXT NULL COMMENT 'Data JSON atau teks dari event tersebut',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  
  CONSTRAINT `fk_log_srl_plan`
    FOREIGN KEY (`srl_plan_id`) REFERENCES `srl_plan`(`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  KEY `idx_log_type` (`srl_plan_id`, `event_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ---------------------------------------------------------------------
-- TABEL: reflection
-- Menyimpan hasil refleksi mahasiswa di Scene 8.
-- ---------------------------------------------------------------------
CREATE TABLE `reflection` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `srl_plan_id` INT UNSIGNED NOT NULL,
  `reflection_score` DECIMAL(6,2) NULL COMMENT 'Skor refleksi diri',
  `notes` TEXT NULL COMMENT 'Catatan refleksi mahasiswa',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  
  CONSTRAINT `fk_reflection_srl_plan`
    FOREIGN KEY (`srl_plan_id`) REFERENCES `srl_plan`(`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 1. Tambah kolom audio_url di tabel kasus (Urutan COMMENT dan AFTER ditukar)
ALTER TABLE `kasus` 
ADD COLUMN `audio_url` VARCHAR(255) NULL COMMENT 'Path file audio narasi kasus (TTS/Rekaman)' AFTER `konten`;

-- 2. Buat tabel baru untuk Bukti Virtual (Evidence) - Jalankan juga jika belum
CREATE TABLE `kasus_bukti` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `kasus_id` INT UNSIGNED NOT NULL,
  `judul_bukti` VARCHAR(150) NOT NULL COMMENT 'Cth: Screenshot Chat Grup, URL Website Palsu',
  `tipe_bukti` ENUM('Website','WhatsApp','Facebook','Dokumen','Foto','Lainnya') NOT NULL DEFAULT 'Foto',
  `konten_teks` TEXT NULL COMMENT 'Teks isi bukti (jika web/WA), akan dibaca TTS/ditampilkan',
  `gambar_url` VARCHAR(255) NULL COMMENT 'Path gambar bukti di server uploads/',
  `urutan` INT UNSIGNED NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_bukti_kasus`
    FOREIGN KEY (`kasus_id`) REFERENCES `kasus`(`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =========================================================
-- SKEMA DATABASE FINAL (SCENE 8 - 12)
-- =========================================================

-- 1. Tabel Scene 8: Refleksi Diri + Input Bukti URL
CREATE TABLE `scene8_reflection` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `peserta_id` int(10) UNSIGNED NOT NULL,
  `srl_plan_id` int(10) UNSIGNED NOT NULL,
  `decision_id` int(10) UNSIGNED NOT NULL COMMENT 'Relasi ke keputusan Scene 6',
  `evidence_valid_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`evidence_valid_json`)),
  `evidence_invalid_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`evidence_invalid_json`)),
  `self_evaluation_score` int(11) NOT NULL DEFAULT 3 COMMENT 'Skor evaluasi diri 1-5',
  `attribution_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`attribution_json`)) COMMENT 'Alasan berhasil/gagal',
  `reflection_notes` text DEFAULT NULL COMMENT 'Catatan refleksi terbuka',
  `learning_satisfaction` int(11) NOT NULL DEFAULT 3 COMMENT 'Kepuasan belajar 1-5',
  `improvement_plan_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`improvement_plan_json`)) COMMENT 'Rencana perbaikan feed-forward',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_scene8_peserta` (`peserta_id`),
  KEY `fk_scene8_srl_plan` (`srl_plan_id`),
  KEY `fk_scene8_decision` (`decision_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Tabel Scene 10: Pre-Posttest Evaluation (Sebelum kerjakan posttest)
CREATE TABLE `scene10_prereflection` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `peserta_id` int(10) UNSIGNED NOT NULL,
  `target_achieved_status` enum('Ya','Sebagian','Belum') NOT NULL DEFAULT 'Sebagian',
  `reason_not_achieved_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`reason_not_achieved_json`)),
  `learning_satisfaction_score` int(11) NOT NULL DEFAULT 3 COMMENT 'Kepuasan belajar 1-5',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_scene10_preref_peserta` (`peserta_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Tabel Scene 11: Completion & Certificate
CREATE TABLE `scene11_completion` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `peserta_id` int(10) UNSIGNED NOT NULL,
  `email_certificate` varchar(255) DEFAULT NULL COMMENT 'Email tujuan kirim sertifikat',
  `certificate_sent_status` tinyint(1) NOT NULL DEFAULT 0 COMMENT '0=Belum dikirim, 1=Sudah dikirim',
  `badges_earned_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`badges_earned_json`)),
  `self_appraisal_status` enum('Tercapai','Hampir tercapai','Belum tercapai') NOT NULL DEFAULT 'Hampir tercapai',
  `self_appraisal_notes` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_scene11_peserta` (`peserta_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Tabel Scene 12: Research Angket & Consent
CREATE TABLE `scene12_angket` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `peserta_id` int(10) UNSIGNED NOT NULL,
  `q1` tinyint(1) NOT NULL DEFAULT 0,
  `q2` tinyint(1) NOT NULL DEFAULT 0,
  `q3` tinyint(1) NOT NULL DEFAULT 0,
  `q4` tinyint(1) NOT NULL DEFAULT 0,
  `q5` tinyint(1) NOT NULL DEFAULT 0,
  `q6` tinyint(1) NOT NULL DEFAULT 0,
  `q7` tinyint(1) NOT NULL DEFAULT 0,
  `q8` tinyint(1) NOT NULL DEFAULT 0,
  `q9` tinyint(1) NOT NULL DEFAULT 0,
  `q10` tinyint(1) NOT NULL DEFAULT 0,
  `q11` tinyint(1) NOT NULL DEFAULT 0,
  `q12` tinyint(1) NOT NULL DEFAULT 0,
  `q13` tinyint(1) NOT NULL DEFAULT 0,
  `q14` tinyint(1) NOT NULL DEFAULT 0,
  `q15` tinyint(1) NOT NULL DEFAULT 0,
  `q16` tinyint(1) NOT NULL DEFAULT 0,
  `q17` tinyint(1) NOT NULL DEFAULT 0,
  `q18` tinyint(1) NOT NULL DEFAULT 0,
  `q19` tinyint(1) NOT NULL DEFAULT 0,
  `q20` tinyint(1) NOT NULL DEFAULT 0 COMMENT 'Placeholder SEM-PLS scale 1-5',
  `vr_rating_score` int(11) NOT NULL DEFAULT 3 COMMENT 'Rating kepuasan VR 1-5',
  `vr_comment` varchar(200) DEFAULT NULL COMMENT 'Komentar singkat mahasiswa',
  `consent_data` tinyint(1) NOT NULL DEFAULT 0 COMMENT 'Centang persetujuan data tes',
  `consent_log` tinyint(1) NOT NULL DEFAULT 0 COMMENT 'Centang persetujuan log VR',
  `consent_public` tinyint(1) NOT NULL DEFAULT 0 COMMENT 'Centang persetujuan publikasi anonim',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_scene12_peserta` (`peserta_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Foreign Keys (Opsional tapi bagus untuk keamanan data)
ALTER TABLE `scene8_reflection`
  ADD CONSTRAINT `fk_scene8_peserta` FOREIGN KEY (`peserta_id`) REFERENCES `peserta` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_scene8_srl_plan` FOREIGN KEY (`srl_plan_id`) REFERENCES `srl_plan` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_scene8_decision` FOREIGN KEY (`decision_id`) REFERENCES `decisions` (`id`) ON DELETE CASCADE;

  
CREATE TABLE scene10_self_eval (
  id int(10) UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  peserta_id int(10) UNSIGNED NOT NULL,
  srl_plan_id int(10) UNSIGNED NOT NULL,
  target_achieved enum('Ya','Sebagian','Belum') NOT NULL DEFAULT 'Belum',
  achievement_reason longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`achievement_reason`)),
  final_satisfaction int(11) NOT NULL DEFAULT 3 COMMENT 'Skor 1-5',
  created_at datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel untuk Scene 11 Closure & Achievement Recognition
CREATE TABLE scene11_closure (
  id INT(10) UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  peserta_id INT(10) UNSIGNED NOT NULL,
  srl_plan_id INT(10) UNSIGNED NOT NULL,
  decision_id INT(10) UNSIGNED NOT NULL,
  scene10_self_eval_id INT(10) UNSIGNED NOT NULL,
  final_satisfaction INT DEFAULT 3 COMMENT 'Skor 1-5',
  target_achieved ENUM('Ya','Sebagian','Belum') DEFAULT 'Belum',
  improvement_plan_json JSON DEFAULT NULL COMMENT 'Rencana perbaikan',
  competence_badges_json JSON DEFAULT NULL COMMENT 'Badge Kompetensi',
  n_gain_category ENUM('Tinggi','Sedang','Rendah') DEFAULT 'Rendah',
  sertifikat_status ENUM('Generated','Pending','Failed') DEFAULT 'Pending',
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel untuk Scene 12 Research Analytics & SEM-PLS Export
CREATE TABLE scene12_result (
  id INT(10) UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  peserta_id INT(10) UNSIGNED NOT NULL,
  srl_plan_id INT(10) UNSIGNED NOT NULL,
  decision_id INT(10) UNSIGNED NOT NULL,
  scene10_self_eval_id INT(10) UNSIGNED NOT NULL,
  scene11_closure_id INT(10) UNSIGNED NOT NULL,
  pretest_score DECIMAL(6,2) DEFAULT 0.00,
  posttest_score DECIMAL(6,2) DEFAULT 0.00,
  n_gain DECIMAL(6,2) DEFAULT 0.00,
  n_gain_category ENUM('Tinggi','Sedang','Rendah') DEFAULT 'Rendah',
  competence_badges JSON DEFAULT NULL,
  final_satisfaction INT DEFAULT 3,
  target_achieved ENUM('Ya','Sebagian','Belum') DEFAULT 'Belum',
  improvement_plan_json JSON DEFAULT NULL,
  experience_rating INT DEFAULT 3 COMMENT 'Rating 1-5',
  experience_comment TEXT DEFAULT NULL,
  research_consent BOOLEAN DEFAULT FALSE,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;