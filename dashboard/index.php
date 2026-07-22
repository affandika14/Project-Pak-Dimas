<?php
require_once __DIR__ . '/../includes/bootstrap.php';
requireAuthLogin(); // Harus login (Admin atau Instruktur)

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
        body { font-family: 'Segoe UI', sans-serif; background: #f4f6f9; margin: 0; }
        .navbar { background: #1e293b; color: white; padding: 15px 30px; display: flex; justify-content: space-between; align-items: center; }
        .navbar h3 { margin: 0; font-size: 18px; }
        .navbar a { color: #94a3b8; text-decoration: none; margin-left: 15px; font-size: 14px; }
        .navbar a:hover { color: white; }
        .container { padding: 30px; max-width: 1200px; margin: 0 auto; }
        .card-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 20px; margin-top: 20px; }
        .card { background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 5px rgba(0,0,0,0.05); border-top: 4px solid #2563eb; }
        .card h4 { margin-top: 0; color: #1e293b; font-size: 18px; }
        .card p { font-size: 14px; color: #64748b; margin-bottom: 15px; }
        .card a { color: #2563eb; text-decoration: none; font-weight: 600; font-size: 14px; }
        .card a:hover { text-decoration: underline; }
        .badge-role { background: #0ea5e9; color: white; padding: 4px 10px; border-radius: 12px; font-size: 12px; font-weight: bold; text-transform: uppercase; }
    </style>
</head>
<body>
    <div class="navbar">
        <h3>VR Learning System</h3>
        <div>
            <span style="color: #94a3b8; margin-right: 10px;">Halo, <?= escapeOutput($nama) ?> <span class="badge-role"><?= $role ?></span></span>
            <a href="<?= BASE_URL ?>/auth/logout.php">Logout</a>
        </div>
    </div>

    <div class="container">
        <h2>Selamat Datang, <?= escapeOutput($nama) ?></h2>
        <p>Kelola konten dan pantau data pembelajaran VR Literasi Digital.</p>

        <div class="card-grid">
            <!-- Menu Kasus VR -->
            <div class="card">
                <h4>📋 Kasus Simulasi VR</h4>
                <p>Tinjau narasi simulasi literasi digital (Hoaks, Phishing, dll).</p>
                <?php if (isAdmin()): ?>
                    <a href="<?= BASE_URL ?>/dashboard/kelola_kasus.php">Kelola Kasus →</a>
                <?php else: ?>
                    <a href="<?= BASE_URL ?>/dashboard/kelola_kasus.php">Lihat Data →</a>
                <?php endif; ?>
            </div>

            <!-- Menu Bank Soal -->
            <div class="card">
                <h4>📝 Bank Soal (Facione)</h4>
                <p>Tinjau soal ujian berbasis indikator berpikir kritis.</p>
                <?php if (isAdmin()): ?>
                    <a href="<?= BASE_URL ?>/dashboard/kelola_soal.php">Kelola Soal →</a>
                <?php else: ?>
                    <a href="<?= BASE_URL ?>/dashboard/kelola_soal.php">Lihat Data →</a>
                <?php endif; ?>
            </div>

            <!-- Menu Data Peserta -->
            <div class="card">
                <h4>🎓 Data & Skor Peserta</h4>
                <p>Lihat data peserta, riwayat tes, dan skor indikator berpikir kritis.</p>
                <a href="<?= BASE_URL ?>/dashboard/data_peserta.php">Lihat Data Peserta →</a>
            </div>

            <div class="card">
                <h4>📰 Berita Kasus (PBL)</h4>
                <p>Kelola berita simulasi untuk Scene 4 & tentukan status kebenarannya (Hoaks/Valid).</p>
                <a href="<?= BASE_URL ?>/dashboard/kelola_berita.php">Kelola Berita →</a>
            </div>
        </div>
    </div>
</body>
</html>