<?php
/**
 * peserta/dashboard.php
 * -----------------------------------------------------------------
 * PLACEHOLDER sementara. Akan dilengkapi 2 card besar (Tujuan Belajar
 * & Rencana Belajar) serta tombol "MULAI" menuju Daftar Berita pada
 * langkah pengerjaan berikutnya.
 * -----------------------------------------------------------------
 */
require_once __DIR__ . '/../includes/bootstrap.php';

$peserta = requirePesertaSession();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Pembelajaran - <?= escapeOutput(APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/xr-ui.css">
</head>
<body>
    <main class="xr-screen">
        <section class="xr-card">
            <span class="xr-badge">Halo, <?= escapeOutput($peserta['nama_lengkap']) ?></span>
            <h1 class="xr-heading">Dashboard Pembelajaran</h1>
            <p class="xr-body">Card Tujuan Belajar &amp; Rencana Belajar akan tampil di sini pada langkah berikutnya.</p>
        </section>
    </main>
    <?php $target_page_title = "Dashboard"; require_once __DIR__ . '/../includes/splash.php'; ?>
</body>
</html>