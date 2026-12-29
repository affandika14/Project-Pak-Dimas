<?php
/**
 * peserta/index.php
 * -----------------------------------------------------------------
 * Halaman pertama yang dibuka siswa (via Unity Vuplex WebView).
 * Siswa mengisi Nama Lengkap, NIM, dan Universitas.
 * -----------------------------------------------------------------
 */
require_once __DIR__ . '/../includes/bootstrap.php';

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = $_POST['csrf_token'] ?? '';

    if (!verifyCsrfToken($csrfToken)) {
        $errors[] = 'Sesi form tidak valid. Silakan muat ulang halaman.';
    }

    $namaLengkap = cleanInput($_POST['nama_lengkap'] ?? '');
    $nim         = cleanInput($_POST['nim'] ?? '');
    $universitas = cleanInput($_POST['universitas'] ?? '');

    if ($namaLengkap === '') {
        $errors[] = 'Nama Lengkap wajib diisi.';
    } elseif (mb_strlen($namaLengkap) > 150) {
        $errors[] = 'Nama Lengkap maksimal 150 karakter.';
    }

    if ($nim === '') {
        $errors[] = 'NIM wajib diisi.';
    } elseif (mb_strlen($nim) > 50) {
        $errors[] = 'NIM maksimal 50 karakter.';
    }

    if ($universitas === '') {
        $errors[] = 'Universitas wajib diisi.';
    } elseif (mb_strlen($universitas) > 150) {
        $errors[] = 'Universitas maksimal 150 karakter.';
    }

    if (empty($errors)) {
        // Kirim 3 parameter sekarang
        $pesertaId = createPesertaEntry($namaLengkap, $nim, $universitas);
        startPesertaSession($pesertaId, $namaLengkap, $nim, $universitas);

        redirectTo(BASE_URL . '/peserta/literasi.php');
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk - <?= escapeOutput(APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/xr-ui.css?v=3">
</head>
<body>
    <main class="xr-screen">
        <section class="xr-content">
            <span class="xr-badge">Selamat Datang</span>
            <h1 class="xr-heading">Isi Data Diri Kamu</h1>
            <p class="xr-body">Masukkan Nama Lengkap, NIM, dan Universitas untuk memulai pembelajaran.</p>

            <?php if (!empty($errors)): ?>
                <div class="xr-alert" style="margin-top:20px;">
                    <?php foreach ($errors as $error): ?>
                        <div><?= escapeOutput($error) ?></div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="<?= BASE_URL ?>/peserta/index.php" class="xr-form" autocomplete="off">
                <?= csrfField() ?>

                <div>
                    <label for="nama_lengkap">Nama Lengkap</label>
                    <input type="text" id="nama_lengkap" name="nama_lengkap" required maxlength="150"
                           value="<?= escapeOutput($_POST['nama_lengkap'] ?? '') ?>" autofocus>
                </div>

                <div>
                    <label for="nim">NIM</label>
                    <input type="text" id="nim" name="nim" required maxlength="50"
                           value="<?= escapeOutput($_POST['nim'] ?? '') ?>">
                </div>

                <div>
                    <label for="universitas">Universitas</label>
                    <input type="text" id="universitas" name="universitas" required maxlength="150"
                           value="<?= escapeOutput($_POST['universitas'] ?? '') ?>">
                </div>

                <button type="submit" class="xr-btn xr-btn-primary" style="margin-top: 8px;">Masuk</button>
            </form>
        </section>
    </main>

    <script src="<?= BASE_URL ?>/assets/js/peserta.js"></script>
    <?php require_once __DIR__ . '/../includes/splash.php'; ?>
</body>
</html>