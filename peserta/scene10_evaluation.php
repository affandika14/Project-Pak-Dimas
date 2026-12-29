<?php
/**
 * peserta/scene10_evaluation.php
 * -----------------------------------------------------------------
 * Scene 10: Self-Evaluation Phase (Zimmerman).
 * Mahasiswa meninjau Target (Scene 3) vs Hasil Keputusan (Scene 6),
 * mengisi evaluasi diri (2 slide terpisah), dan persiapan Posttest.
 * -----------------------------------------------------------------
 */
require_once __DIR__ . '/../includes/bootstrap.php';

 $peserta = requirePesertaSession();

// Guard: Pastikan sudah melewati Scene 9 (Feedback)
if (!isset($_SESSION['scene8_result']) || !isset($_SESSION['scene8_result']['completed'])) {
    redirectTo(BASE_URL . '/peserta/scene8_reflection.php');
}

 $pesertaId = (int) $peserta['id'];
 $srlPlan = getActiveSrlPlan($pesertaId);
 $decision = getDecisionForCurrentCase($pesertaId, (int)$_SESSION['current_berita_id']);
 $pretestData = getLatestFinishedPretest($pesertaId);

if (!$srlPlan || !$decision || !$pretestData) {
    die("Data target, keputusan, atau pretest tidak ditemukan. Harap mulai dari Scene 3.");
}

