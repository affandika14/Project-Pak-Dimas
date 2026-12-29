# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Installation & Setup

1.  **Clone the repository:** `git clone <repository-url>`
2.  **Move project folder** to `htdocs` (XAMPP) or `www` (Laragon). E.g., `C:\xampp\htdocs\vr-learning-companion`.
3.  **Create database** by importing `database/schema.sql`: `mysql -u root -p < database/schema.sql`
4.  **Adjust `BASE_URL`** in `config/constants.php` if project folder name differs.
5.  **Access in browser:** `http://localhost/<project-folder-name>/`

## Architecture Overview

This is a PHP application with a clear separation of concerns:

-   **Entry Point**: `index.php` handles all incoming requests.
-   **Configuration**: `config/` directory contains `constants.php` (global constants) and `database.php` (DB connection). These are protected by `.htaccess`.
-   **Core Includes**: `includes/bootstrap.php` is a central include for almost all PHP files, ensuring consistent configuration, DB connection, session management, and helper functions across pages. It loads various function files for different modules.
-   **Functions**: `functions/` directory holds reusable helper and business logic, categorized by concern (e.g., `admin_functions.php`, `peserta_functions.php`, `security.php`). Also protected by `.htaccess`.
-   **Modules**:
    -   `admin/`: Admin dashboard (full CRUD).
    -   `instruktur/`: Instructor dashboard (read-only).
    -   `peserta/`: Student UI (VR/XR), accessed via Vuplex WebView.
    -   `ajax/`: Centralized AJAX endpoints for all modules.
-   **Assets**: `assets/` contains static front-end resources (CSS, JS, images, audio).
-   **Database**: `database/schema.sql` defines the database schema. The `database/` directory is protected by `.htaccess`.
-   **Uploads**: `uploads/` stores user-uploaded files; PHP execution is disabled here for security.

### Key Design Principles

-   **`peserta` (participant) tracking**: Not unique per student ID. Each Name+NIM submission creates a new session/visit (new row in DB).
-   **Generic question bank**: Linked to `jenis_test` (master data extensible by Admin).
-   **Attempt-based testing**: Each "Start" click creates a new `hasil_test` row. Students can retry tests; validation prevents double-submits during an `ongoing` status.
-   **Modular participant functions**: Designed for easy invocation from Unity via Vuplex.

### Security Measures

-   **Prepared Statements** (`mysqli`) for all database queries.
-   **CSRF tokens** in all forms (`functions/security.php`).
-   **Password hashing** (`password_hash()`) and verification (`password_verify()`).
-   **Basic security headers** (`applySecurityHeaders()`) applied automatically.
-   **`.htaccess` protection** for internal folders (`config`, `includes`, `functions`, `database`).
-   **PHP execution disabled** in `uploads/` folder.

## Common Development Tasks

-   **Database Migration**:
    -   Apply schema changes: `mysql -u root -p < database/schema.sql` (Note: this overwrites existing data if run against a populated DB. Use with caution for schema updates; consider tools like Flyway/Liquibase for production migrations).
-   **Running the application**:
    -   Ensure PHP server (XAMPP/Laragon) is running.
    -   Navigate to `http://localhost/<project-folder-name>/` in a web browser.
-   **Debugging**:
    -   Toggle `APP_DEBUG` constant in `config/constants.php` to `true` for detailed error reporting.
    -   Check browser console for AJAX request errors.

## Important Credentials (for development)

| Role       | Username     | Password         |
|------------|--------------|------------------|
| Admin      | `admin`      | `Admin@12345`    |
| Instruktur | `instruktur` | `Instruktur@12345` |

**Note**: These must be changed immediately in production environments.

## Task Tracking (Scene 2 — Pretest)

Task saat ini: **Scene 2 / Pretest**. Status hingga 2026-08-10:

### Sudah dikerjakan ✅

Alur Pretest di `peserta/kerjakan_tes.php`:

1. **Baca kasus** — kasus acak aktif per `jenis_test` (`getRandomKasusAktifByJenisTest()`), tampil judul + konten + tombol "Saya Sudah Membaca, Lanjut ke Pengumpulan Informasi".
2. **Pop-up cari informasi** — modal "Silahkan Cari Informasi di Browser Anda" + tombol "Sudah Mengumpulkan Informasi, Lanjut ke Pretes".
3. **Soal pretest** — setiap kasus punya **10 soal**, tiap **2 soal mewakili 1 indikator Facione** (`indikator` enum: Interpretation, Analysis, Evaluation, Inference, Explanation). Nilai tiap soal **10**, total 100.
4. **Timer maju** — muncul sejak klik tombol modal, tampil HH/MM:SS di pojok kanan atas; durasi dikirim sebagai `durasi_detik` saat submit (`selesai_tes.php` → `saveJawabanAndFinish()` → kolom `durasi_detik` di `hasil_test`).

### Penilaian

- **KEPUTUSAN USER (2026-08-10):** Nilai tetap = **benar × 10** → total max 100. `durasi_detik` **belum** dipakai dalam rumus nilai, hanya dicatat.
- Durasi pengerjaan ditampilkan di `peserta/hasil_tes.php` (pretest & posttest) via helper `formatDurasi()` di `functions/helpers.php`.
- **BELUM**: rumus nilai yg memasukkan durasi/kecepatan. **User akan menentukan sendiri rumusnya nanti** — jangan ubah tanpa diminta.

### Admin — Input Soal & Indikator Facione (selesai ✅ 2026-08-10)

Di `dashboard/kelola_soal.php`:

- Dropdown **Indikator Facione hanya tampil utk Jenis Tes "Pretest"** saja. Non-pretest → `display:none` + disabled.
- Deteksi pretest = `strtolower(nama_jenis) === 'pretest'`. Tiap option jenis tes dikasih `data-ispretest="1"/"0"`.
- JS `setupIndikatorToggle()` jalan pas page load, pas ganti dropdown, pas load form edit/lihat via AJAX (hidden `is_readonly` mencegah toggel di mode Lihat).
- Saat **save**: POST handler cek `getJenisTestById()` → non-pretest simpan `indikator` kosong/NULL di `soal`; pretest simpan pilihan indikator.
- Catatan: enum kolom `soal.indikator` masih nullable (cocok utk jenis test lain yg belum pakai indikator).

### Verifikasi alur antar scene

- Scene 6 result → Scene 7: tombol "Lanjut ke Simulasi Konsekuensi" di `peserta/scene6_result.php` pakai `href="#"`.
- `peserta/scene7_result.php`: file placeholder hasil Scene 7, **belum dirender** di alur — Scene 7 langsung redirect ke Scene 8 (`scene7_consequence.php:110`).
- Flow selesai: Scene 8 → 9 → 10 (posttest) → 11 (sertifikat) → 12 → `selesai_penelitian.php`. Posttest redirect ke `scene10_result.php` untuk N-Gain.
