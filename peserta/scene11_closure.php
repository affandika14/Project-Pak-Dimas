<?php
/**
 * peserta/scene11_closure.php
 * -----------------------------------------------------------------
 * Scene 11: Closure & Achievement Recognition (Zimmerman Self-Reaction Phase).
 * Alur: Dashboard -> Input Email -> Self-Appraisal -> Badge -> Sertifikat.
 * -----------------------------------------------------------------
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/mailer.php'; // Panggil file helper mailer

 $peserta = requirePesertaSession();

// Guard: Pastikan Posttest sudah selesai
 $posttestData = getLatestFinishedPosttest((int) $peserta['id']);
 $pretestData = getLatestFinishedPretest((int) $peserta['id']);
if (!$posttestData || !$pretestData || !isset($_SESSION['scene10_eval_completed'])) {
    redirectTo(BASE_URL . '/peserta/scene10_evaluation.php');
}

 $pesertaId = (int) $peserta['id'];
 $srlPlan = getActiveSrlPlan($pesertaId);
 $decision = getDecisionForCurrentCase($pesertaId, (int)$_SESSION['current_berita_id']);
 $scene10Eval = getScene10ReflectionByPesertaId($pesertaId); 
 $scene10SelfEvalId = $scene10Eval['id'] ?? 0;

// Hitung N-Gain
 $pretestScore = (float) $pretestData['nilai'];
 $posttestScore = (float) $posttestData['nilai'];
 $maxScore = 100.0; 
 $gain = $posttestScore - $pretestScore;
 $nGain = ($maxScore - $pretestScore == 0) ? 0 : $gain / ($maxScore - $pretestScore);

// Kategorikan N-Gain
if ($nGain >= 0.70) { $nGainCategory = "Tinggi"; } elseif ($nGain >= 0.30) { $nGainCategory = "Sedang"; } else { $nGainCategory = "Rendah"; }

// Logic Badge Kompetensi
 $isCorrect = (bool) $decision['is_correct'];
 $badgeList = [];
if ($isCorrect) {
    $badgeList[] = ["name" => "Critical Analysis", "desc" => "Mengidentifikasi hoaks/phishing dengan benar"];
    $badgeList[] = ["name" => "Decision Making", "desc" => "Memilih tindakan yang tepat"];
}
if ($nGainCategory === "Tinggi") { $badgeList[] = ["name" => "Advanced Critical Thinker", "desc" => "N-Gain Tinggi (>= 0.70)"]; }
elseif ($nGainCategory === "Sedang") { $badgeList[] = ["name" => "Developing Critical Thinker", "desc" => "N-Gain Sedang (0.30 - 0.69)"]; }
 $competenceBadgesJson = !empty($badgeList) ? json_encode($badgeList) : '[]';

 // ===== PREVIEW SERTIFIKAT (ditampilkan di Step 5 sebelum submit final) =====
// Hanya untuk pratinjau visual. Nomor sertifikat & QR yang resmi (tersimpan
// ke database, dipakai di email & link download PDF) tetap digenerate ulang
// saat form ini benar-benar disubmit, supaya terhubung ke ID record yang sah.
$totalNilaiSemuaTesPreview = getTotalNilaiSemuaTes($pesertaId);
[$levelLabelPreview, $criticalThinkingLabelPreview] = mapNGainToLevel($nGainCategory);

$previewCertImagePath = generateCertificateImage([
    'nama_lengkap'            => $peserta['nama_lengkap'],
    'nim'                     => $peserta['nim'],
    'final_score'             => $totalNilaiSemuaTesPreview,
    'posttest_score'          => $posttestScore,
    'n_gain'                  => $nGain,
    'level_label'             => $levelLabelPreview,
    'critical_thinking_label' => $criticalThinkingLabelPreview,
    'badges'                  => $badgeList,
    'certificate_number'      => 'PREVIEW',
    'completion_date'         => date('d F Y'),
    'qr_target_url'           => BASE_URL . '/peserta/scene12_result.php',
    'token'                   => 'preview_' . $pesertaId,
]);

$previewCertImageUrl = $previewCertImagePath !== ''
    ? BASE_URL . '/uploads/sertifikat/' . basename($previewCertImagePath) . '?t=' . time()
    : null;
// ===== END PREVIEW SERTIFIKAT =====

// Target Achievement Status
 $targetAchieved = "Belum";
if ($posttestScore >= (float) $srlPlan['target_skor']) { $targetAchieved = "Ya"; }
elseif ($posttestScore >= ((float) $srlPlan['target_skor'] * 0.8)) { $targetAchieved = "Sebagian"; }

// Handle POST Submit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) die('Invalid CSRF Token!');
    
    $finalSatisfaction = (int) ($_POST['final_satisfaction'] ?? 3);
    $targetAchievedInput = cleanInput($_POST['target_achieved'] ?? 'Belum');
    $improvementPlanJson = $_POST['improvement_plan_json'] ?? '[]';
    $pesertaEmail = cleanInput($_POST['peserta_email'] ?? ''); // Input Email baru
    
    if (empty($improvementPlanJson) || $improvementPlanJson === '') $improvementPlanJson = '[]';
    
    // 1. Simpan Email ke DB (Update existing peserta record)
    if (!empty($pesertaEmail)) {
        updatePesertaEmail($pesertaId, $pesertaEmail);
        $_SESSION['peserta_email'] = $pesertaEmail; // Update session juga
    }
    
    // 2. Simpan Data Closure
    $scene11ClosureId = saveScene11Closure(
        $pesertaId, (int) $srlPlan['id'], (int) $decision['id'], $scene10SelfEvalId, 
        $finalSatisfaction, $targetAchievedInput, $improvementPlanJson, $competenceBadgesJson, $nGainCategory, "Generated"
    );

    if ($scene11ClosureId) {
        $_SESSION['scene11_closure_id'] = $scene11ClosureId;
        $_SESSION['scene11_result'] = [
            'completed' => true, 'n_gain' => $nGain, 'n_gain_category' => $nGainCategory,
            'competence_badges' => $competenceBadgesJson, 'final_satisfaction' => $finalSatisfaction,
            'target_achieved' => $targetAchievedInput
        ];

        // ===== GENERATE SERTIFIKAT GAMBAR =====
        $certNumber = generateCertificateNumber($scene11ClosureId);
        $certToken  = generateCertificateToken();
        $downloadUrl = BASE_URL . '/peserta/download_sertifikat.php?token=' . $certToken;
        $totalNilaiSemuaTes = getTotalNilaiSemuaTes($pesertaId);
        [$levelLabel, $criticalThinkingLabel] = mapNGainToLevel($nGainCategory);

        $certImagePath = generateCertificateImage([
            'nama_lengkap'            => $peserta['nama_lengkap'],
            'nim'                     => $peserta['nim'],
            'final_score'             => $totalNilaiSemuaTes,
            'posttest_score'          => $posttestScore,
            'n_gain'                  => $nGain,
            'level_label'             => $levelLabel,
            'critical_thinking_label' => $criticalThinkingLabel,
            'badges'                  => $badgeList,
            'certificate_number'      => $certNumber,
            'completion_date'         => date('d F Y'),
            'qr_target_url'           => $downloadUrl,
            'token'                   => $certToken,
        ]);

        if ($certImagePath !== '') {
            saveCertificateInfo($scene11ClosureId, $certNumber, $certToken, $certImagePath);
        }
        // ===== END GENERATE SERTIFIKAT =====

        // 3. KIRIM EMAIL SETELAH DATA TERSIMPAN
        if (!empty($pesertaEmail)) {
            $emailData = [
                'pretest'   => number_format($pretestScore, 2),
                'posttest'  => number_format($posttestScore, 2),
                'n_gain'    => number_format($nGain, 2),
                'category'  => $nGainCategory,
                'badges'    => $badgeList
            ];

            sendCompletionEmail($pesertaEmail, $peserta['nama_lengkap'], $emailData, $certImagePath);

            $_SESSION['email_sent_status'] = "Sertifikat & hasil telah dikirim ke email Anda.";
        }
    }
    
    if (isset($_POST['action']) && $_POST['action'] === 'view_report') {
        redirectTo(BASE_URL . '/peserta/scene12_result.php');
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Closure & Achievement Recognition - <?= escapeOutput(APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/xr-ui.css?v=14">
    <style>
        .xr-step { display: none; width: 100%; animation: xrFadeIn 0.3s ease; }
        .xr-step.active { display: block; }
        .badge-container { display: flex; flex-wrap: wrap; gap: 16px; justify-content: center; margin-top: 24px; }
        .badge-item { background: linear-gradient(135deg, #eff6ff, #dbeafe); border: 2px solid #2563eb; border-radius: 16px; padding: 16px 24px; text-align: center; min-width: 180px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
        .badge-icon { font-size: 36px; color: #2563eb; margin-bottom: 8px; }
        .badge-name { font-size: 18px; font-weight: 800; color: #1e40af; margin-bottom: 4px; }
        .badge-desc { font-size: 14px; color: #64748b; }
        .cert-preview { background: #fff; border: 4px solid #1e3a8a; border-radius: 16px; padding: 32px; text-align: center; margin-top: 24px; }
        .cert-title { font-size: 28px; font-weight: 800; color: #1e3a8a; margin-bottom: 16px; }
        .cert-details { font-size: 18px; color: #334155; margin-bottom: 8px; }
        .radio-group { display: flex; flex-direction: column; gap: 16px; text-align: left; margin-bottom: 32px; }
        .radio-item { display: flex; align-items: center; gap: 16px; background: #f8fafc; padding: 16px; border-radius: 16px; border: 2px solid #e2e8f0; font-size: 22px; cursor: pointer; }
        .radio-item:has(input:checked) { border-color: #16a34a; background: #f0fdf4; }
        .radio-item input { width: 28px; height: 28px; accent-color: #16a34a; flex-shrink: 0; }
        .slider-container { margin-top: 24px; text-align: center; }
        .slider-container input[type="range"] { width: 100%; height: 12px; -webkit-appearance: none; background: #cbd5e1; border-radius: 6px; outline: none; }
        .slider-container input[type="range"]::-webkit-slider-thumb { -webkit-appearance: none; width: 40px; height: 40px; background: #2563eb; border-radius: 50%; cursor: pointer; }
        .slider-value { font-size: 36px; font-weight: 800; color: #2563eb; margin-top: 12px; }
        .xr-nav-buttons { display: flex; gap: 20px; width: 100%; margin-top: 36px; }
        .xr-nav-buttons .xr-btn { flex: 1; }
        .progress-bar-container { margin-bottom: 24px; }
        .progress-label { font-size: 20px; font-weight: 600; color: #0f172a; margin-bottom: 8px; display: flex; justify-content: space-between; }
        .progress-track { width: 100%; height: 24px; background: #e2e8f0; border-radius: 12px; overflow: hidden; position: relative; }
        .progress-fill { height: 100%; background: linear-gradient(90deg, #3b82f6, #2563eb); border-radius: 12px; position: absolute; top:0; left:0; }
        .progress-fill-post { height: 100%; background: linear-gradient(90deg, #10b981, #059669); border-radius: 12px; position: absolute; top:0; left:0; }
        .dashboard-box { background: #ffffff; padding: 32px; border-radius: 20px; box-shadow: 0 4px 12px rgba(0,0,0,0.05); text-align: left; margin-bottom: 32px; }
        .email-input { width: 100%; padding: 16px; border-radius: 12px; border: 2px solid #e2e8f0; font-size: 22px; background: #fff; }

        @media print {
            body > main > form > .xr-step:not([data-step="5"]) { display: none !important; }
            .xr-step[data-step="5"] { display: block !important; }
            .cert-preview { border: 4px solid #000 !important; box-shadow: none !important; }
            .xr-nav-buttons, .xr-badge, .no-print { display: none !important; }
        }
    </style>
</head>
<body>
    <main class="xr-screen">
        <form id="closureWizard" method="POST" action="" novalidate style="width: 100%; display: flex; flex-direction: column; align-items: center;">
            
            <?= csrfField() ?>
            <input type="hidden" name="target_achieved" id="target_achieved_input" value="<?= escapeOutput($targetAchieved) ?>">
            <input type="hidden" name="improvement_plan_json" id="improvement_plan_json_input" value="[]">
            <input type="hidden" name="competence_badges_json" id="competence_badges_json_input" value="<?= escapeOutput($competenceBadgesJson) ?>">
            <input type="hidden" name="n_gain_category" id="n_gain_category_input" value="<?= escapeOutput($nGainCategory) ?>">

            <!-- STEP 1: Dashboard Ringkasan Hasil -->
            <div class="xr-step active" data-step="1">
                <section class="xr-content no-print">
                    <span class="xr-badge">Step 1 dari 5</span>
                    <h1 class="xr-heading">Ringkasan Hasil Pembelajaran</h1>
                    <p class="xr-body">Berikut adalah perkembangan kemampuan berpikir kritis Anda.</p>
                    <div class="dashboard-box">
                        <h3 style="margin-bottom: 16px; color: #0f172a;">📊 Perbandingan Skor Global</h3>
                        <div style="display: flex; justify-content: space-around; font-size: 24px; font-weight: 800; text-align: center; margin-bottom: 24px;">
                            <div><div style="color:#64748b;">Pretest</div><div><?= number_format($pretestScore, 2) ?></div></div>
                            <div><div style="color:#16a34a;">Target</div><div><?= escapeOutput($srlPlan['target_skor']) ?></div></div>
                            <div><div style="color:#2563eb;">Posttest</div><div><?= number_format($posttestScore, 2) ?></div></div>
                        </div>
                        <h3 style="margin-bottom: 16px; color: #0f172a;">📈 N-Gain</h3>
                        <div style="text-align: center; background: linear-gradient(135deg, #1e3a8a, #3b82f6); color: white; padding: 24px; border-radius: 16px; margin-bottom: 24px;">
                            <div style="font-size: 48px; font-weight: 800;"><?= number_format($nGain, 2) ?></div>
                            <div style="font-size: 20px; font-weight: 600; background: rgba(255,255,255,0.2); padding: 8px 16px; border-radius: 8px; display: inline-block; margin-top: 8px;">Kategori: <?= $nGainCategory ?></div>
                        </div>
                    </div>
                    <div class="xr-nav-buttons"><button type="button" class="xr-btn xr-btn-primary xr-btn-next-step">Selanjutnya</button></div>
                </section>
            </div>

            <!-- STEP 2: Input Email -->
            <div class="xr-step" data-step="2">
                <section class="xr-content no-print">
                    <span class="xr-badge">Step 2 dari 5</span>
                    <h1 class="xr-heading">Alamat Email</h1>
                    <p class="xr-body">Masukkan alamat email aktif Anda. Sertifikat penyelesaian akan dikirim ke email ini.</p>
                    <input type="email" name="peserta_email" id="peserta_email_input" class="email-input" placeholder="contoh@university.ac.id" value="<?= escapeOutput($peserta['email'] ?? '') ?>" required>
                    <div class="xr-nav-buttons">
                        <button type="button" class="xr-btn xr-btn-secondary xr-btn-prev-step">Sebelumnya</button>
                        <button type="button" class="xr-btn xr-btn-primary xr-btn-next-step">Selanjutnya</button>
                    </div>
                </section>
            </div>

            <!-- STEP 3: Self-Appraisal -->
            <div class="xr-step" data-step="3">
                <section class="xr-content no-print">
                    <span class="xr-badge">Step 3 dari 5</span>
                    <h1 class="xr-heading">Self-Appraisal</h1>
                    <p class="xr-body">Apakah Anda merasa target belajar Anda tercapai?</p>
                    <div class="radio-group">
                        <label class="radio-item"><input type="radio" name="target_achieved_radio" value="Ya"> Ya, target tercapai</label>
                        <label class="radio-item"><input type="radio" name="target_achieved_radio" value="Sebagian"> Sebagian tercapai</label>
                        <label class="radio-item"><input type="radio" name="target_achieved_radio" value="Belum"> Belum tercapai</label>
                    </div>
                    <p class="xr-body" style="margin-top: 24px;">Seberapa puas Anda dengan hasil belajar hari ini?</p>
                    <div class="slider-container">
                        <input type="range" id="satisfaction_slider" name="final_satisfaction" min="1" max="5" value="3" step="1">
                        <div class="slider-value" id="satisfaction_value">3 / 5</div>
                    </div>
                    <div class="xr-nav-buttons">
                        <button type="button" class="xr-btn xr-btn-secondary xr-btn-prev-step">Sebelumnya</button>
                        <button type="button" class="xr-btn xr-btn-primary xr-btn-next-step">Selanjutnya</button>
                    </div>
                </section>
            </div>

            <!-- STEP 4: Badge Kompetensi -->
            <div class="xr-step" data-step="4">
                <section class="xr-content no-print">
                    <span class="xr-badge">Step 4 dari 5</span>
                    <h1 class="xr-heading">Kompetensi yang Anda Kuasai</h1>
                    <p class="xr-body">Selamat! Berikut adalah badge kompetensi berpikir kritis yang Anda peroleh.</p>
                    <div class="badge-container">
                        <?php $badges = json_decode($competenceBadgesJson, true) ?? []; if (!empty($badges)): foreach ($badges as $badge): ?>
                        <div class="badge-item"><div class="badge-icon">🏅</div><div class="badge-name"><?= escapeOutput($badge['name']) ?></div><div class="badge-desc"><?= escapeOutput($badge['desc']) ?></div></div>
                        <?php endforeach; else: ?>
                        <div class="badge-item" style="opacity: 0.5;"><div class="badge-icon">☆</div><div class="badge-name">Belum Ada Badge</div><div class="badge-desc">Perbaiki performa untuk mendapatkan badge!</div></div>
                        <?php endif; ?>
                    </div>
                    <div class="xr-nav-buttons">
                        <button type="button" class="xr-btn xr-btn-secondary xr-btn-prev-step">Sebelumnya</button>
                        <button type="button" class="xr-btn xr-btn-primary xr-btn-next-step">Selanjutnya</button>
                    </div>
                </section>
            </div>

            <!-- STEP 5: Sertifikat & Lanjut -->
            <div class="xr-step" data-step="5">
                <section class="xr-content" style="text-align: center;">
                    <span class="xr-badge no-print">Step 5 dari 5</span>
                    <h1 class="xr-heading no-print">Penutupan & Sertifikat</h1>
                    
                    <?php if (!empty($previewCertImageUrl)): ?>
                        <div class="cert-preview" id="certificate-area">
                            <img src="<?= escapeOutput($previewCertImageUrl) ?>" alt="Sertifikat Penyelesaian"
                                style="width:100%; max-width:600px; display:block; margin:0 auto; border-radius:8px;">
                        </div>
                    <?php else: ?>
                        <div class="cert-preview" id="certificate-area">
                            <p class="xr-body">Sertifikat sedang diproses. Jika gambar tidak muncul, pastikan folder <code>uploads/sertifikat/</code> dapat ditulis oleh server (permission 755/775).</p>
                        </div>
                    <?php endif; ?>

                    <div class="xr-nav-buttons no-print" style="margin-top: 36px;">
                        <button type="button" id="btn-print-certificate" class="xr-btn xr-btn-primary" style="flex: 1;">📄 Cetak / Simpan PDF</button>
                        <button type="submit" name="action" value="view_report" class="xr-btn xr-btn-secondary" style="flex: 1;">📊 Lihat Laporan (Scene 12)</button>
                    </div>
                </section>
            </div>

        </form>
    </main>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const steps = document.querySelectorAll('.xr-step');
        const form = document.getElementById('closureWizard');
        if (steps.length === 0 || !form) return;
        let currentStep = 0;

        function updateView() { steps.forEach((step, index) => step.classList.toggle('active', index === currentStep)); window.scrollTo({ top: 0, behavior: 'smooth' }); }

        document.querySelectorAll('.xr-btn-next-step').forEach(btn => {
            btn.addEventListener('click', () => {
                const currentStepEl = steps[currentStep];
                
                // Validasi Step 2 (Email)
                if (currentStepEl.dataset.step === "2") {
                    const emailInput = document.getElementById('peserta_email_input');
                    if (!emailInput.value || !emailInput.value.includes('@')) { alert('Masukkan alamat email yang valid!'); return; }
                }
                
                // Validasi Step 3 (Self-Appraisal)
                if (currentStepEl.dataset.step === "3") {
                    const achievedRadio = document.querySelector('input[name="target_achieved_radio"]:checked');
                    if (!achievedRadio) { alert('Pilih apakah target Anda tercapai!'); return; }
                    document.getElementById('target_achieved_input').value = achievedRadio.value;
                }
                
                if (currentStep < steps.length - 1) { currentStep++; updateView(); }
            });
        });
        document.querySelectorAll('.xr-btn-prev-step').forEach(btn => {
            btn.addEventListener('click', () => { if (currentStep > 0) { currentStep--; updateView(); } });
        });

        const satisfactionSlider = document.getElementById('satisfaction_slider');
        const satisfactionValue = document.getElementById('satisfaction_value');
        satisfactionSlider.addEventListener('input', function() { satisfactionValue.textContent = this.value + ' / 5'; });

        // Native Print Logic
        const printBtn = document.getElementById('btn-print-certificate');
        if (printBtn) { printBtn.addEventListener('click', function() { window.print(); }); }

        form.addEventListener('submit', function(e) {
            e.preventDefault();
            const actionInput = document.createElement('input'); actionInput.type = 'hidden'; actionInput.name = 'action'; actionInput.value = 'view_report'; form.appendChild(actionInput);
            const submitBtns = form.querySelectorAll('button[type="submit"]'); submitBtns.forEach(b => { b.disabled = true; b.innerText = 'Menyimpan...'; b.style.opacity = '0.7'; });
            form.submit();
        });
    });
    </script>
<?php $target_page_title = "Closure"; require_once __DIR__ . '/../includes/splash.php'; ?>
</body>
</html>