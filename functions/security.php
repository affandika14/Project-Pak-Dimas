<?php
/**
 * functions/security.php
 * -----------------------------------------------------------------
 * Fungsi keamanan reusable: CSRF token, security header dasar,
 * autentikasi (Admin & Instruktur), serta pengecekan role/session.
 * -----------------------------------------------------------------
 */

/**
 * Menerapkan security header dasar di setiap response.
 */
function applySecurityHeaders(): void
{
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('X-XSS-Protection: 1; mode=block');
    header('Referrer-Policy: strict-origin-when-cross-origin');
}

/**
 * Membuat & menyimpan CSRF token di session jika belum ada,
 * lalu mengembalikan token tersebut untuk disisipkan ke form.
 */
function generateCsrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Memvalidasi CSRF token yang dikirim form/AJAX dengan yang ada di session.
 */
function verifyCsrfToken(?string $token): bool
{
    if (empty($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Cetak <input type="hidden"> berisi CSRF token, siap dipakai di form.
 */
function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' . escapeOutput(generateCsrfToken()) . '">';
}

/**
 * Proses login gabungan. Mengecek tabel admin dulu, jika tidak ketemu cek tabel instruktur.
 * Menyimpan data ke session dengan key yang seragam (user_id, user_role, dll).
 */
function loginUser(string $username, string $password): bool
{
    $conn = getConnection();

    // 1. Cek di tabel Admin
    $stmt = mysqli_prepare($conn, "SELECT id, username, password, nama_lengkap FROM admin WHERE username = ? AND status = 'aktif'");
    mysqli_stmt_bind_param($stmt, 's', $username);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $admin = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);

    if ($admin && password_verify($password, $admin['password'])) {
        $_SESSION['user_id'] = $admin['id'];
        $_SESSION['user_username'] = $admin['username'];
        $_SESSION['user_nama'] = $admin['nama_lengkap'];
        $_SESSION['user_role'] = 'admin';
        session_regenerate_id(true);
        return true;
    }

    // 2. Cek di tabel Instruktur
    $stmt2 = mysqli_prepare($conn, "SELECT id, username, password, nama_lengkap FROM instruktur WHERE username = ? AND status = 'aktif'");
    mysqli_stmt_bind_param($stmt2, 's', $username);
    mysqli_stmt_execute($stmt2);
    $result2 = mysqli_stmt_get_result($stmt2);
    $instruktur = mysqli_fetch_assoc($result2);
    mysqli_stmt_close($stmt2);

    if ($instruktur && password_verify($password, $instruktur['password'])) {
        $_SESSION['user_id'] = $instruktur['id'];
        $_SESSION['user_username'] = $instruktur['username'];
        $_SESSION['user_nama'] = $instruktur['nama_lengkap'];
        $_SESSION['user_role'] = 'instruktur';
        session_regenerate_id(true);
        return true;
    }

    return false;
}

/**
 * Cek apakah user sedang login (role apa pun: admin/instruktur).
 * Disesuaikan untuk membaca key session unified (user_id).
 */
function isLoggedIn(): bool
{
    return !empty($_SESSION['user_id']);
}

/**
 * Cek apakah user yang login adalah Admin.
 */
function isAdmin(): bool
{
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
}

/**
 * Guard: Memastikan user yang mengakses halaman sedang login dengan role
 * tertentu. Jika tidak, redirect ke halaman login.
 */
function requireRole(string $role): void
{
    if (!isLoggedIn() || ($_SESSION['user_role'] ?? '') !== $role) {
        redirectTo(BASE_URL . '/auth/login.php');
        exit;
    }
}

/**
 * Guard: Khusus Admin. Jika bukan admin, lempar ke login.
 */
function requireAdminLogin(): void
{
    requireRole('admin');
}

/**
 * Guard: Harus login (Admin atau Instruktur boleh).
 */
function requireAuthLogin(): void
{
    if (!isLoggedIn()) {
        redirectTo(BASE_URL . '/auth/login.php');
        exit;
    }
}

/**
 * Proses Logout
 */
function logoutUser(): void
{
    $_SESSION = [];
    session_destroy();
    redirectTo(BASE_URL . '/auth/login.php');
    exit;
}