<?php
/**
 * peserta/scene10_result.php
 * -----------------------------------------------------------------
 * Scene 10 Result: Menampilkan N-Gain, Perbandingan Pretest vs Posttest,
 * dan Summary Perjalanan Belajar sebelum masuk Scene 11 (Closure).
 * -----------------------------------------------------------------
 */
require_once __DIR__ . '/../includes/bootstrap.php';

 $peserta = requirePesertaSession();

// Guard: Pastikan Posttest sudah selesai
 $pesertaId = (int) $peserta['id'];
 $posttestData = getLatestFinishedPosttest($pesertaId);
 $pretestData = getLatestFinishedPretest($pesertaId);
 $srlPlan = getActiveSrlPlan($pesertaId);

if (!$posttestData || !$pretestData || !$srlPlan) {
    die("Data Posttest, Pretest, atau SRL Plan tidak ditemukan. Harap kerjakan Posttest terlebih dahulu.");
}

// Hitung N-Gain (Dengan penanganan kasus ekstrem)
 $maxScore = 100.0; // Asumsi skor maksimal tes adalah 100
 $pretestScore = (float) $pretestData['nilai'];
 $posttestScore = (float) $posttestData['nilai'];
 $gain = $posttestScore - $pretestScore;

// KASUS 1: Jika Pretest sudah Sempurna (100), N-Gain tidak bisa dihitung (pembagi = 0)
if ($pretestScore >= $maxScore) {
    $nGain = 0;
    $nGainCategory = "Pretest Sempurna (Tidak dapat dihitung)";
} 
// KASUS 2: Jika Posttest lebih rendah dari Pretest (Regresi)
elseif ($posttestScore < $pretestScore) {
    $nGain = 0; // N-Gain dipaksa 0 karena tidak ada peningkatan (gain negatif)
    $nGainCategory = "Regresi (Skor Menurun)";
} 
// KASUS 3: Perhitungan Normal (Hake & Meltzer)
else {
    $nGain = $gain / ($maxScore - $pretestScore);
    if ($nGain >= 0.70) {
        $nGainCategory = "Tinggi";
    } elseif ($nGain >= 0.30) {
        $nGainCategory = "Sedang";
    } else {
        $nGainCategory = "Rendah";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hasil Evaluasi Akhir - <?= escapeOutput(APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/xr-ui.css?v=12">
    <style>
        .result-card { background: #ffffff; padding: 32px; border-radius: 20px; box-shadow: 0 4px 12px rgba(0,0,0,0.05); text-align: left; margin-bottom: 32px; }
        .progress-bar-container { margin-bottom: 24px; }
        .progress-label { font-size: 20px; font-weight: 600; color: #0f172a; margin-bottom: 8px; display: flex; justify-content: space-between;}
        .progress-track { width: 100%; height: 24px; background: #e2e8f0; border-radius: 12px; overflow: hidden; position: relative; }
        .progress-fill-pre { height: 100%; background: #94a3b8; border-radius: 12px; position: absolute; top:0; left:0; }
        .progress-fill-post { height: 100%; background: #2563eb; border-radius: 12px; position: absolute; top:0; left:0; }
        .n-gain-box { text-align: center; background: linear-gradient(135deg, #1e3a8a, #3b82f6); color: white; padding: 40px; border-radius: 24px; margin-bottom: 32px; }
    </style>
</head>
<body>
    <main class="xr-screen">
        <section class="xr-content" style="text-align: center;">
            <span class="xr-badge">Hasil Evaluasi Akhir (Scene 10)</span>
            <h1 class="xr-heading">Perjalanan Belajar Anda</h1>
            <p class="xr-body">Berikut adalah perkembangan kemampuan berpikir kritis Anda dari awal hingga akhir simulasi VR.</p>

            <!-- N-Gain Box -->
            <div class="n-gain-box">
                <h2 style="font-size: 24px; margin-bottom: 8px;">Normalized Gain (N-Gain)</h2>
                <div style="font-size: 64px; font-weight: 800;"><?= number_format($nGain, 2) ?></div>
                <div style="font-size: 28px; font-weight: 600; margin-top: 8px; background: rgba(255,255,255,0.2); padding: 8px 16px; border-radius: 12px; display: inline-block;">
                    Kategori: <?= $nGainCategory ?>
                </div>
            </div>

            <!-- Skor Global -->
            <div class="result-card">
                <h3 style="margin-bottom: 24px; text-align: center;">📊 Perbandingan Skor Global</h3>
                <div style="display: flex; justify-content: space-around; font-size: 24px; font-weight: 800; text-align: center;">
                    <div><div style="color:#64748b;">Pretest</div><div><?= $pretestScore ?></div></div>
                    <div><div style="color:#16a34a;">Target</div><div><?= escapeOutput($srlPlan['target_skor']) ?></div></div>
                    <div><div style="color:#2563eb;">Posttest</div><div><?= $posttestScore ?></div></div>
                </div>
            </div>

            <!-- Indikator Facione Progress -->
            <div class="result-card">
                <h3 style="margin-bottom: 24px; text-align: center;">🧠 Perkembangan Indikator Facione</h3>
                <?php 
                $indicators = [
                    'Interpretation' => ['label' => 'Interpretasi', 'pre' => $pretestData['skor_interpretation'], 'post' => $posttestData['skor_interpretation']],
                    'Analysis'       => ['label' => 'Analisis', 'pre' => $pretestData['skor_analysis'], 'post' => $posttestData['skor_analysis']],
                    'Evaluation'     => ['label' => 'Evaluasi', 'pre' => $pretestData['skor_evaluation'], 'post' => $posttestData['skor_evaluation']],
                    'Inference'      => ['label' => 'Inferensi', 'pre' => $pretestData['skor_inference'], 'post' => $posttestData['skor_inference']],
                    'Explanation'    => ['label' => 'Explanation', 'pre' => $pretestData['skor_explanation'], 'post' => $posttestData['skor_explanation']]
                ];

                foreach ($indicators as $key => $val): 
                    $preWidth = ($val['pre'] / 20) * 100; // Jika bobot max per indikator = 20
                    $postWidth = ($val['post'] / 20) * 100;
                ?>
                <div class="progress-bar-container">
                    <div class="progress-label">
                        <span><?= $val['label'] ?></span>
                        <span>Pre: <?= $val['pre'] ?> ➡️ Post: <?= $val['post'] ?></span>
                    </div>
                    <div class="progress-track">
                        <div class="progress-fill-pre" style="width: <?= $preWidth ?>%;"></div>
                        <div class="progress-fill-post" style="width: <?= $postWidth ?>%;"></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <a href="<?= BASE_URL ?>/peserta/scene11_closure.php" class="xr-btn xr-btn-primary xr-btn-center" style="margin-top: 40px;">
                Lanjut ke Penutupan & Sertifikat (Scene 11)
            </a>

        </section>
    </main>
    <?php $target_page_title = "Hasil Evaluasi Akhir"; require_once __DIR__ . '/../includes/splash.php'; ?>
</body>
</html>