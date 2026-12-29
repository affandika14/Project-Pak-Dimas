<?php
/**
 * peserta/literasi.php
 * -----------------------------------------------------------------
 * Halaman yang tampil TEPAT SETELAH siswa mengisi Nama Lengkap + NIM.
 * Menampilkan ringkasan tujuan Literasi Digital.
 * Tombol "Lanjut" LANGSUNG membuka jenis tes pertama (Pretest).
 * -----------------------------------------------------------------
 */
require_once __DIR__ . '/../includes/bootstrap.php';

// Guard: hanya bisa diakses jika sudah isi Nama+NIM di sesi ini.
 $peserta = requirePesertaSession();

 $literasi = getLiterasiDigitalAktif();
 $judul  = $literasi['judul']  ?? 'Literasi Digital';
 $konten = $literasi['konten'] ?? 'Literasi digital adalah kemampuan memahami, menggunakan, dan menyaring informasi digital secara kritis dan bertanggung jawab.';

// Alur linear: siswa TIDAK memilih tes sendiri. Tombol "Lanjut" langsung
// membuka jenis tes pertama (Pretest, berdasarkan urutan terkecil).
 $tesPertama = getFirstActiveJenisTest();
 $urlLanjut = $tesPertama
    ? BASE_URL . '/peserta/mulai_tes.php?jenis_test_id=' . (int) $tesPertama['id']
    : BASE_URL . '/peserta/tes.php'; // fallback jika belum ada jenis tes aktif sama sekali
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= escapeOutput($judul) ?> - <?= escapeOutput(APP_NAME) ?></title>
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
        <!-- Menggunakan xr-content (tanpa card) agar teks besar langsung terbaca -->
        <section class="xr-content">
            <span class="xr-badge">Halo, <?= escapeOutput($peserta['nama_lengkap']) ?></span>
            <h1 class="xr-heading"><?= escapeOutput($judul) ?></h1>
            <p class="xr-body"><?= escapeOutput($konten) ?></p>

            <a href="<?= escapeOutput($urlLanjut) ?>" class="xr-btn xr-btn-primary xr-btn-center">Mulai</a>
        </section>
    </main>

    <script src="<?= BASE_URL ?>/assets/js/peserta.js"></script>
    <?php $target_page_title = $judul; require_once __DIR__ . '/../includes/splash.php'; ?>
</body>
</html>