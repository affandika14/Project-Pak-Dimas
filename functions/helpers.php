<?php
/**
 * functions/helpers.php
 * -----------------------------------------------------------------
 * Kumpulan fungsi reusable umum. Setiap fungsi punya satu tanggung
 * jawab jelas (Clean Code) agar mudah dites & dipakai ulang di
 * modul Admin, Instruktur, maupun Peserta.
 * -----------------------------------------------------------------
 */

/**
 * Membersihkan input string dari whitespace berlebih & karakter
 * berbahaya dasar. Prepared statement tetap wajib dipakai terpisah
 * untuk proteksi SQL Injection; fungsi ini hanya lapisan sanitasi input.
 */
function cleanInput(?string $value): string
{
    $value = trim($value ?? '');
    $value = stripslashes($value);
    return $value;
}

/**
 * Escape output ke HTML untuk mencegah XSS saat mencetak data ke view.
 * WAJIB dipakai setiap kali mencetak data dari database/input user.
 */
function escapeOutput(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Redirect helper agar konsisten di seluruh aplikasi.
 */
function redirectTo(string $url): void
{
    header('Location: ' . $url);
    exit;
}

/**
 * Mengirim response JSON yang konsisten untuk seluruh endpoint AJAX
 * (dipanggil dari JS Fetch API maupun nantinya dari Unity/Vuplex).
 */
function jsonResponse(bool $success, string $message = '', array $data = [], int $httpCode = 200): void
{
    http_response_code($httpCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'success' => $success,
        'message' => $message,
        'data'    => $data,
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * Format tanggal Indonesia sederhana untuk tampilan (dashboard, riwayat, dsb).
 */
function formatTanggalIndo(?string $datetime): string
{
    if (empty($datetime)) {
        return '-';
    }
    $bulan = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];
    $ts = strtotime($datetime);
    return date('d', $ts) . ' ' . $bulan[(int) date('n', $ts)] . ' ' . date('Y H:i', $ts);
}

/**
 * Format durasi pengerjaan (detik) ke "M menit S detik".
 * Dari timer maju di kerjakan_tes.php (kolom durasi_detik hasil_test).
 */
function formatDurasi(?int $detik): string
{
    $detik = max(0, (int) $detik);
    if ($detik === 0) {
        return '-';
    }
    $m = intdiv($detik, 60);
    $s = $detik % 60;
    return ($m > 0 ? $m . ' menit ' : '') . $s . ' detik';
}

/**
 * Validasi apakah string merupakan angka desimal nilai yang valid (0-100
 * atau sesuai total bobot). Dipakai saat validasi input bobot soal.
 */
function isValidDecimal($value): bool
{
    return is_numeric($value) && (float) $value >= 0;
}

/**
 * Generate nama file unik untuk upload (thumbnail berita, dsb).
 */
function generateUniqueFileName(string $originalName): string
{
    $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    return uniqid('img_', true) . '.' . $ext;
}

function setFlash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash(): ?array
{
    if (empty($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}
