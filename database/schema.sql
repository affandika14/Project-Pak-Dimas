-- =====================================================================
-- SKEMA DATABASE
-- Aplikasi: VR Learning Companion (Unity/Oculus Quest via Vuplex WebView)
-- Tahap  : 1 - Database SQL Lengkap
-- Catatan desain penting:
--   1. Tabel `peserta` BUKAN unik permanen per NIM. Setiap kali siswa
--      mengisi Nama Lengkap + NIM dianggap SESI/KUNJUNGAN BARU -> 1 row baru.
--   2. Bank soal bersifat GENERIK. Tabel `soal` berelasi ke `jenis_test`
--      (master data), sehingga Admin bisa menambah jenis tes baru
--      (Pretest, Main Test, Post Test, dst) tanpa mengubah struktur inti.
--   3. Pengerjaan tes bersifat ATTEMPT-BASED. Setiap kali siswa menekan
--      "Mulai" pada suatu jenis tes, tercipta 1 row baru di `hasil_test`
--      (bukan menimpa data lama), sehingga riwayat semua percobaan
--      tersimpan lengkap dan bisa di-drill-down per NIM.
-- =====================================================================

SET NAMES utf8mb4;
SET time_zone = '+07:00';

CREATE DATABASE IF NOT EXISTS `vr_learning_companion`
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE `vr_learning_companion`;

