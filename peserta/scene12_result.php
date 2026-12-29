<?php
/**
 * peserta/scene12_result.php
 * -----------------------------------------------------------------
 * Scene 12: Evaluation & Research Analytics Dashboard (SEM-PLS Data).
 * Menampilkan laporan evaluasi penelitian, mengisi angket pengalaman (Likert 1-5), 
 * self-appraisal, kepuasan VR, dan persetujuan pengiriman data penelitian.
 * -----------------------------------------------------------------
 */
require_once __DIR__ . '/../includes/bootstrap.php';

 $peserta = requirePesertaSession();

// 1. Cek jika peserta sudah pernah submit Scene 12 (misal refresh setelah selesai)
if (isset($_SESSION['scene12_result_id'])) {
    // Jika sudah selesai, biarkan tetap di halaman selesai
    redirectTo(BASE_URL . '/peserta/selesai_penelitian.php');
}

// 2. Cek jika sesi penunjang (Scene 11 atau berita kasus) sudah hilang
if (!isset($_SESSION['scene11_result']) || !isset($_SESSION['scene11_closure_id']) || !isset($_SESSION['current_berita_id'])) {
    // Jika sesi hilang (karena sudah di-unset saat submit atau peserta loncat scene),
    // LANGSUNG arahkan kembali ke index.php (atau halaman dashboard peserta)
    $_SESSION['error_message'] = "Sesi penelitian telah berakhir atau data tidak ditemukan. Silakan mulai dari awal.";
    redirectTo(BASE_URL . '/peserta/index.php'); // Ubah path ini jika index.php Anda berada di tempat lain
}

 $pesertaId = (int) $peserta['id'];
 $srlPlan = getActiveSrlPlan($pesertaId);

// Menggunakan sesi yang sudah dipastikan aman di atas
 $decision = getDecisionForCurrentCase($pesertaId, (int)$_SESSION['current_berita_id']);
 $posttestData = getLatestFinishedPosttest($pesertaId);
 $pretestData = getLatestFinishedPretest($pesertaId);
 $scene10Eval = getScene10ReflectionByPesertaId($pesertaId);
 $scene11ClosureId = (int) $_SESSION['scene11_closure_id'];
 $scene11Result = $_SESSION['scene11_result'];

// FIX: Definisikan Max Score dan hitung N-Gain dengan aman (handling division by zero)
 $maxScore = 100.0; 
 $pretestScore = (float) $pretestData['nilai'];
 $posttestScore = (float) $posttestData['nilai'];
 $gain = $posttestScore - $pretestScore;

if (($maxScore - $pretestScore) == 0) {
    $nGain = 0; // Hindari pembagian dengan nol jika pretest sempurna
} else {
    $nGain = $gain / ($maxScore - $pretestScore);
}

// Kategorikan N-Gain
if ($nGain >= 0.70) { $nGainCategory = "Tinggi"; } elseif ($nGain >= 0.30) { $nGainCategory = "Sedang"; } else { $nGainCategory = "Rendah"; }

// FIX: Logika Target Achievement yang benar
 $targetAchieved = "Belum";
 $achievedColor = "#dc2626"; // Merah default
if ($posttestScore >= (float) $srlPlan['target_skor']) {
    $targetAchieved = "Ya";
    $achievedColor = "#16a34a"; // Hijau
} elseif ($posttestScore >= ((float) $srlPlan['target_skor'] * 0.8)) {
    $targetAchieved = "Sebagian";
    $achievedColor = "#f59e0b"; // Kuning/orange
}

// Hitung Persentase Pencapaian
 $achievementPercentage = ($posttestScore > 0 && (float)$srlPlan['target_skor'] > 0) ? round(($posttestScore / (float)$srlPlan['target_skor']) * 100, 0) : 0;
