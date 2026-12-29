<?php
/**
 * peserta/hasil_tes.php
 * -----------------------------------------------------------------
 * Halaman "[Jenis Tes] berhasil disimpan" — tampil setelah attempt
 * ditutup (status 'selesai'). Menampilkan nilai attempt tersebut.
 * 
 * UPDATE: Menambahkan routing spesifik untuk Posttest agar masuk
 * ke Scene 10 Result (N-Gain & Analytics) sesuai siklus Zimmerman.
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

// Normalisasi nama jenis tes untuk routing (mengatasi variasi penulisan di DB)
 $lowerNamaJenis = strtolower(trim($namaJenis));
 $isPretest = ($lowerNamaJenis === 'pretest');
 $isPosttest = ($lowerNamaJenis === 'post test' || $lowerNamaJenis === 'posttest');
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

            <?php if ($isPretest): ?>
                <!-- KONDISI 1: PRETEST -->
                <!-- Sembunyikan skor, langsung arahkan ke SRL Dashboard (Scene 3) -->
                <p class="xr-body">Jawabanmu telah tersimpan dengan baik. Motivasi belajar tidak akan terpengaruh oleh skor awal.</p>
                <div class="xr-score"><?= formatDurasi($attempt['durasi_detik'] ?? 0) ?></div>
                <p class="xr-body" style="margin-top: 16px; font-size: 20px; color: #64748b;">Lama pengerjaan pretest Anda.</p>
                
                <a href="<?= BASE_URL ?>/peserta/srl_dashboard.php" class="xr-btn xr-btn-primary xr-btn-center">
                    Lanjut ke Dashboard Belajar (Scene 3)
                </a>

            <?php elseif ($isPosttest): ?>
                <!-- KONDISI 2: POSTTEST -->
                <!-- Simpan skor sementara, arahkan ke Scene 10 Result untuk N-Gain & Evaluasi Akhir -->
                <p class="xr-body">Jawaban Posttest berhasil disimpan. Nilai kamu:</p>
                <div class="xr-score"><?= number_format((float) $attempt['nilai'], 2) ?></div>
                <p class="xr-body">Lama pengerjaan: <?= formatDurasi($attempt['durasi_detik'] ?? 0) ?></p>
                
                <p class="xr-body" style="margin-top: 16px; font-size: 20px; color: #64748b;">
                    Klik tombol di bawah untuk melihat perkembangan (N-Gain) dan evaluasi akhir perjalanan belajar Anda.
                </p>

                <a href="<?= BASE_URL ?>/peserta/scene10_result.php" class="xr-btn xr-btn-primary xr-btn-center">
                    Lihat Evaluasi Akhir & N-Gain (Scene 10)
                </a>

            <?php else: ?>
                <!-- KONDISI 3: MAIN TEST / JENIS TES LAINNYA -->
                <!-- Tampilkan skor, kembali ke Dashboard -->
                <p class="xr-body">Nilai kamu:</p>
                <div class="xr-score"><?= number_format((float) $attempt['nilai'], 2) ?></div>

                <a href="<?= BASE_URL ?>/peserta/srl_dashboard.php" class="xr-btn xr-btn-primary xr-btn-center">
                    Lanjut ke Dashboard Pembelajaran
                </a>
            <?php endif; ?>

        </section>
    </main>
    <?php $target_page_title = "Hasil Tes"; require_once __DIR__ . '/../includes/splash.php'; ?>
</body>
</html>