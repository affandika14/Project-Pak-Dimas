<?php
/**
 * peserta/selesai_penelitian.php
 * -----------------------------------------------------------------
 * Halaman PENUTUP seluruh rangkaian penelitian (Scene 1 - Scene 12).
 * Tampil setelah peserta menyelesaikan Scene 12 (Evaluation & Research
 * Analytics Dashboard) dan menekan "Kirim Data Penelitian".
 *
 * Sesuai dokumen desain skenario:
 *   "Kemudian muncul: Terima kasih telah berpartisipasi."
 *   Output akhir: Research Dataset tersimpan, status penelitian selesai.
 *
 * Guard: hanya bisa diakses jika peserta memang sudah menyelesaikan
 * Scene 12 (ditandai session 'scene12_result_id'). Jika belum ada,
 * peserta dianggap belum menyelesaikan alur dan diarahkan kembali.
 * -----------------------------------------------------------------
 */
require_once __DIR__ . '/../includes/bootstrap.php';

$peserta = requirePesertaSession();

if (empty($_SESSION['scene12_result_id'])) {
    redirectTo(BASE_URL . '/peserta/scene12_result.php');
}

$namaLengkap = $peserta['nama_lengkap'];

// Bersihkan seluruh jejak session perjalanan skenario (Scene 1-12) karena
// penelitian untuk sesi/kunjungan ini sudah resmi selesai. Data yang sudah
// tersimpan di database (hasil_test, decisions, scene8_reflection,
// scene10_self_eval, scene11_closure, scene12_result, dst) tetap utuh —
// yang dibersihkan hanya penanda progres di session, bukan datanya.
unset(
    $_SESSION['scene12_result_id'],
    $_SESSION['scene11_result'],
    $_SESSION['scene11_closure_id'],
    $_SESSION['scene10_eval_completed'],
    $_SESSION['current_berita_id']
);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Penelitian Selesai - <?= escapeOutput(APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/xr-ui.css">
    <style>
        .selesai-icon {
            font-size: 72px;
            margin-bottom: 16px;
        }
    </style>
</head>
<body>
    <main class="xr-screen">
        <section class="xr-card">
            <div class="selesai-icon">🎉</div>
            <span class="xr-badge">Penelitian Selesai</span>
            <h1 class="xr-heading">Terima Kasih, <?= escapeOutput($namaLengkap) ?>!</h1>
            <p class="xr-body">
                Terima kasih telah berpartisipasi dalam simulasi pembelajaran
                berbasis Virtual Reality ini. Seluruh data pembelajaran dan
                penelitian Anda telah berhasil tersimpan.
            </p>
            <p class="xr-body" style="margin-top: 16px; color:#64748b; font-size: 18px;">
                Anda boleh melepas headset. Sampai jumpa di sesi berikutnya!
            </p>
        </section>
    </main>
<?php $target_page_title = "Penelitian Selesai"; require_once __DIR__ . '/../includes/splash.php'; ?>
</body>
</html>