// Handle POST Submit (Simpan Evaluasi & LANGSUNG buat Attempt Posttest)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) die('Invalid CSRF Token!');

    $targetAchieved = cleanInput($_POST['target_achieved'] ?? 'Belum');
    $achievementReasonJson = $_POST['achievement_reason_json'] ?? '[]';
    $finalSatisfaction = (int) ($_POST['final_satisfaction'] ?? 3);

    if ($achievementReasonJson === '') $achievementReasonJson = '[]';

    // Simpan Evaluasi Diri ke DB
    saveScene10SelfEval($pesertaId, (int) $srlPlan['id'], $targetAchieved, $achievementReasonJson, $finalSatisfaction);

    // FIX UTAMA: Langsung buat attempt Posttest (ID 3) dan redirect ke kerjakan_tes.php
    $jenisTestId = 3; // ID 3 = Posttest
    $attemptId = startOrResumeAttempt($pesertaId, $jenisTestId);

    $_SESSION['scene10_eval_completed'] = true;
    session_write_close();
    
    // Redirect langsung ke engine tes multistep (kerjakan_tes.php)
    redirectTo(BASE_URL . '/peserta/kerjakan_tes.php?attempt_id=' . $attemptId);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Evaluasi Akhir & Posttest - <?= escapeOutput(APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/xr-ui.css?v=12">
    <style>
        /* Inherit Styles dari Scene 7 & Kerjakan Tes */
        .xr-step { display: none; width: 100%; animation: xrFadeIn 0.3s ease; }
        .xr-step.active { display: block; }

        .check-group { display: flex; flex-direction: column; gap: 16px; text-align: left; margin-top: 24px; }
        .check-item { display: flex; align-items: center; gap: 16px; background: #f8fafc; padding: 16px; border-radius: 16px; border: 2px solid #e2e8f0; font-size: 22px; cursor: pointer; }
        .check-item:has(input:checked) { border-color: #2563eb; background: #eff6ff; }
        .check-item input { width: 28px; height: 28px; accent-color: #2563eb; flex-shrink: 0; }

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

        .dashboard-box { background: #ffffff; padding: 32px; border-radius: 20px; box-shadow: 0 4px 12px rgba(0,0,0,0.05); text-align: left; margin-bottom: 32px; }
        .status-badge { display: inline-block; padding: 8px 16px; border-radius: 12px; font-weight: 800; color: white; font-size: 18px; }
        .status-benar { background: #16a34a; }
        .status-salah { background: #dc2626; }
    </style>
</head>
<body>
    <main class="xr-screen">
        <form id="evalWizard" method="POST" action="" novalidate style="width: 100%; display: flex; flex-direction: column; align-items: center;">
            
            <?= csrfField() ?>
            <input type="hidden" name="target_achieved" id="target_achieved_input" value="Belum">
            <input type="hidden" name="achievement_reason_json" id="achievement_reason_json_input" value="[]">

            <!-- STEP 1: Dashboard Target vs Hasil -->
            <div class="xr-step active" data-step="1">
                <section class="xr-content">
                    <span class="xr-badge">Step 1 dari 4</span>
                    <h1 class="xr-heading">Evaluasi Pencapaian Target</h1>
                    <p class="xr-body">Bandingkan target belajar Anda (Scene 3) dengan hasil simulasi yang telah Anda lakukan.</p>
                    
                    <div class="dashboard-box">
                        <h3 style="margin-bottom: 16px; color: #0f172a;">🎯 Target Awal Anda:</h3>
                        <ul style="list-style: none; padding: 0; font-size: 20px; color: #334155;">
                            <li>📌 Target Skor: <strong><?= escapeOutput($srlPlan['target_skor']) ?></strong></li>
                            <li>⏱ Estimasi Waktu: <strong><?= escapeOutput($srlPlan['estimasi_waktu']) ?> menit</strong></li>
                            <li>🧠 Fokus Indikator: <strong><?= escapeOutput(implode(', ', json_decode($srlPlan['fokus_indikator'] ?? '[]', true))) ?></strong></li>
                        </ul>
                    </div>

                    <div class="dashboard-box">
                        <h3 style="margin-bottom: 16px; color: #0f172a;">🏁 Hasil Simulasi Anda:</h3>
                        <ul style="list-style: none; padding: 0; font-size: 20px; color: #334155;">
                            <li>📊 Skor Pretest Awal: <strong><?= escapeOutput($pretestData['nilai']) ?></strong></li>
                            <?php 
                                $isCorrect = (int) $decision['is_correct'];
                                $statusLabel = $isCorrect === 1 ? 'Tepat (Berhasil)' : 'Salah (Terjebak Hoaks)';
                                $statusClass = $isCorrect === 1 ? 'status-benar' : 'status-salah';
                            ?>
                            <li>⚖️ Status Keputusan Kasus: <span class="status-badge <?= $statusClass ?>"><?= $statusLabel ?></span></li>
                        </ul>
                    </div>

                    <div class="xr-nav-buttons">
                        <button type="button" class="xr-btn xr-btn-primary xr-btn-next-step">Selanjutnya</button>
                    </div>
                </section>
            </div>

            <!-- STEP 2: Self-Evaluation (Target Tercapai?) - SLIDE TERPISAH -->
            <div class="xr-step" data-step="2">
                <section class="xr-content">
                    <span class="xr-badge">Step 2 dari 4</span>
                    <h1 class="xr-heading">Evaluasi Diri Akhir</h1>
                    <p class="xr-body">Apakah Anda merasa target belajar Anda berhasil tercapai?</p>
                    
                    <div class="radio-group">
                        <label class="radio-item"><input type="radio" name="target_achieved_radio" value="Ya"> Ya, target tercapai</label>
                        <label class="radio-item"><input type="radio" name="target_achieved_radio" value="Sebagian"> Sebagian tercapai</label>
                        <label class="radio-item"><input type="radio" name="target_achieved_radio" value="Belum"> Belum tercapai</label>
                    </div>

                    <div class="xr-nav-buttons">
                        <button type="button" class="xr-btn xr-btn-secondary xr-btn-prev-step">Sebelumnya</button>
                        <button type="button" class="xr-btn xr-btn-primary xr-btn-next-step">Selanjutnya</button>
                    </div>
                </section>
            </div>

            <!-- STEP 3: Causal Attribution (Mengapa?) - SLIDE TERPISAH -->
            <div class="xr-step" data-step="3">
                <section class="xr-content">
                    <span class="xr-badge">Step 3 dari 4</span>
                    <h1 class="xr-heading">Analisis Penyebab (Attribution)</h1>
                    <p class="xr-body">Mengapa Anda merasa demikian? (Boleh lebih dari satu)</p>
                    
                    <div class="check-group">
                        <label class="check-item"><input type="checkbox" name="reason[]" value="strategi_tepat"> Strategi investigasi saya tepat</label>
                        <label class="check-item"><input type="checkbox" name="reason[]" value="waktu_cukup"> Waktu belajar cukup</label>
                        <label class="check-item"><input type="checkbox" name="reason[]" value="bukti_ditemukan"> Bukti valid mudah ditemukan</label>
                        <label class="check-item"><input type="checkbox" name="reason[]" value="kesulitan_verifikasi"> Kesulitan verifikasi sumber</label>
                        <label class="check-item"><input type="checkbox" name="reason[]" value="terpengaruh_hoaks"> Terpengaruh informasi hoaks</label>
                        <label class="check-item"><input type="checkbox" name="reason[]" value="waktu_habis"> Estimasi waktu habis</label>
                    </div>

                    <div class="xr-nav-buttons">
                        <button type="button" class="xr-btn xr-btn-secondary xr-btn-prev-step">Sebelumnya</button>
                        <button type="button" class="xr-btn xr-btn-primary xr-btn-next-step">Selanjutnya</button>
                    </div>
                </section>
            </div>

            <!-- STEP 4: Kepuasan & Mulai Posttest -->
            <div class="xr-step" data-step="4">
                <section class="xr-content" style="text-align: center;">
                    <span class="xr-badge">Step 4 dari 4</span>
                    <h1 class="xr-heading">Kepuasan Belajar & Posttest</h1>
                    <p class="xr-body">Seberapa puas Anda dengan seluruh proses pembelajaran VR hari ini?</p>
                    
                    <div class="slider-container">
                        <input type="range" id="satisfaction_slider" name="final_satisfaction" min="1" max="5" value="3" step="1">
                        <div class="slider-value" id="satisfaction_value">3 / 5</div>
                    </div>

                    <div style="margin-top: 40px; background: #eff6ff; padding: 24px; border-radius: 16px; border: 2px solid #2563eb;">
                        <h3 style="color: #1e40af; margin-bottom: 12px;">📝 Posttest Berpikir Kritis</h3>
                        <p style="font-size: 20px; color: #334155;">Evaluasi akhir ini akan mengukur peningkatan kemampuan Facione Anda setelah simulasi VR. Soal akan muncul satu per satu.</p>
                    </div>

                    <div class="xr-nav-buttons" style="margin-top: 36px;">
                        <button type="button" class="xr-btn xr-btn-secondary xr-btn-prev-step">Sebelumnya</button>
                        <button type="submit" id="btn-submit-eval" class="xr-btn xr-btn-primary">Mulai Posttest</button>
                    </div>
                </section>
            </div>

        </form>
    </main>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const steps = document.querySelectorAll('.xr-step');
        const form = document.getElementById('evalWizard');
        if (steps.length === 0 || !form) return;
        let currentStep = 0;

        function updateView() {
            steps.forEach((step, index) => step.classList.toggle('active', index === currentStep));
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }

        // Tombol Next (Validasi per slide)
        document.querySelectorAll('.xr-btn-next-step').forEach(btn => {
            btn.addEventListener('click', () => {
                const currentStepEl = steps[currentStep];

                // Khusus Step 2: Validasi Radio Target Achievement
                if (currentStepEl.dataset.step === "2") {
                    const achievedRadio = document.querySelector('input[name="target_achieved_radio"]:checked');
                    if (!achievedRadio) { alert('Pilih apakah target Anda tercapai atau belum!'); return; }
                    document.getElementById('target_achieved_input').value = achievedRadio.value;
                }

                // Khusus Step 3: Validasi Checkbox Attribution & Pack JSON
                if (currentStepEl.dataset.step === "3") {
                    const reasonChecked = Array.from(document.querySelectorAll('input[name="reason[]"]:checked')).map(el => el.value);
                    if (reasonChecked.length === 0) { alert('Pilih minimal 1 alasan evaluasi!'); return; }
                    document.getElementById('achievement_reason_json_input').value = JSON.stringify(reasonChecked);
                }

                if (currentStep < steps.length - 1) {
                    currentStep++;
                    updateView();
                }
            });
        });

        // Tombol Prev
        document.querySelectorAll('.xr-btn-prev-step').forEach(btn => {
            btn.addEventListener('click', () => {
                if (currentStep > 0) {
                    currentStep--;
                    updateView();
                }
            });
        });

        // Slider Logic
        const satisfactionSlider = document.getElementById('satisfaction_slider');
        const satisfactionValue = document.getElementById('satisfaction_value');
        satisfactionSlider.addEventListener('input', function() { satisfactionValue.textContent = this.value + ' / 5'; });

        // Submit Logic
        form.addEventListener('submit', function() {
            const btn = document.getElementById('btn-submit-eval');
            btn.disabled = true; btn.innerText = 'Memulai Tes...'; btn.style.opacity = '0.7';
        });
    });
    </script>
    <?php $target_page_title = "Evaluasi Akhir"; require_once __DIR__ . '/../includes/splash.php'; ?>
</body>
</html>