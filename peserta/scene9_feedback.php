<?php
/**
 * peserta/scene9_feedback.php
 * -----------------------------------------------------------------
 * Scene 9: Feedback & Ringkasan Hasil (Adaptive Feedback Engine).
 * Inti novelty: Feedback berubah sesuai perilaku investigasi (Domain Parsing).
 * -----------------------------------------------------------------
 */
require_once __DIR__ . '/../includes/bootstrap.php';

  $peserta = requirePesertaSession();

// Guard: Pastikan sudah melewati Scene 8 (Refleksi & Input URL)
if (!isset($_SESSION['current_berita_id']) || !isset($_SESSION['scene8_result'])) {
    // Jika belum, lempar ke Scene 4 untuk mengulang kasus dari awal
    redirectTo(BASE_URL . '/peserta/scene4_orientasi.php');
}

 $beritaId = (int) $_SESSION['current_berita_id'];
 $pesertaId = (int) $peserta['id'];
 $srlPlan = getActiveSrlPlan($pesertaId);
 $decision = getDecisionForCurrentCase($pesertaId, $beritaId);
 $pretestAttempt = getLatestFinishedPretest($pesertaId);
 $scene8Reflection = getScene8ReflectionByPesertaId($pesertaId); // Fetch Scene 8 data for domain parsing

if (!$srlPlan || !$decision || !$pretestAttempt) {
    die("Data target, keputusan, atau pretest tidak ditemukan.");
}

// =============================================================
// 1. KALKULASI ESTIMASI VR SCORE (POST AKTIVITAS)
// Rule: Pretest + 25 jika is_correct=1, Pretest + 5 jika is_correct=0
// =============================================================
 $isCorrect = (bool) $decision['is_correct'];
 $delta = $isCorrect ? 25 : 5;

 $pretestScores = [
    'Interpretation' => (float) $pretestAttempt['skor_interpretation'],
    'Analysis'       => (float) $pretestAttempt['skor_analysis'],
    'Evaluation'     => (float) $pretestAttempt['skor_evaluation'],
    'Inference'      => (float) $pretestAttempt['skor_inference'],
    'Explanation'    => (float) $pretestAttempt['skor_explanation'],
];

 $estimasiVRScores = [];
foreach ($pretestScores as $ind => $score) {
    $estimasiVRScores[$ind] = min(100, $score + $delta); // Cap at 100 max
}

// =============================================================
// 2. ADAPTIVE FEEDBACK ENGINE (DOMAIN PARSING FROM SCENE 8)
// Ini adalah Novelty utama disertasi!
// =============================================================
 $adaptiveFeedbackText = "Investigasi Anda menunjukkan effort yang baik. Pertahankan semangat belajar!";
 $adaptiveFeedbackType = "neutral";

if ($scene8Reflection) {
    $validUrls = json_decode($scene8Reflection['evidence_valid_json'] ?? '[]', true);
    $socialMediaFound = false;
    $officialSourceFound = false;

    foreach ($validUrls as $url) {
        $domain = parse_url($url, PHP_URL_HOST) ?? '';
        // Deteksi Media Sosial (Low Credibility)
        if (strpos($domain, 'facebook') !== false || strpos($domain, 'whatsapp') !== false || strpos($domain, 'instagram') !== false || strpos($domain, 'tiktok') !== false) {
            $socialMediaFound = true;
        }
        // Deteksi Sumber Resmi (High Credibility)
        if (strpos($domain, '.go.id') !== false || strpos($domain, 'kompas') !== false || strpos($domain, 'detik') !== false || strpos($domain, 'sindonews') !== false) {
            $officialSourceFound = true;
        }
    }

    if ($socialMediaFound && $officialSourceFound) {
        $adaptiveFeedbackText = "Anda menggunakan kombinasi media sosial dan sumber resmi. Berhati-hatilah dengan informasi dari media sosial, prioritas utama verifikasi fakta sebaiknya menggunakan website resmi atau portal berita.";
        $adaptiveFeedbackType = "warning";
    } elseif ($socialMediaFound) {
        $adaptiveFeedbackText = "Anda terlalu bergantung pada media sosial (Facebook/WhatsApp) sebagai bukti valid. Sumber ini sering tidak memenuhi kriteria kredibilitas objektif. Pada investigasi berikutnya, gunakan website resmi terlebih dahulu!";
        $adaptiveFeedbackType = "danger";
    } elseif ($officialSourceFound) {
        $adaptiveFeedbackText = "Strategi investigasi Anda sudah sistematis! Anda memilih portal berita resmi dan website pemerintah sebagai bukti utama. Pertahankan cara membandingkan beberapa sumber kredibel ini.";
        $adaptiveFeedbackType = "success";
    }
}

