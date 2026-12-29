<?php
/**
 * config/constants.php
 * -----------------------------------------------------------------
 * Konstanta global aplikasi. Sengaja dipusatkan di satu file agar
 * mudah dikembangkan (Unity integration, multi-bahasa, dsb) tanpa
 * mengubah banyak file lain.
 * -----------------------------------------------------------------
 */

// Base path filesystem (untuk require/include yang konsisten)
define('BASE_PATH', dirname(__DIR__));

// Base URL aplikasi. Sesuaikan jika folder project berbeda saat deploy.
// Contoh XAMPP: http://localhost/vr-learning-companion
// define('BASE_URL', 'http://localhost/vr-learning-companion');
define('BASE_URL', 'https://project-pak-dodik.apanproject.my.id');

// Role aplikasi
define('ROLE_ADMIN', 'admin');
define('ROLE_INSTRUKTUR', 'instruktur');
define('ROLE_PESERTA', 'peserta');

// Status umum (dipakai konsisten di seluruh tabel master)
define('STATUS_AKTIF', 'aktif');
define('STATUS_NONAKTIF', 'nonaktif');

// Status hasil_test (Sesi Tes attempt-based)
define('TEST_BERJALAN', 'berjalan');
define('TEST_SELESAI', 'selesai');

// Upload
define('UPLOAD_PATH', BASE_PATH . '/uploads/');
define('UPLOAD_URL', BASE_URL . '/uploads/');
define('MAX_UPLOAD_SIZE', 2 * 1024 * 1024); // 2MB
define('ALLOWED_IMAGE_EXT', ['jpg', 'jpeg', 'png', 'webp']);

// Aplikasi
define('APP_NAME', 'VR Literasi Digital');
define('APP_DEBUG', true); // set false saat production


// Sertifikat Scene 11
define('CERT_TEMPLATE_PATH', BASE_PATH . '/assets/images/sertifikat_template.png');
define('CERT_FONT_SERIF_BOLD', BASE_PATH . '/assets/fonts/PlayfairDisplay-Bold.ttf');
define('CERT_FONT_SANS_REGULAR', BASE_PATH . '/assets/fonts/Poppins-Regular.ttf');
define('CERT_FONT_SANS_BOLD', BASE_PATH . '/assets/fonts/Poppins-Bold.ttf');
define('CERT_OUTPUT_DIR', BASE_PATH . '/uploads/sertifikat/');
