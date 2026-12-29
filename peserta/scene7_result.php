<?php
/**
 * peserta/scene7_result.php
 * -----------------------------------------------------------------
 * Placeholder hasil Scene 7 (Konsekuensi & Confidence).
 * Menunggu detail Scene 8 (Reflection).
 * -----------------------------------------------------------------
 */
require_once __DIR__ . '/../includes/bootstrap.php';

 $peserta = requirePesertaSession();

// Ambil data hasil Scene 7 dari session
if (!isset($_SESSION['scene7_result'])) {
    // Jika tidak ada data, lempar balik ke awal orientasi
    redirectTo(BASE_URL . '/peserta/scene4_orientasi.php');
}

 $result = $_SESSION['scene7_result'];

// Hapus session data lama agar tidak bisa replay/back button
unset($_SESSION['scene7_result']);
unset($_SESSION['scene6_result']);
unset($_SESSION['current_berita_id']);
unset($_SESSION['current_berita_truth']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hasil Simulasi - <?= escapeOutput(APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/xr-ui.css?v=9">
    <style>
        .result-card { background: #f8fafc; border: 2px solid #e2e8f0; border-radius: 24px; padding: 32px; margin-bottom: 32px; }
        .result-row { display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; font-size: 22px; }
        .result-label { font-weight: 600; color: #64748b; }
        .result-val { font-weight: 800; color: #1e293b; }
        .result-shift { font-size: 24px; font-weight: 800; }
        .shift-up { color: #16a34a; } /* Yakin meningkat */
        .shift-down { color: #dc2626; } /* Yakin menurun */
        .shift-stable { color: #2563eb; } /* Yakin stabil */
    </style>
</head>
<body>
    <main class="xr-screen">
        <section class="xr-content" style="text-align: center;">
            <div style="font-size: 72px; margin-bottom: 24px;">🏆</div>
            <h1 class="xr-heading">Simulasi Konsekuensi Selesai!</h1>
            <p class="xr-body" style="margin-bottom: 32px;">
                Anda telah menyelesaikan siklus pengambilan keputusan dan mengalami dampaknya secara langsung. Berikut adalah ringkasan evaluasi diri Anda:
            </p>

            <div class="result-card" style="text-align: left;">
                <div class="result-row">
                    <span class="result-label">Status Konsekuensi:</span>
                    <span class="result-val"><?= escapeOutput($result['consequence_status']) ?></span>
                </div>
                
                <div class="result-row" style="border-top: 2px dashed #e2e8f0; padding-top: 16px; margin-top: 16px;">
                    <span class="result-label">Keyakinan Awal (Scene 6):</span>
                    <span class="result-val"><?= (int) $result['confidence_before'] ?> / 5</span>
                </div>
                <div class="result-row">
                    <span class="result-label">Keyakinan Setelah Simulasi:</span>
                    <span class="result-val"><?= (int) $result['confidence_after'] ?> / 5</span>
                </div>
                
                <?php 
                    $before = (int) $result['confidence_before'];
                    $after = (int) $result['confidence_after'];
                    $diff = $after - $before;
                    
                    if ($diff > 0) {
                        $shiftText = "Meningkat +{$diff}";
                        $shiftClass = "shift-up";
                    } elseif ($diff < 0) {
                        $shiftText = "Menurun {$diff}";
                        $shiftClass = "shift-down";
                    } else {
                        $shiftText = "Stabil";
                        $shiftClass = "shift-stable";
                    }
                ?>
                <div class="result-row" style="margin-bottom: 0; border-top: 2px dashed #e2e8f0; padding-top: 16px; margin-top: 16px;">
                    <span class="result-label">Evaluasi Keyakinan (SRL):</span>
                    <span class="result-shift <?= $shiftClass ?>"><?= $shiftText ?></span>
                </div>
            </div>

            <p class="xr-body" style="color: #64748b; font-size: 18px; margin-bottom: 32px;">
                *Tahap Refleksi Diri (Scene 8) sedang dalam pengembangan. Sesi simulasi Anda untuk hari ini telah selesai dan tersimpan dengan aman.
            </p>

            <a href="<?= BASE_URL ?>/peserta/index.php" class="xr-btn xr-btn-secondary xr-btn-center">
                Kembali ke Halaman Utama
            </a>
        </section>
    </main>
    <?php $target_page_title = "Hasil Simulasi"; require_once __DIR__ . '/../includes/splash.php'; ?>
</body>
</html>