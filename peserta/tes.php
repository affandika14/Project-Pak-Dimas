<?php
/**
 * peserta/tes.php
 * -----------------------------------------------------------------
 * Daftar Tes (generik untuk semua jenis tes: Pretest, Main Test,
 * Post Test, dst — diambil dari tabel jenis_test, bukan hardcode).
 * Tombol tiap jenis tes:
 *   - "Mulai"      jika belum ada attempt yang sedang berjalan
 *   - "Lanjutkan"  jika ada attempt berstatus 'berjalan' (cegah
 *                  mulai ulang di tengah pengerjaan, bukan larangan
 *                  permanen mengulang tes di kunjungan lain)
 * -----------------------------------------------------------------
 */
require_once __DIR__ . '/../includes/bootstrap.php';

$peserta = requirePesertaSession();
$daftarJenisTes = getActiveJenisTest();

foreach ($daftarJenisTes as &$jenis) {
    $running = getRunningAttempt((int) $peserta['id'], (int) $jenis['id']);
    $jenis['attempt_berjalan_id'] = $running['id'] ?? null;
}
unset($jenis);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Tes - <?= escapeOutput(APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/xr-ui.css">
</head>
<body>
    <main class="xr-screen">
        <section class="xr-card">
            <span class="xr-badge">Halo, <?= escapeOutput($peserta['nama_lengkap']) ?> (NIM: <?= escapeOutput($peserta['nim']) ?>)</span>
            <h1 class="xr-heading">Daftar Tes</h1>
            <p class="xr-body">Pilih tes yang ingin kamu kerjakan.</p>

            <div class="xr-list">
                <?php foreach ($daftarJenisTes as $jenis): ?>
                    <div class="xr-list-item">
                        <div>
                            <div class="xr-list-item-title"><?= escapeOutput($jenis['nama_jenis']) ?></div>
                            <?php if (!empty($jenis['deskripsi'])): ?>
                                <div class="xr-list-item-desc"><?= escapeOutput($jenis['deskripsi']) ?></div>
                            <?php endif; ?>
                        </div>

                        <?php if ($jenis['attempt_berjalan_id']): ?>
                            <a class="xr-btn xr-btn-secondary"
                               href="<?= BASE_URL ?>/peserta/kerjakan_tes.php?attempt_id=<?= (int) $jenis['attempt_berjalan_id'] ?>">Lanjutkan</a>
                        <?php else: ?>
                            <a class="xr-btn xr-btn-primary" style="width:auto;"
                               href="<?= BASE_URL ?>/peserta/mulai_tes.php?jenis_test_id=<?= (int) $jenis['id'] ?>">Mulai</a>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>

                <?php if (empty($daftarJenisTes)): ?>
                    <p class="xr-body">Belum ada jenis tes yang tersedia.</p>
                <?php endif; ?>
            </div>
        </section>
    </main>
    <?php $target_page_title = "Daftar Tes"; require_once __DIR__ . '/../includes/splash.php'; ?>
</body>
</html>