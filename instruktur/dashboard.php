<?php
require_once __DIR__ . '/../includes/bootstrap.php';
requireAuthLogin(); // Harus login (Admin atau Instruktur)

// Jika Admin maksud masuk sini, lempar ke dashboard admin
if (isAdmin()) {
    header('Location: ' . BASE_URL . '/admin/dashboard.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Dashboard Instruktur - VR Learning</title>
    <style>
        body { font-family: 'Segoe UI', sans-serif; background: #f4f6f9; margin: 0; }
        .navbar { background: #1e293b; color: white; padding: 15px 30px; display: flex; justify-content: space-between; align-items: center; }
        .navbar h3 { margin: 0; }
        .navbar a { color: #94a3b8; text-decoration: none; margin-left: 15px; }
        .navbar a:hover { color: white; }
        .container { padding: 30px; }
        .card-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 20px; margin-top: 20px; }
        .card { background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 5px rgba(0,0,0,0.05); border-left: 5px solid #0ea5e9; }
        .card h4 { margin-top: 0; color: #0c4a6e; }
        .card p { font-size: 14px; color: #64748b; }
    </style>
</head>
<body>
    <div class="navbar">
        <h3>Dashboard Instruktur</h3>
        <div>
            <span style="color: #94a3b8; margin-right: 10px;">Halo, <?= escapeOutput($_SESSION['user_nama']) ?></span>
            <a href="<?= BASE_URL ?>/auth/logout.php">Logout</a>
        </div>
    </div>

    <div class="container">
        <h2>Selamat Datang, <?= escapeOutput($_SESSION['user_nama']) ?></h2>
        <p>Anda dapat memantau data peserta dan hasil pembelajaran VR Literasi Digital.</p>

        <div class="card-grid">
            <div class="card">
                <h4>📋 Lihat Kasus VR</h4>
                <p>Tinjau narasi simulasi literasi digital yang digunakan.</p>
                <a href="<?= BASE_URL ?>/admin/kelola_kasus.php">Lihat Data →</a>
            </div>
            <div class="card">
                <h4>📝 Lihat Bank Soal</h4>
                <p>Tinjau soal ujian berbasis indikator Facione.</p>
                <a href="<?= BASE_URL ?>/admin/kelola_soal.php">Lihat Data →</a>
            </div>
            <div class="card">
                <h4>🎓 Data & Skor Peserta</h4>
                <p>Lihat data peserta, riwayat tes, dan skor indikator berpikir kritis.</p>
                <a href="<?= BASE_URL ?>/admin/data_peserta.php">Lihat Data →</a>
            </div>
        </div>
    </div>
</body>
</html>