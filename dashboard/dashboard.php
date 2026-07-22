<?php
require_once __DIR__ . '/../includes/bootstrap.php';

// Guard: Wajib login (Admin atau Instruktur boleh)
requireAuthLogin();

 $nama = $_SESSION['user_nama'];
 $role = $_SESSION['user_role']; // 'admin' atau 'instruktur'
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - <?= ucfirst($role) ?></title>
    <style>
        body { font-family: sans-serif; background: #f4f6f9; margin: 0; }
        .navbar { background: #1e293b; color: white; padding: 15px 30px; display: flex; justify-content: space-between; align-items: center; }
        .navbar h3 { margin: 0; }
        .navbar a { color: #94a3b8; text-decoration: none; margin-left: 15px; }
        .navbar a:hover { color: white; }
        .container { padding: 30px; }
        .card-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; margin-top: 20px; }
        .card { background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 5px rgba(0,0,0,0.05); }
        .card h4 { margin-top: 0; color: #2563eb; }
        .card p { font-size: 14px; color: #64748b; }
        .badge { background: #2563eb; color: white; padding: 3px 8px; border-radius: 12px; font-size: 12px; }
    </style>
</head>
<body>
    <div class="navbar">
        <h3>VR Learning Dashboard</h3>
        <div>
            <span style="color: #94a3b8; margin-right: 10px;">Halo, <?= escapeOutput($nama) ?> <span class="badge"><?= ucfirst($role) ?></span></span>
            <a href="<?= BASE_URL ?>/auth/logout.php">Logout</a>
        </div>
    </div>

    <div class="container">
        <h2>Selamat Datang, <?= escapeOutput($nama) ?></h2>
        <p>Kelola konten pembelajaran VR Literasi Digital.</p>

        <div class="card-grid">
            <?php if (isAdmin()): ?>
                <!-- Menu Khusus Admin (Full Access) -->
                <div class="card">
                    <h4>Kelola Kasus VR</h4>
                    <p>Tambah, edit, atau hapus narasi simulasi literasi digital.</p>
                    <a href="<?= BASE_URL ?>/admin/kelola_kasus.php">Buka Menu →</a>
                </div>
                <div class="card">
                    <h4>Kelola Bank Soal</h4>
                    <p>Buat soal ujian berbasis indikator Facione & Kasus VR.</p>
                    <a href="<?= BASE_URL ?>/admin/kelola_soal.php">Buka Menu →</a>
                </div>
                <div class="card">
                    <h4>Data Peserta</h4>
                    <p>Lihat daftar peserta yang mengisi sesi pembelajaran.</p>
                    <a href="<?= BASE_URL ?>/admin/data_peserta.php">Buka Menu →</a>
                </div>
            <?php else: ?>
                <!-- Menu Khusus Instruktur (Read-Only View) -->
                <div class="card">
                    <h4>Lihat Kasus VR</h4>
                    <p>Tinjau narasi simulasi yang akan dilihat mahasiswa.</p>
                    <a href="<?= BASE_URL ?>/admin/kelola_kasus.php">Lihat Data →</a>
                </div>
                <div class="card">
                    <h4>Lihat Bank Soal</h4>
                    <p>Tinjau soal ujian berbasis indikator Facione.</p>
                    <a href="<?= BASE_URL ?>/admin/kelola_soal.php">Lihat Data →</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>