// Handle POST Submit (Scene 12 Research Data)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) die('Invalid CSRF Token!');
    
    $experienceRating = (int) ($_POST['experience_rating'] ?? 3);
    $experienceComment = cleanInput($_POST['experience_comment'] ?? '');
    $researchConsent = isset($_POST['research_consent']) ? true : false;
    
    $scene12ResultId = saveScene12Result(
        $pesertaId, (int) $srlPlan['id'], (int) $decision['id'], (int) $scene10Eval['id'], $scene11ClosureId, 
        $pretestScore, $posttestScore, $nGain, $scene11Result['n_gain_category'], $scene11Result['competence_badges'], 
        (int) $scene11Result['final_satisfaction'], $scene11Result['target_achieved'], $_POST['improvement_plan_json'] ?? '[]', 
        $experienceRating, $experienceComment, $researchConsent
    );
    
    if ($scene12ResultId) {
        // PENTING: simpan penanda bahwa Scene 12 sudah berhasil disimpan,
        // supaya halaman selesai_penelitian.php tahu peserta memang sudah
        // menyelesaikan alur ini (guard di halaman tersebut mengecek ini).
        $_SESSION['scene12_result_id'] = $scene12ResultId;

        unset($_SESSION['scene10_eval_completed']); unset($_SESSION['scene11_closure_id']); unset($_SESSION['scene11_result']); unset($_SESSION['current_berita_id']);
        redirectTo(BASE_URL . '/peserta/selesai_penelitian.php'); // Halaman akhir penelitian
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Evaluasi Penelitian - <?= escapeOutput(APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/xr-ui.css?v=14">
    <style>
        .xr-step { display: none; width: 100%; animation: xrFadeIn 0.3s ease; }
        .xr-step.active { display: block; }
        .dashboard-box { background: #ffffff; padding: 32px; border-radius: 20px; box-shadow: 0 4px 12px rgba(0,0,0,0.05); text-align: left; margin-bottom: 24px; }
        .dashboard-title { font-size: 24px; font-weight: 800; color: #0f172a; margin-bottom: 16px; }
        .dashboard-metric { display: inline-block; background: #f8fafc; padding: 16px 24px; border-radius: 12px; margin-right: 16px; text-align: center; min-width: 120px; }
        .metric-val { font-size: 32px; font-weight: 800; color: #0f172a; }
        .metric-label { font-size: 16px; color: #64748b; }
        .likert-group { display: flex; flex-direction: column; gap: 16px; text-align: left; margin-bottom: 32px; }
        .likert-item { display: flex; align-items: center; gap: 12px; background: #f8fafc; padding: 12px 16px; border-radius: 12px; border: 2px solid #e2e8f0; font-size: 20px; cursor: pointer; }
        .likert-item:has(input:checked) { border-color: #2563eb; background: #eff6ff; }
        .likert-item input { width: 24px; height: 24px; accent-color: #2563eb; flex-shrink: 0; }
        .likert-label { font-weight: 600; color: #1e293b; }
        .progress-bar-container { margin-bottom: 24px; }
        .progress-label { font-size: 18px; font-weight: 600; color: #0f172a; margin-bottom: 8px; display: flex; justify-content: space-between; }
        .progress-track { width: 100%; height: 20px; background: #e2e8f0; border-radius: 10px; overflow: hidden; position: relative; }
        .progress-fill { height: 100%; background: linear-gradient(90deg, #3b82f6, #2563eb); border-radius: 10px; position: absolute; top:0; left:0; }
        .progress-fill-post { height: 100%; background: linear-gradient(90deg, #10b981, #059669); border-radius: 10px; position: absolute; top:0; left:0; }
        .xr-nav-buttons { display: flex; gap: 20px; width: 100%; margin-top: 36px; }
        .xr-nav-buttons .xr-btn { flex: 1; }
        .consent-container { display: flex; align-items: center; gap: 16px; background: #eff6ff; padding: 16px; border-radius: 12px; border: 2px solid #2563eb; margin-bottom: 24px; }
        .consent-container input { width: 28px; height: 28px; accent-color: #2563eb; flex-shrink: 0; }
        .consent-text { font-size: 18px; font-weight: 600; color: #1e40af; }
    </style>
</head>
<body>
    <main class="xr-screen">
        <form id="researchWizard" method="POST" action="" novalidate style="width: 100%; display: flex; flex-direction: column; align-items: center;">
            <?= csrfField() ?>
            <input type="hidden" name="improvement_plan_json" id="improvement_plan_json_input" value="[]">

            <!-- STEP 1: Dashboard Hasil Pembelajaran -->
            <div class="xr-step active" data-step="1">
                <section class="xr-content">
                    <span class="xr-badge">Step 1 dari 3</span>
                    <h1 class="xr-heading">Hasil Evaluasi Pembelajaran</h1>
                    <p class="xr-body">Berikut adalah ringkasan lengkap perjalanan belajar Anda.</p>
                    <div class="dashboard-box">
                        <div class="dashboard-title">📊 Perbandingan Skor Global</div>
                        <div style="display: flex; justify-content: space-around; font-size: 22px; font-weight: 800; text-align: center; margin-bottom: 24px;">
                            <div><div style="color:#64748b;">Pretest</div><div><?= number_format($pretestScore, 2) ?></div></div>
                            <div><div style="color:#16a34a;">Target</div><div><?= escapeOutput($srlPlan['target_skor']) ?></div></div>
                            <div><div style="color:#2563eb;">Posttest</div><div><?= number_format($posttestScore, 2) ?></div></div>
                        </div>
                        <div class="dashboard-title">📈 N-Gain</div>
                        <div style="text-align: center; background: linear-gradient(135deg, #1e3a8a, #3b82f6); color: white; padding: 24px; border-radius: 16px; margin-bottom: 24px;">
                            <div style="font-size: 48px; font-weight: 800;"><?= number_format($nGain, 2) ?></div>
                            <div style="font-size: 18px; font-weight: 600; background: rgba(255,255,255,0.2); padding: 8px 16px; border-radius: 8px; display: inline-block; margin-top: 8px;">Kategori: <?= $scene11Result['n_gain_category'] ?></div>
                        </div>
                        <div class="dashboard-title">🧠 Perkembangan Indikator Facione</div>
                        <?php 
                        $indicators = [
                            'Interpretation' => ['label' => 'Interpretasi', 'pre' => $pretestData['skor_interpretation'], 'post' => $posttestData['skor_interpretation']],
                            'Analysis'       => ['label' => 'Analisis', 'pre' => $pretestData['skor_analysis'], 'post' => $posttestData['skor_analysis']],
                            'Evaluation'     => ['label' => 'Evaluasi', 'pre' => $pretestData['skor_evaluation'], 'post' => $posttestData['skor_evaluation']],
                            'Inference'      => ['label' => 'Inferensi', 'pre' => $pretestData['skor_inference'], 'post' => $posttestData['skor_inference']],
                            'Explanation'    => ['label' => 'Explanation', 'pre' => $pretestData['skor_explanation'], 'post' => $posttestData['skor_explanation']]
                        ];
                        foreach ($indicators as $key => $val): 
                            $preWidth = ($val['pre'] / 20) * 100; $postWidth = ($val['post'] / 20) * 100;
                        ?>
                        <div class="progress-bar-container">
                            <div class="progress-label"><span><?= $val['label'] ?></span><span>Pre: <?= $val['pre'] ?> ➡️ Post: <?= $val['post'] ?></span></div>
                            <div class="progress-track">
                                <div class="progress-fill" style="width: <?= $preWidth ?>%;"></div>
                                <div class="progress-fill-post" style="width: <?= $postWidth ?>%;"></div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                                        <div class="dashboard-box">
                        <div class="dashboard-title">🎯 Evaluasi Target Belajar</div>
                        <div style="text-align: center; margin-bottom: 16px;">
                            <div style="font-size: 20px; color: #64748b;">Target: <?= escapeOutput($srlPlan['target_skor']) ?></div>
                            <div style="font-size: 24px; font-weight: 800; color: <?= $achievedColor ?>;">
                                Hasil: <?= number_format($posttestScore, 2) ?> (<?= $targetAchieved ?>)
                            </div>
                        </div>
                        <div style="background: #f8fafc; padding: 16px; border-radius: 12px; text-align: center;">
                            Persentase Pencapaian: <?= $achievementPercentage ?>%
                        </div>
                    </div>
                    <div class="xr-nav-buttons"><button type="button" class="xr-btn xr-btn-primary xr-btn-next-step">Selanjutnya</button></div>
                </section>
            </div>

            <!-- STEP 2: Angket Pengalaman Belajar -->
            <div class="xr-step" data-step="2">
                <section class="xr-content">
                    <span class="xr-badge">Step 2 dari 3</span>
                    <h1 class="xr-heading">Pengalaman Belajar VR</h1>
                    <p class="xr-body">Beri penilaian terhadap pengalaman belajar menggunakan simulasi VR berikut.</p>
                    <div class="likert-group">
                        <label class="likert-item"><input type="radio" name="experience_rating" value="5" required> <span class="likert-label">Sangat Setuju - VR sangat membantu</span></label>
                        <label class="likert-item"><input type="radio" name="experience_rating" value="4" required> <span class="likert-label">Setuju - VR cukup membantu</span></label>
                        <label class="likert-item"><input type="radio" name="experience_rating" value="3" required> <span class="likert-label">Netral - VR biasa saja</span></label>
                        <label class="likert-item"><input type="radio" name="experience_rating" value="2" required> <span class="likert-label">Tidak Setuju - VR kurang membantu</span></label>
                        <label class="likert-item"><input type="radio" name="experience_rating" value="1" required> <span class="likert-label">Sangat Tidak Setuju - VR membingungkan</span></label>
                    </div>
                    <p class="xr-body" style="margin-top: 24px;">Apakah ada komentar tambahan tentang pengalaman VR?</p>
                    <textarea name="experience_comment" rows="4" style="width: 100%; padding: 16px; border-radius: 16px; border: 2px solid #e2e8f0; font-size: 18px;" placeholder="Tuliskan komentar Anda..."></textarea>
                    <div class="xr-nav-buttons">
                        <button type="button" class="xr-btn xr-btn-secondary xr-btn-prev-step">Sebelumnya</button>
                        <button type="button" class="xr-btn xr-btn-primary xr-btn-next-step">Selanjutnya</button>
                    </div>
                </section>
            </div>

            <!-- STEP 3: Persetujuan Data Penelitian -->
            <div class="xr-step" data-step="3">
                <section class="xr-content" style="text-align: center;">
                    <span class="xr-badge">Step 3 dari 3</span>
                    <h1 class="xr-heading">Persetujuan Pengiriman Data</h1>
                    <p class="xr-body">Untuk keperluan analisis penelitian, data Anda akan disimpan secara anonim. Berikan persetujuan Anda.</p>
                    <div class="consent-container">
                        <input type="checkbox" id="research_consent" name="research_consent" value="1" required>
                        <label for="research_consent" class="consent-text">Saya menyetuju data saya digunakan untuk penelitian</label>
                    </div>
                    <button type="submit" id="btn-submit-research" class="xr-btn xr-btn-primary xr-btn-center" style="margin-top: 36px;">Kirim Data Penelitian</button>
                </section>
            </div>
        </form>
    </main>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const steps = document.querySelectorAll('.xr-step');
        const form = document.getElementById('researchWizard');
        if (steps.length === 0 || !form) return;
        let currentStep = 0;
        function updateView() { steps.forEach((step, index) => step.classList.toggle('active', index === currentStep)); window.scrollTo({ top: 0, behavior: 'smooth' }); }
        document.querySelectorAll('.xr-btn-next-step').forEach(btn => {
            btn.addEventListener('click', () => { if (currentStep < steps.length - 1) { currentStep++; updateView(); } });
        });
        document.querySelectorAll('.xr-btn-prev-step').forEach(btn => {
            btn.addEventListener('click', () => { if (currentStep > 0) { currentStep--; updateView(); } });
        });
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            const btn = document.getElementById('btn-submit-research'); btn.disabled = true; btn.innerText = 'Mengirim...'; btn.style.opacity = '0.7';
            form.submit();
        });
    });
    </script>
<?php $target_page_title = "Evaluasi Penelitian"; require_once __DIR__ . '/../includes/splash.php'; ?>
</body>
</html>