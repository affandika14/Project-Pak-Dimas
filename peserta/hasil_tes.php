<?php
/**
 * peserta/hasil_tes.php
 * -----------------------------------------------------------------
 * Halaman "[Jenis Tes] berhasil disimpan" — tampil setelah attempt
 * ditutup (status 'selesai'). Menampilkan nilai attempt tersebut.
 * -----------------------------------------------------------------
 */
require_once __DIR__ . '/../includes/bootstrap.php';

 $peserta = requirePesertaSession();

 $attemptId = (int) ($_GET['attempt_id'] ?? 0);
 $attempt = $attemptId > 0 ? getAttemptById($attemptId) : null;

if ($attempt === null || (int) $attempt['peserta_id'] !== (int) $peserta['id'] || $attempt['status'] !== TEST_SELESAI) {
    redirectTo(BASE_URL . '/peserta/tes.php');
}

 $jenisTest = getJenisTestById((int) $attempt['jenis_test_id']);
 $namaJenis = $jenisTest['nama_jenis'] ?? 'Tes';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hasil <?= escapeOutput($namaJenis) ?> - <?= escapeOutput(APP_NAME) ?></title>
    <!-- Tambahkan ?v=3 agar browser VR tidak cache CSS lama -->
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/xr-ui.css?v=3">
    <style>
        /* Tambahan untuk tombol rata tengah secara proporsional di layar besar */
        .xr-btn-center {
            display: block;
            width: 100%;
            max-width: 540px; /* Batasi lebar tombol agar tidak terlalu panjang di 1080px */
            margin-left: auto;
            margin-right: auto;
            margin-top: 40px; /* Jarak yang longgar ke atas */
        }
    </style>
</head>
<body>
    <main class="xr-screen">
        <!-- Menggunakan xr-content (tanpa card) agar teks besar dan rata tengah -->
        <section class="xr-content">
            <span class="xr-badge">Selesai</span>
            <h1 class="xr-heading"><?= escapeOutput($namaJenis) ?> Berhasil Disimpan</h1>
            <p class="xr-body">Nilai kamu:</p>
            <!-- GANTI BAGIAN SKOR DENGAN INI -->
<?php if (strtolower($namaJenis) === 'pretest'): ?>
    <!-- Jika PRETEST: Sembunyikan skor, langsung arahkan ke SRL -->
    <p class="xr-body">Jawabanmu telah tersimpan dengan baik.</p>
    
    <a href="<?= BASE_URL ?>/peserta/srl_dashboard.php" class="xr-btn xr-btn-primary xr-btn-center">
        Lanjut ke Dashboard Belajar
    </a>
<?php else: ?>
    <!-- Jika BUKAN PRETEST: Tampilkan skor seperti biasa -->
    <p class="xr-body">Nilai kamu:</p>
    <div class="xr-score"><?= number_format((float) $attempt['nilai'], 2) ?></div>

    <a href="<?= BASE_URL ?>/peserta/srl_dashboard.php" class="xr-btn xr-btn-primary xr-btn-center">Lanjut ke Dashboard Pembelajaran</a>
<?php endif; ?>
        </section>
    </main>
</body>
</html>