-- ---------------------------------------------------------------------
-- TABEL: admin
-- Role dengan hak akses penuh (CRUD semua modul), login desktop.
-- ---------------------------------------------------------------------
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
-- Role read-only, login desktop, tidak dapat mengubah data manapun.
-- ---------------------------------------------------------------------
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
-- TABEL: peserta
-- 1 ROW = 1 SESI/KUNJUNGAN (bukan unique per NIM). NIM boleh berulang
-- kapan pun siswa membuka website lagi. Admin/Instruktur merekap jumlah
-- kemunculan NIM melalui query, bukan lewat constraint UNIQUE.
-- ---------------------------------------------------------------------
CREATE TABLE `peserta` (
  `id`            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `nama_lengkap`  VARCHAR(150) NOT NULL,
  `nim`           VARCHAR(50)  NOT NULL,
  `created_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Waktu sesi/kunjungan dibuat',
  KEY `idx_peserta_nim` (`nim`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- TABEL: jenis_test
-- Master data jenis tes. Admin dapat menambah jenis tes baru kapan pun
-- (mis. Pretest, Main Test, Post Test, Simulasi, dst) tanpa mengubah
-- struktur tabel `soal` maupun `hasil_test`.
-- ---------------------------------------------------------------------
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
-- TABEL: soal
-- Bank soal GENERIK. Berelasi ke jenis_test sehingga satu bank soal
-- bisa melayani jenis tes apa pun tanpa perubahan struktur.
-- Hanya soal berstatus 'aktif' yang ditampilkan ke peserta.
-- ---------------------------------------------------------------------
CREATE TABLE `soal` (
  `id`              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `jenis_test_id`   INT UNSIGNED NOT NULL,
  `kasus_id`        INT UNSIGNED NULL COMMENT 'Opsional: kasus terkait bila soal bagian dari simulasi kasus',
  `indikator`       ENUM('Interpretation','Analysis','Evaluation','Inference','Explanation') NULL COMMENT 'Indikator kompetensi untuk penilaian (dipakai Pretest)',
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
  KEY `idx_soal_jenis_status` (`jenis_test_id`, `status`),
  KEY `idx_soal_kasus` (`kasus_id`),
  KEY `idx_soal_indikator` (`indikator`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- TABEL: hasil_test
-- 1 ROW = 1 ATTEMPT pengerjaan tes oleh 1 sesi peserta.
-- status 'berjalan'  -> tes sedang dikerjakan (waktu_selesai masih NULL)
-- status 'selesai'   -> tes sudah disubmit, nilai final tersimpan
-- Validasi "tidak boleh mulai ulang tes yang sama" dicek di level
-- aplikasi: cari row peserta_id + jenis_test_id + status='berjalan'.
-- ---------------------------------------------------------------------
CREATE TABLE `hasil_test` (
  `id`             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `peserta_id`     INT UNSIGNED NOT NULL,
  `jenis_test_id`  INT UNSIGNED NOT NULL,
  `waktu_mulai`    DATETIME NOT NULL,
  `waktu_selesai`  DATETIME NULL,
  `nilai`          DECIMAL(6,2) NULL COMMENT 'Total nilai attempt ini, dihitung otomatis saat selesai',
  `status`         ENUM('berjalan','selesai') NOT NULL DEFAULT 'berjalan',
  `created_at`     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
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
-- Detail jawaban tiap soal untuk 1 attempt (hasil_test) tertentu.
-- ---------------------------------------------------------------------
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
-- Materi belajar yang dikelola Admin.
-- ---------------------------------------------------------------------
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
-- Berita / studi kasus. Field sesuai kebutuhan admin (Tahap Admin).
-- ---------------------------------------------------------------------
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
-- Konten card "TUJUAN BELAJAR" pada Dashboard Siswa. Dikelola Admin.
-- Didesain sebagai daftar (bukan single row) agar fleksibel ke depan,
-- namun UI siswa cukup menampilkan yang aktif terbaru.
-- ---------------------------------------------------------------------
CREATE TABLE `tujuan_belajar` (
  `id`            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `konten`        TEXT NOT NULL,
  `status`        ENUM('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
  `created_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- TABEL: rencana_belajar
-- Konten card "RENCANA BELAJAR" pada Dashboard Siswa. Dikelola Admin.
-- ---------------------------------------------------------------------
CREATE TABLE `rencana_belajar` (
  `id`            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `konten`        TEXT NOT NULL,
  `status`        ENUM('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
  `created_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- SEED DATA AWAL
-- =====================================================================

-- Admin default -> username: admin | password: Admin@12345
-- Hash di bawah setara password_hash('Admin@12345', PASSWORD_BCRYPT) dan
-- valid diverifikasi dengan password_verify() di PHP.
INSERT INTO `admin` (`username`, `password`, `nama_lengkap`, `status`) VALUES
('admin', '$2b$10$H3EGZLVAD14gGz2wp98xUu7BKqSMLinQ3SmUZE/4XZ4S1KigyWWM.', 'Administrator', 'aktif');

-- Instruktur default -> username: instruktur | password: Instruktur@12345
INSERT INTO `instruktur` (`username`, `password`, `nama_lengkap`, `status`) VALUES
('instruktur', '$2b$10$H0h.Bg0Owaj2Nhr/YonZNeZb.CCzZN4wX5Fl24pqAKz7iNFwbcxfy', 'Instruktur Demo', 'aktif');

-- Jenis tes default sesuai kebutuhan awal (Admin bisa tambah lagi nanti)
INSERT INTO `jenis_test` (`nama_jenis`, `deskripsi`, `urutan`, `status`) VALUES
('Pretest',   'Tes awal sebelum memulai pembelajaran VR', 1, 'aktif'),
('Main Test', 'Tes utama selama sesi pembelajaran VR', 2, 'aktif'),
('Post Test', 'Tes akhir setelah pembelajaran VR selesai', 3, 'aktif');

-- Contoh isi awal Tujuan & Rencana Belajar (boleh diedit Admin nanti)
INSERT INTO `tujuan_belajar` (`konten`, `status`) VALUES
('Peserta mampu memahami konsep dasar materi melalui simulasi Virtual Reality secara interaktif.', 'aktif');

INSERT INTO `rencana_belajar` (`konten`, `status`) VALUES
('1. Pelajari materi pengantar. 2. Ikuti simulasi VR. 3. Selesaikan investigasi kasus. 4. Kerjakan Post Test.', 'aktif');

CREATE TABLE `literasi_digital` (
  `id`            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `judul`         VARCHAR(150) NOT NULL DEFAULT 'Literasi Digital',
  `konten`        TEXT NOT NULL,
  `status`        ENUM('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
  `created_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `literasi_digital` (`judul`, `konten`, `status`) VALUES
('Literasi Digital', 'Literasi digital adalah kemampuan memahami, menggunakan, dan menyaring informasi digital secara kritis dan bertanggung jawab. Melalui simulasi ini, kamu akan belajar mengenali informasi yang benar, memverifikasi sumber, dan bersikap bijak dalam berinteraksi di dunia digital.', 'aktif');