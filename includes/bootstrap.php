<?php
/**
 * includes/bootstrap.php
 * -----------------------------------------------------------------
 * Titik masuk terpusat yang di-include di HAMPIR SEMUA file PHP
 * (kecuali file konfigurasi itu sendiri). Tujuannya supaya setiap
 * halaman punya konfigurasi, koneksi DB, session, dan helper function
 * yang konsisten tanpa duplikasi kode.
 *
 * Cara pakai di file lain:
 *   require_once __DIR__ . '/../includes/bootstrap.php';
 * -----------------------------------------------------------------
 */

// Session harus dimulai sebelum ada output apa pun ke browser.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Error reporting mengikuti mode debug (lihat config/constants.php)
require_once __DIR__ . '/../config/constants.php';

if (APP_DEBUG) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(0);
    ini_set('display_errors', '0');
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../functions/helpers.php';
require_once __DIR__ . '/../functions/security.php';
require_once __DIR__ . '/../functions/admin_functions.php';
require_once __DIR__ . '/../functions/peserta_functions.php';
require_once __DIR__ . '/../functions/test_functions.php';
require_once __DIR__ . '/../functions/certificate_functions.php';

// Terapkan security header dasar di setiap request.
applySecurityHeaders();
