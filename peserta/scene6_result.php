<?php
require_once __DIR__ . '/../includes/bootstrap.php';
 $peserta = requirePesertaSession();

 $result = $_SESSION['scene6_result'] ?? null;
if (!$result) {
    redirectTo(BASE_URL . '/peserta/scene4_orientasi.php');
}

// Hapus session ground truth setelah digunakan
unset($_SESSION['current_berita_id']);
unset($_SESSION['current_berita_truth']);
unset($_SESSION['scene6_result']);

 $isCorrect = $result['is_correct'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hasil Keputusan - <?= escapeOutput(APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/xr-ui.css?v=7">
</head>
<body>
    <main class="xr-screen">
        <section class="xr-content">
            <?php if ($isCorrect): ?>
                <span class="xr-badge" style="background: #dcfce7; color: #166534;">Keputusan Tepat!</span>
                <h1 class="xr-heading" style="color: #16a34a;">Kamu Benar!</h1>
                <p class="xr-body">Kesimpulanmu (<?= ucfirst(escapeOutput($result['kesimpulan'])) ?>) sesuai dengan verifikasi ahli. Kemampuan berpikir kritismu sangat baik dalam kasus ini.</p>
            <?php else: ?>
                <span class="xr-badge" style="background: #fee2e2; color: #b91c1c;">Perlu Evaluasi</span>
                <h1 class="xr-heading" style="color: #dc2626;">Kamu Kurang Tepat</h1>
                <p class="xr-body">Kesimpulanmu (<?= ucfirst(escapeOutput($result['kesimpulan'])) ?>) belum sesuai dengan fakta. Hal ini wajar, penting untuk terus meningkatkan kewaspadaan terhadap informasi digital.</p>
            <?php endif; ?>

            <!-- Tombol untuk melanjutkan ke Scene 7 (Simulasi Konsekuensi) -->
            <a href="#" class="xr-btn xr-btn-primary xr-btn-center" style="margin-top: 40px;">Lanjut ke Simulasi Konsekuensi</a>
        </section>
    </main>
    <?php $target_page_title = "Hasil Keputusan"; require_once __DIR__ . '/../includes/splash.php'; ?>
</body>
</html>