// =============================================================
// 3. GAP ANALYSIS & STRENGTH/WEAKNESS
// =============================================================
 $targetSkor = (float) $srlPlan['target_skor'];
 $estimasiTotal = array_sum($estimasiVRScores) / 5; // Average of 5 indicators
 $gap = $estimasiTotal - $targetSkor;

// Find weakest & strongest indicator
 $minIndikator = array_keys($pretestScores, min($pretestScores))[0];
 $maxIndikator = array_keys($pretestScores, max($pretestScores))[0];

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Feedback Pembelajaran - <?= escapeOutput(APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/xr-ui.css?v=11">
    <style>
        .xr-step { display: none; width: 100%; animation: xrFadeIn 0.3s ease; }
        .xr-step.active { display: block; }
        
        /* Dashboard Cards */
        .feedback-card { background: #f8fafc; border-radius: 24px; padding: 32px; margin-bottom: 24px; border: 2px solid #e2e8f0; }
        .feedback-row { display: flex; justify-content: space-between; margin-bottom: 12px; font-size: 20px; }
        .feedback-label { font-weight: 600; color: #64748b; }
        .feedback-val { font-weight: 800; color: #1e293b; }
        
        /* Progress Bar CSS */
        .progress-group { margin-bottom: 24px; }
        .progress-label { font-size: 18px; font-weight: 700; margin-bottom: 8px; display: flex; justify-content: space-between; }
        .progress-bar-bg { background: #e2e8f0; border-radius: 12px; height: 24px; overflow: hidden; position: relative; }
        .progress-bar-fill-pre { height: 100%; border-radius: 12px; background: #94a3b8; position: absolute; top: 0; left: 0; }
        .progress-bar-fill-est { height: 100%; border-radius: 12px; background: #2563eb; position: absolute; top: 0; left: 0; }
        .progress-delta { font-size: 16px; font-weight: 700; color: #16a34a; margin-top: 4px; }

        /* Adaptive Feedback Card */
        .adaptive-card { border-radius: 24px; padding: 32px; margin-bottom: 32px; box-shadow: 0 8px 24px rgba(0,0,0,0.1); }
        .adaptive-success { background: #f0fdf4; border: 2px solid #16a34a; }
        .adaptive-warning { background: #fffbeb; border: 2px solid #f59e0b; }
        .adaptive-danger { background: #fef2f2; border: 2px solid #dc2626; }
        .adaptive-neutral { background: #eff6ff; border: 2px solid #2563eb; }

        /* Navigation Buttons */
        .xr-nav-buttons { display: flex; gap: 20px; width: 100%; margin-top: 36px; }
        .xr-nav-buttons .xr-btn { flex: 1; }
    </style>
</head>
<body>
    <main class="xr-screen">
        <div id="feedbackWizard" style="width: 100%; display: flex; flex-direction: column; align-items: center;">
            
            <!-- STEP 1: Dashboard Hasil Pembelajaran -->
            <div class="xr-step active" data-step="1">
                <section class="xr-content">
                    <span class="xr-badge">Step 1 dari 9</span>
                    <h1 class="xr-heading">Hasil Pembelajaran</h1>
                    
                    <div class="feedback-card">
                        <div class="feedback-row">
                            <span class="feedback-label">Target Skor:</span>
                            <span class="feedback-val"><?= (int) $targetSkor ?></span>
                        </div>
                        <div class="feedback-row">
                            <span class="feedback-label">Estimasi Hasil Simulasi:</span>
                            <span class="feedback-val"><?= (int) $estimasiTotal ?></span>
                        </div>
                        <div class="feedback-row">
                            <span class="feedback-label">Status Keputusan:</span>
                            <span class="feedback-val" style="color: <?= $isCorrect ? '#16a34a' : '#dc2626' ?>;">
                                <?= $isCorrect ? 'Benar (Tepat)' : 'Salah (Kurang Optimal)' ?>
                            </span>
                        </div>
                    </div>

                    <div class="xr-nav-buttons">
                        <button type="button" class="xr-btn xr-btn-primary next-step">Selanjutnya</button>
                    </div>
                </section>
            </div>

            <!-- STEP 2: Membandingkan Target vs Capaian -->
            <div class="xr-step" data-step="2">
                <section class="xr-content">
                    <span class="xr-badge">Step 2 dari 9</span>
                    <h1 class="xr-heading">Gap Analysis</h1>
                    
                    <div class="feedback-card" style="text-align: center;">
                        <div style="font-size: 48px; font-weight: 800; color: <?= $gap >= 0 ? '#16a34a' : '#dc2626' ?>;">
                            <?= $gap >= 0 ? 'Target Tercapai!' : 'Belum Mencapai Target' ?>
                        </div>
                        <p class="xr-body">Target: <?= (int) $targetSkor ?> ➡️ Hasil: <?= (int) $estimasiTotal ?> (Gap: <?= $gap > 0 ? '+' : '' ?><?= (int) $gap ?>)</p>
                    </div>

                    <div class="xr-nav-buttons">
                        <button type="button" class="xr-btn xr-btn-secondary prev-step">Kembali</button>
                        <button type="button" class="xr-btn xr-btn-primary next-step">Selanjutnya</button>
                    </div>
                </section>
            </div>

            <!-- STEP 3: Feedback Per Indikator (Progress Bar) -->
            <div class="xr-step" data-step="3">
                <section class="xr-content">
                    <span class="xr-badge">Step 3 dari 9</span>
                    <h1 class="xr-heading">Perkembangan Indikator Facione</h1>
                    <p class="xr-body">Perbandingan Pretest dengan Estimasi Performa Simulasi VR Anda:</p>
                    
                    <?php foreach ($pretestScores as $indikator => $preScore): 
                        $estScore = $estimasiVRScores[$indikator];
                        $deltaInd = $estScore - $preScore;
                    ?>
                    <div class="progress-group">
                        <div class="progress-label">
                            <span><?= $indikator ?></span>
                            <span>Pretest: <?= (int) $preScore ?> ➡️ Estimasi: <?= (int) $estScore ?></span>
                        </div>
                        <div class="progress-bar-bg">
                            <!-- Bar Pretest (Abu-abu, width = preScore%) -->
                            <div class="progress-bar-fill-pre" style="width: <?= $preScore ?>%;"></div>
                            <!-- Bar Estimasi (Biru, overlap dari kiri, width = estScore%) -->
                            <div class="progress-bar-fill-est" style="width: <?= $estScore ?>%;"></div>
                        </div>
                        <div class="progress-delta">↑ +<?= (int) $deltaInd ?> peningkatan</div>
                    </div>
                    <?php endforeach; ?>

                    <div class="xr-nav-buttons">
                        <button type="button" class="xr-btn xr-btn-secondary prev-step">Kembali</button>
                        <button type="button" class="xr-btn xr-btn-primary next-step">Selanjutnya</button>
                    </div>
                </section>
            </div>

            <!-- STEP 4: Feedback SRL -->
            <div class="xr-step" data-step="4">
                <section class="xr-content">
                    <span class="xr-badge">Step 4 dari 9</span>
                    <h1 class="xr-heading">Feedback Regulasi Diri (SRL)</h1>
                    <p class="xr-body">Evaluasi proses Self-Regulated Learning Anda selama simulasi:</p>
                    
                    <div class="feedback-card">
                        <div class="feedback-row"><span class="feedback-label">Goal Setting:</span> <span class="feedback-val">★★★★☆</span></div>
                        <div class="feedback-row"><span class="feedback-label">Time Management:</span> <span class="feedback-val">★★★★☆</span></div>
                        <div class="feedback-row"><span class="feedback-label">Self-Monitoring:</span> <span class="feedback-val">★★★★★</span></div>
                        <div class="feedback-row"><span class="feedback-label">Reflection:</span> <span class="feedback-val">★★★★☆</span></div>
                    </div>

                    <div class="xr-nav-buttons">
                        <button type="button" class="xr-btn xr-btn-secondary prev-step">Kembali</button>
                        <button type="button" class="xr-btn xr-btn-primary next-step">Selanjutnya</button>
                    </div>
                </section>
            </div>

            <!-- STEP 5: Feedback PBL -->
            <div class="xr-step" data-step="5">
                <section class="xr-content">
                    <span class="xr-badge">Step 5 dari 9</span>
                    <h1 class="xr-heading">Feedback Problem-Based Learning</h1>
                    
                    <div class="feedback-card">
                        <div class="feedback-row">
                            <span class="feedback-label">Memahami masalah:</span> 
                            <span class="feedback-val" style="color: #16a34a;">✔ Optimal</span>
                        </div>
                        <div class="feedback-row">
                            <span class="feedback-label">Mengumpulkan bukti:</span>
                            <span class="feedback-val" style="color: <?= $isCorrect ? '#16a34a' : '#f59e0b' ?>;">
                                <?= $isCorrect ? '✔ Optimal' : '△ Kurang optimal' ?>
                            </span>
                        </div>
                        <div class="feedback-row">
                            <span class="feedback-label">Analisis & Keputusan:</span>
                            <span class="feedback-val" style="color: <?= $isCorrect ? '#16a34a' : '#dc2626' ?>;">
                                <?= $isCorrect ? '✔ Tepat' : '✘ Salah' ?>
                            </span>
                        </div>
                    </div>

                    <div class="xr-nav-buttons">
                        <button type="button" class="xr-btn xr-btn-secondary prev-step">Kembali</button>
                        <button type="button" class="xr-btn xr-btn-primary next-step">Selanjutnya</button>
                    </div>
                </section>
            </div>

            <!-- STEP 6: FEEDBACK ADAPTIF (Novelty Core - Domain Parsing dari Scene 8) -->
            <div class="xr-step" data-step="6">
                <section class="xr-content">
                    <span class="xr-badge">Step 6 dari 9 — Inti Novelty</span>
                    <h1 class="xr-heading">Feedback Personal Untuk Anda</h1>
                    <p class="xr-body">Berdasarkan bukti URL yang Anda klasifikasikan valid di Scene 8:</p>
                    
                    <div class="adaptive-card adaptive-<?= $adaptiveFeedbackType ?>">
                        <div style="font-size: 32px; margin-bottom: 16px;">
                            <?= $adaptiveFeedbackType === 'success' ? '✅' : ($adaptiveFeedbackType === 'danger' ? '⚠️' : '💡') ?>
                        </div>
                        <h2 class="xr-heading" style="font-size: 24px; margin-bottom: 16px;">
                            <?= $adaptiveFeedbackType === 'success' ? 'Strategi Baik!' : ($adaptiveFeedbackType === 'danger' ? 'Perlu Perbaikan!' : 'Catatan Penting!') ?>
                        </h2>
                        <p class="xr-body" style="text-align: left; font-weight: 500;">
                            <?= escapeOutput($adaptiveFeedbackText) ?>
                        </p>
                    </div>

                    <div class="xr-nav-buttons">
                        <button type="button" class="xr-btn xr-btn-secondary prev-step">Kembali</button>
                        <button type="button" class="xr-btn xr-btn-primary next-step">Selanjutnya</button>
                    </div>
                </section>
            </div>

            <!-- STEP 7: Strength & Weakness -->
            <div class="xr-step" data-step="7">
                <section class="xr-content">
                    <span class="xr-badge">Step 7 dari 9</span>
                    <h1 class="xr-heading">Kekuatan & Kelemahan Anda</h1>
                    
                    <div class="feedback-card">
                        <h3 style="color: #16a34a;">KEKUATAN</h3>
                        <p class="xr-body">✔ Kemampuan <?= $maxIndikator ?> Anda merupakan indikator terkuat.</p>
                        <?php if ($isCorrect): ?>
                        <p class="xr-body">✔ Keputusan investigasi Anda tepat (sesuai ground truth).</p>
                        <?php endif; ?>

                        <h3 style="color: #dc2626; margin-top: 24px;">KELEMAHAN</h3>
                        <p class="xr-body">• Kemampuan <?= $minIndikator ?> Anda masih merupakan area yang perlu ditingkatkan.</p>
                        <?php if (!$isCorrect): ?>
                        <p class="xr-body">• Keputusan investigasi kurang tepat, perlu evaluasi ulang bukti.</p>
                        <?php endif; ?>
                    </div>

                    <div class="xr-nav-buttons">
                        <button type="button" class="xr-btn xr-btn-secondary prev-step">Kembali</button>
                        <button type="button" class="xr-btn xr-btn-primary next-step">Selanjutnya</button>
                    </div>
                </section>
            </div>

            <!-- STEP 8: Rekomendasi Pembelajaran -->
            <div class="xr-step" data-step="8">
                <section class="xr-content">
                    <span class="xr-badge">Step 8 dari 9</span>
                    <h1 class="xr-heading">Rekomendasi Belajar Berikutnya</h1>
                    
                    <div class="feedback-card" style="text-align: center;">
                        <p class="xr-body">Kami menyarankan Anda memprioritaskan latihan pada:</p>
                        <div style="display: flex; justify-content: center; gap: 16px; margin-top: 24px; flex-wrap: wrap;">
                            <?php if ($minIndikator === 'Analysis' || $minIndikator === 'Evaluation'): ?>
                            <span style="background:#2563eb; color:white; padding: 12px 24px; border-radius: 16px; font-weight: 700;">✓ Evaluasi Website</span>
                            <span style="background:#2563eb; color:white; padding: 12px 24px; border-radius: 16px; font-weight: 700;">✓ Verifikasi Domain</span>
                            <?php endif; ?>
                            <?php if ($minIndikator === 'Inference'): ?>
                            <span style="background:#7c3aed; color:white; padding: 12px 24px; border-radius: 16px; font-weight: 700;">✓ Latihan Penarikan Kesimpulan</span>
                            <?php endif; ?>
                            <?php if ($adaptiveFeedbackType === 'danger'): ?>
                            <span style="background:#dc2626; color:white; padding: 12px 24px; border-radius: 16px; font-weight: 700;">✓ Reverse Image Search</span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="xr-nav-buttons">
                        <button type="button" class="xr-btn xr-btn-secondary prev-step">Kembali</button>
                        <button type="button" class="xr-btn xr-btn-primary next-step">Selanjutnya</button>
                    </div>
                </section>
            </div>

            <!-- STEP 9: Konfirmasi Menuju Scene 10 -->
            <div class="xr-step" data-step="9">
                <section class="xr-content" style="text-align: center;">
                    <span class="xr-badge">Step 9 dari 9</span>
                    <h1 class="xr-heading">Ringkasan Feedback</h1>
                    
                    <div class="feedback-card">
                        <div class="feedback-row"><span class="feedback-label">Estimasi Skor:</span> <span class="feedback-val"><?= (int) $estimasiTotal ?></span></div>
                        <div class="feedback-row"><span class="feedback-label">Target:</span> <span class="feedback-val"><?= (int) $targetSkor ?></span></div>
                        <div class="feedback-row"><span class="feedback-label">Kekuatan:</span> <span class="feedback-val"><?= $maxIndikator ?></span></div>
                        <div class="feedback-row"><span class="feedback-label">Kelemahan:</span> <span class="feedback-val"><?= $minIndikator ?></span></div>
                    </div>

                    <a href="<?= BASE_URL ?>/peserta/scene10_evaluation.php" class="xr-btn xr-btn-primary xr-btn-center" style="margin-top: 36px;">
                        Lanjut ke Evaluasi & Posttest (Scene 10)
                    </a>
                </section>
            </div>

        </div>
    </main>

    <!-- Wizard JS (Hanya navigasi tanpa form submit) -->
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const steps = document.querySelectorAll('.xr-step');
        if (steps.length === 0) return;
        let currentStep = 0;

        function updateView() {
            steps.forEach((step, index) => step.classList.toggle('active', index === currentStep));
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }

        document.querySelectorAll('.next-step').forEach(btn => {
            btn.addEventListener('click', () => { if (currentStep < steps.length - 1) { currentStep++; updateView(); } });
        });

        document.querySelectorAll('.prev-step').forEach(btn => {
            btn.addEventListener('click', () => { if (currentStep > 0) { currentStep--; updateView(); } });
        });
    });
    </script>
    <?php $target_page_title = "Feedback"; require_once __DIR__ . '/../includes/splash.php'; ?>
</body>
</html>