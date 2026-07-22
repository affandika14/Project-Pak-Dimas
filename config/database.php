<?php
/**
 * config/database.php
 * -----------------------------------------------------------------
 * Koneksi database menggunakan mysqli (bukan PDO, sesuai spesifikasi).
 * Semua query di aplikasi WAJIB menggunakan Prepared Statement
 * (mysqli_prepare / $conn->prepare) untuk mencegah SQL Injection.
 * -----------------------------------------------------------------
 */

// Jangan tampilkan detail error database ke browser di production.
// Saat development (XAMPP/Laragon) boleh diaktifkan sementara via APP_DEBUG.
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', 'Dika0203');
define('DB_NAME', 'project-pak-dimas-v2');
define('DB_PORT', 3306);

mysqli_report(MYSQLI_REPORT_OFF); // kita handle error secara manual (tidak expose ke user)

/**
 * Membuka koneksi mysqli.
 * Mengembalikan objek mysqli yang siap dipakai di seluruh aplikasi.
 */
function getConnection(): mysqli
{
    static $conn = null;

    if ($conn === null) {
        $conn = @mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);

        if (!$conn) {
            // Di production, log error ke file, jangan tampilkan detail ke user.
            error_log('Database connection failed: ' . mysqli_connect_error());
            http_response_code(500);
            die('Terjadi kesalahan pada server. Silakan coba beberapa saat lagi.');
        }

        mysqli_set_charset($conn, 'utf8mb4');
    }

    return $conn;
}
