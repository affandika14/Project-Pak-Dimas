# VR Learning Companion

Website pendamping pembelajaran VR (Unity/Meta Quest via Vuplex WebView) dengan dashboard Admin & Instruktur.

## Status Pengembangan
- [x] Tahap 1 — Database SQL + Struktur Folder + Inisialisasi Project
- [ ] Tahap 2 — Login Admin & Instruktur
- [ ] Tahap 3 — Modul Admin
- [ ] Tahap 4 — Modul Peserta (VR UI)
- [ ] Tahap 5 — Modul Instruktur
- [ ] Tahap 6 — Text-to-Speech & Integrasi Vuplex
- [ ] Tahap 7 — Pengujian
- [ ] Tahap 8 — Optimasi, Keamanan, Dokumentasi

## Kebutuhan
- PHP 8.0+ (XAMPP / Laragon)
- MySQL 5.7+ / MariaDB
- Ekstensi PHP: `mysqli`

## Instalasi Lokal (XAMPP/Laragon)

1. Salin folder project ini ke `htdocs` (XAMPP) atau `www` (Laragon).
   Contoh: `C:\xampp\htdocs\vr-learning-companion`

2. Buat database dengan mengimpor file SQL:
   ```
   mysql -u root -p < database/schema.sql
   ```
   Atau lewat phpMyAdmin: buat database baru lalu import `database/schema.sql`.

3. Sesuaikan koneksi database di `config/database.php` jika perlu
   (default: host `localhost`, user `root`, password kosong, DB `vr_learning_companion`).

4. Sesuaikan `BASE_URL` di `config/constants.php` sesuai nama folder project Anda.

5. Akses melalui browser: `http://localhost/vr-learning-companion/`

## Akun Default (Seed Data)
| Role       | Username     | Password         |
|------------|--------------|-------------------|
| Admin      | `admin`      | `Admin@12345`      |
| Instruktur | `instruktur` | `Instruktur@12345` |

> **Wajib diganti** setelah login pertama kali di environment production.

## Struktur Folder

```
/assets           -> CSS, JS, image, audio (front-end statis)
  /css
  /js
  /images
  /audio
/config           -> Konfigurasi (database, constants). Diproteksi .htaccess.
/includes         -> Bootstrap & komponen include bersama. Diproteksi .htaccess.
/functions        -> Kumpulan helper/business logic reusable. Diproteksi .htaccess.
/auth             -> Login, logout, session handling Admin/Instruktur.
/admin            -> Modul dashboard Admin (full CRUD).
/instruktur       -> Modul dashboard Instruktur (read-only).
/peserta          -> Modul UI Siswa (VR/XR), diakses via Vuplex WebView.
/ajax             -> Endpoint AJAX (Fetch API) untuk semua modul.
/database         -> File SQL skema database. Diproteksi .htaccess.
/uploads          -> File upload (thumbnail berita, dsb). Eksekusi PHP dimatikan.
index.php         -> Entry point aplikasi.
```

## Prinsip Desain Penting

- **`peserta` bukan tabel unik per NIM.** Tiap kali siswa mengisi Nama+NIM = 1 sesi/kunjungan baru (1 row baru).
- **Bank soal generik**, terhubung ke `jenis_test` (master data yang bisa ditambah Admin kapan pun tanpa ubah struktur).
- **Sesi tes attempt-based**: setiap klik "Mulai" = 1 row baru di `hasil_test`. Siswa boleh mengulang tes yang sama di kunjungan berbeda; validasi hanya mencegah double-submit selama status `berjalan`.
- Semua fungsi penting di sisi peserta didesain modular agar mudah dipanggil dari Unity via Vuplex (lihat tahap TTS & Integrasi Vuplex).

## Keamanan
- Prepared Statement (mysqli) di seluruh query.
- CSRF token di setiap form (`functions/security.php`).
- Password di-hash dengan `password_hash()` / diverifikasi `password_verify()`.
- Header keamanan dasar diterapkan otomatis di setiap request (`applySecurityHeaders()`).
- Folder internal (`config`, `includes`, `functions`, `database`) diproteksi `.htaccess`.
- Folder `uploads` tidak bisa mengeksekusi PHP (cegah upload shell).
