<?php
require_once __DIR__ . '/../includes/bootstrap.php';
requireAuthLogin(); // Admin & Instruktur boleh akses

 $pesertaId = (int) ($_GET['id'] ?? 0);
 $peserta = getPesertaById($pesertaId);

if (!$peserta) {
    setFlash('error', 'Data peserta tidak ditemukan.');
    header('Location: ' . BASE_URL . '/admin/data_peserta.php');
    exit;
}

 $riwayatTes = getRiwayatTesByPesertaId($pesertaId);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Detail Peserta - <?= escapeOutput($peserta['nama_lengkap']) ?></title>
    <style>
        body { font-family: 'Segoe UI', sans-serif; background: #f4f6f9; margin: 0; }
        .navbar { background: #1e293b; color: white; padding: 15px 30px; display: flex; justify-content: space-between; align-items: center; }
        .navbar h3 { margin: 0; font-size: 18px; }
        .navbar a { color: #94a3b8; text-decoration: none; margin-left: 15px; }
        .navbar a:hover { color: white; }
        .container { padding: 30px; max-width: 1000px; margin: 0 auto; }
        .card { background: white; padding: 25px; border-radius: 8px; box-shadow: 0 2px 5px rgba(0,0,0,0.05); margin-bottom: 25px; }
        h2 { margin-top: 0; color: #1e293b; }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; font-size: 14px; }
        th, td { padding: 12px 15px; text-align: left; border-bottom: 1px solid #e2e8f0; }
        th { background: #f8fafc; color: #475569; font-weight: 600; }
        .badge-success { background: #dcfce7; color: #166534; padding: 4px 10px; border-radius: 12px; font-weight: bold; }
        .badge-running { background: #fef9c3; color: #854d0e; padding: 4px 10px; border-radius: 12px; font-weight: bold; }
        .facione-score { font-size: 13px; color: #475569; }
    </style>
</head>
<body>
    <div class="navbar">
        <h3>Detail Peserta</h3>
        <div>
            <a href="<?= BASE_URL ?>/admin/data_peserta.php">← Kembali ke Data Peserta</a>
            <a href="<?= BASE_URL ?>/auth/logout.php" style="margin-left:20px">Logout</a>
        </div>
    </div>

    <div class="container">
        <!-- Info Profile -->
        <div class="card">
            <h2>Profil Peserta</h2>
            <table>
                <tr><th width="200">Nama Lengkap</th><td><?= escapeOutput($peserta['nama_lengkap']) ?></td></tr>
                <tr><th>NIM</th><td><?= escapeOutput($peserta['nim']) ?></td></tr>
                <tr><th>Universitas</th><td><?= escapeOutput($peserta['universitas']) ?></td></tr>
                <tr><th>Waktu Sesi Dibuat</th><td><?= date('d M Y - H:i', strtotime($peserta['created_at'])) ?></td></tr>
            </table>
        </div>

        <!-- Riwayat Tes & Skor -->
        <div class="card">
            <h2>Riwayat Tes & Skor Indikator</h2>
            <?php if (empty($riwayatTes)): ?>
                <p style="color:#64748b;">Peserta ini belum memiliki riwayat pengerjaan tes.</p>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>Jenis Tes</th>
                            <th>Status</th>
                            <th>Waktu Mulai</th>
                            <th>Waktu Selesai</th>
                            <th>Total Nilai</th>
                            <th>Skor Indikator Facione</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($riwayatTes as $rt): ?>
                        <tr>
                            <td><strong><?= escapeOutput($rt['nama_jenis']) ?></strong></td>
                            <td>
                                <?php if ($rt['status'] === 'selesai'): ?>
                                    <span class="badge-success">Selesai</span>
                                <?php else: ?>
                                    <span class="badge-running">Berjalan</span>
                                <?php endif; ?>
                            </td>
                            <td><?= date('d M Y H:i', strtotime($rt['waktu_mulai'])) ?></td>
                            <td><?= $rt['waktu_selesai'] ? date('d M Y H:i', strtotime($rt['waktu_selesai'])) : '-' ?></td>
                            <td><strong><?= number_format((float)$rt['nilai'], 2) ?></strong></td>
                            <td class="facione-score">
                                Int: <?= number_format((float)$rt['skor_interpretation'], 1) ?> <br>
                                Ana: <?= number_format((float)$rt['skor_analysis'], 1) ?> <br>
                                Eva: <?= number_format((float)$rt['skor_evaluation'], 1) ?> <br>
                                Inf: <?= number_format((float)$rt['skor_inference'], 1) ?> <br>
                                Exp: <?= number_format((float)$rt['skor_explanation'], 1) ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>