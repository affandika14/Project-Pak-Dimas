<?php
require_once __DIR__ . '/../includes/bootstrap.php';
requireAuthLogin(); // Admin & Instruktur boleh akses

 $daftarPeserta = getAllPesertaAdmin();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Peserta - VR Learning</title>
    <style>
        body { font-family: 'Segoe UI', sans-serif; background: #f4f6f9; margin: 0; }
        .navbar { background: #1e293b; color: white; padding: 15px 30px; display: flex; justify-content: space-between; align-items: center; }
        .navbar h3 { margin: 0; }
        .navbar a { color: #94a3b8; text-decoration: none; margin-left: 15px; }
        .navbar a:hover { color: white; }
        .container { padding: 30px; }
        .card { background: white; padding: 25px; border-radius: 8px; box-shadow: 0 2px 5px rgba(0,0,0,0.05); overflow-x: auto; }
        h2 { margin-top: 0; color: #1e293b; }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; font-size: 14px; }
        th, td { padding: 12px 15px; text-align: left; border-bottom: 1px solid #e2e8f0; }
        th { background: #f8fafc; color: #475569; font-weight: 600; }
        tr:hover { background: #f1f5f9; }
        .badge-univ { background: #eff6ff; color: #1d4ed8; padding: 4px 8px; border-radius: 4px; font-size: 12px; font-weight: 500; }
    </style>
</head>
<body>
    <div class="navbar">
        <h3>VR Learning Dashboard</h3>
        <div>
            <span style="color: #94a3b8; margin-right: 10px;">Halo, <?= escapeOutput($_SESSION['user_nama']) ?> <span style="background: #2563eb; color: white; padding: 3px 8px; border-radius: 12px; font-size: 12px;"><?= ucfirst($_SESSION['user_role']) ?></span></span>
            <a href="<?= BASE_URL ?>/dashboard/index.php">Dashboard</a>
            <a href="<?= BASE_URL ?>/auth/logout.php">Logout</a>
        </div>
    </div>

    <div class="container">
        <div class="card">
            <h2>Data Sesi Peserta</h2>
            <p>Daftar sesi/kunjungan mahasiswa yang mengisi data diri. <br><small><i>Catatan: 1 baris = 1 sesi masuk (NIM boleh berulang jika mahasiswa membuka aplikasi berkali-kali).</i></small></p>
            
            <table>
                <thead>
                    <tr>
                        <th>ID Sesi</th>
                        <th>Nama Lengkap</th>
                        <th>NIM</th>
                        <th>Universitas</th>
                        <th>Waktu Sesi Dibuat</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($daftarPeserta)): ?>
                        <tr>
                            <td colspan="5" style="text-align:center; padding: 30px; color: #64748b;">Belum ada data peserta yang masuk.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($daftarPeserta as $p): ?>
                        <tr>
                            <td><?= $p['id'] ?></td>
                            <td><strong><?= escapeOutput($p['nama_lengkap']) ?></strong></td>
                            <td><?= escapeOutput($p['nim']) ?></td>
                            <td><span class="badge-univ"><?= escapeOutput($p['universitas']) ?></span></td>
                            <td><?= date('d M Y - H:i', strtotime($p['created_at'])) ?></td>
                            <td>
    <a href="<?= BASE_URL ?>/dashboard/detail_peserta.php?id=<?= $p['id'] ?>" style="color: #2563eb; text-decoration: none; font-weight: bold;">
        📊 Lihat Skor
    </a>
</td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>