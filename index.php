<?php
/**
 * index.php
 * -----------------------------------------------------------------
 * Entry point aplikasi. Halaman ini akan diakses oleh Unity/Vuplex
 * WebView sebagai halaman pertama yang tampil ke siswa.
 *
 * Saat ini (Tahap 1) modul peserta belum dibangun, sehingga file ini
 * hanya menampilkan halaman placeholder inisialisasi project.
 * Pada Tahap 4, baris redirect ke peserta/index.php akan diaktifkan.
 * -----------------------------------------------------------------
 */
require_once __DIR__ . '/includes/bootstrap.php';

// Nanti (Tahap 4): redirectTo(BASE_URL . '/peserta/index.php');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= escapeOutput(APP_NAME) ?></title>
</head>
<body style="font-family: Arial, sans-serif; max-width:640px; margin:60px auto; line-height:1.6;">
    <h1><?= escapeOutput(APP_NAME) ?></h1>
    <p>Struktur project & database berhasil diinisialisasi (Tahap 1).</p>
    <ul>
        <li>Modul Login Admin/Instruktur: Tahap 2</li>
        <li>Modul Admin: Tahap 3</li>
        <li>Modul Peserta (VR UI): Tahap 4</li>
        <li>Modul Instruktur: Tahap 5</li>
    </ul>
</body>
</html>
