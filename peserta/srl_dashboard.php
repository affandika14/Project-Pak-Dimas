<?php
/**
 * peserta/srl_dashboard.php
 * -----------------------------------------------------------------
 * Scene 3: Adaptive Self-Regulated Learning Dashboard.
 * Mahasiswa membuat rencana belajar berbasis skor Pretest (Facione).
 * -----------------------------------------------------------------
 */
require_once __DIR__ . '/../includes/bootstrap.php';

 $peserta = requirePesertaSession();

// 1. Cek apakah sudah punya skor Pretest
 $pretest = getLatestFinishedPretest((int) $peserta['id']);
if (!$pretest) {
    // Jika belum pretest, lempar ke halaman awal/mulai pretest
    redirectTo(BASE_URL . '/peserta/literasi.php');
}

// 2. Cek apakah di sesi ini sudah pernah buat Rencana Belajar (SRL Plan)
 $existingPlan = getActiveSrlPlan((int) $peserta['id']);

// 3. Handle Submit Rencana Baru
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$existingPlan) {
    $dataToSave = [
        'peserta_id'           => (int) $peserta['id'],
        'pretest_id'           => (int) $pretest['id'],
        'fokus_indikator'      => $_POST['fokus_indikator'] ?? '[]', // JSON string dari JS
        'self_efficacy'        => cleanInput($_POST['self_efficacy'] ?? 'Yakin'),
        'difficulty_level'     => cleanInput($_POST['difficulty_level'] ?? 'Normal'),
        'topik_pilihan'        => cleanInput($_POST['topik_pilihan'] ?? 'Hoaks'),
        'target_skor'          => (float) ($_POST['target_skor'] ?? 80),
        'estimasi_waktu'       => (int) ($_POST['estimasi_waktu'] ?? 30),
        'gap_data'             => $_POST['gap_data'] ?? '{}', // JSON string dari JS
        'recommendation_level' => cleanInput($_POST['recommendation_level'] ?? 'Normal Learning'),
        'commitment_status'    => 1 // Otomatis 1 karena baru bisa submit jika centang
    ];

    $planId = createSrlPlan($dataToSave);
    
    // Redirect ke Scene 4 (Simulasi VR)
    // Untuk sementara diarahkan ke halaman sukses dulu, nanti diganti URL VR
    redirectTo(BASE_URL . '/peserta/scene4_orientasi.php'); 
}

// Data Indikator Facione dari Pretest
 $indikators = [
    ['key' => 'interpretation', 'label' => 'Interpretation', 'score' => (float) $pretest['skor_interpretation']],
    ['key' => 'analysis',       'label' => 'Analysis',       'score' => (float) $pretest['skor_analysis']],
    ['key' => 'evaluation',     'label' => 'Evaluation',     'score' => (float) $pretest['skor_evaluation']],
    ['key' => 'inference',      'label' => 'Inference',      'score' => (float) $pretest['skor_inference']],
    ['key' => 'explanation',    'label' => 'Explanation',    'score' => (float) $pretest['skor_explanation']]
];

// Urutkan dari skor terendah untuk rekomendasi default
usort($indikators, function($a, $b) { return $a['score'] <=> $b['score']; });
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard SRL - <?= escapeOutput(APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/xr-ui.css?v=5">
    <style>
        /* Tambahan CSS untuk Wizard Step */
        .xr-step { display: none; width: 100%; animation: xrFadeIn 0.3s ease; }
        .xr-step.active { display: block; }
        .facione-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-top: 20px; text-align: left; }
        .facione-item { background: #f8fafc; padding: 16px; border-radius: 16px; border: 2px solid #e2e8f0; }
        .facione-label { font-size: 20px; font-weight: 700; color: #1e293b; margin-bottom: 8px; display: flex; justify-content: space-between;}
        .facione-score { font-size: 28px; font-weight: 800; color: #2563eb; }
        .status-baik { color: #16a34a; font-size: 16px; font-weight: 600; }
        .status-rendah { color: #dc2626; font-size: 16px; font-weight: 600; }
        
        .check-group { display: flex; flex-direction: column; gap: 16px; text-align: left; margin-top: 24px; }
        .check-item { display: flex; align-items: center; gap: 16px; background: #f8fafc; padding: 16px; border-radius: 16px; border: 2px solid #e2e8f0; font-size: 22px; }
        .check-item input[type="checkbox"], .check-item input[type="radio"] { width: 28px; height: 28px; accent-color: #2563eb; flex-shrink: 0; }
        
        .gap-result { background: #eff6ff; padding: 20px; border-radius: 16px; margin-top: 20px; border: 2px solid #bfdbfe; text-align: left; }
        .gap-item { display: flex; justify-content: space-between; font-size: 22px; margin-bottom: 8px; border-bottom: 1px solid #dbeafe; padding-bottom: 4px;}
        .gap-val { font-weight: 800; color: #dc2626; }
    </style>
</head>
<body>
    <main class="xr-screen">
        
        <!-- MODE REVIEW: Jika sudah pernah buat rencana (misal refresh halaman) -->
        <?php if ($existingPlan): ?>
            <section class="xr-content">
                <span class="xr-badge">Rencana Belajar Aktif</span>
                <h1 class="xr-heading">Rencanamu Sudah Tersimpan</h1>
                <p class="xr-body">Kamu sudah membuat rencana belajar untuk sesi ini.</p>
                
                <div style="margin-top: 32px; text-align: left; background: #fff; padding: 24px; border-radius: 20px;">
                    <p><strong>Target Skor:</strong> <?= number_format((float)$existingPlan['target_skor'], 0) ?></p>
                    <p><strong>Fokus Indikator:</strong> <?= implode(', ', json_decode($existingPlan['fokus_indikator'], true) ?? []) ?></p>
                    <p><strong>Rekomendasi Sistem:</strong> <?= escapeOutput($existingPlan['recommendation_level']) ?></p>
                </div>

                <!-- Nanti tombol ini mengarah ke Scene 4 -->
                                <a href="<?= BASE_URL ?>/peserta/scene4_orientasi.php" class="xr-btn xr-btn-primary xr-btn-center" style="margin-top: 40px;">Mulai Orientasi Kasus</a>
            </section>

        <!-- MODE WIZARD: Jika belum punya rencana -->
        <?php else: ?>
            <form id="srlWizard" method="POST" action="" style="width: 100%; display: flex; flex-direction: column; align-items: center;">
                
                <!-- STEP 1: Analisis Pretest -->
                <div class="xr-step active" data-step="1">
                    <section class="xr-content">
                        <span class="xr-badge">Step 1 dari 6</span>
                        <h1 class="xr-heading">Analisis Kemampuan Awal</h1>
                        <p class="xr-body">Berikut adalah hasil Pretest kamu pada masing-masing indikator berpikir kritis.</p>
                        
                        <div class="facione-grid" id="pretest-scores">
                            <?php foreach ($indikators as $ind): ?>
                                <div class="facione-item">
                                    <div class="facione-label">
                                        <?= $ind['label'] ?>
                                        <span class="<?= $ind['score'] < 70 ? 'status-rendah' : 'status-baik' ?>">
                                            <?= $ind['score'] < 70 ? 'Perlu Ditingkatkan' : 'Baik' ?>
                                        </span>
                                    </div>
                                    <div class="facione-score"><?= number_format($ind['score'], 0) ?></div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <button type="button" class="xr-btn xr-btn-primary xr-btn-center next-step">Selanjutnya</button>
                    </section>
                </div>

                <!-- STEP 2: Fokus Peningkatan -->
                <div class="xr-step" data-step="2">
                    <section class="xr-content">
                        <span class="xr-badge">Step 2 dari 6</span>
                        <h1 class="xr-heading">Fokus Peningkatan</h1>
                        <p class="xr-body">Sistem merekomendasikan indikator terlemah. Kamu boleh mengikuti atau mengubahnya.</p>
                        
                        <div class="check-group" id="focus-group">
                            <?php 
                            // Tampilkan semua indikator, ceklis 2/3 terendah otomatis
                            $allIndikators = [
                                ['key' => 'Interpretation', 'score' => (float) $pretest['skor_interpretation']],
                                ['key' => 'Analysis',       'score' => (float) $pretest['skor_analysis']],
                                ['key' => 'Evaluation',     'score' => (float) $pretest['skor_evaluation']],
                                ['key' => 'Inference',      'score' => (float) $pretest['skor_inference']],
                                ['key' => 'Explanation',    'score' => (float) $pretest['skor_explanation']]
                            ];
                            usort($allIndikators, function($a, $b) { return $a['score'] <=> $b['score']; });
                            
                            foreach ($allIndikators as $i => $ind): 
                                $isLowest = ($i < 3); // Otomatis cek 3 terendah
                            ?>
                                <label class="check-item">
                                    <input type="checkbox" name="fokus_indikator_raw[]" value="<?= $ind['key'] ?>" <?= $isLowest ? 'checked' : '' ?>>
                                    <?= $ind['key'] ?> <span style="font-size:18px; color:#64748b; margin-left:auto;"><?= number_format($ind['score'], 0) ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                        
                        <div style="display: flex; gap: 20px; width: 100%; margin-top: 32px;">
                            <button type="button" class="xr-btn xr-btn-secondary prev-step" style="flex:1;">Kembali</button>
                            <button type="button" class="xr-btn xr-btn-primary next-step" style="flex:2;">Selanjutnya</button>
                        </div>
                    </section>
                </div>

                <!-- STEP 3: Self-Efficacy -->
                <div class="xr-step" data-step="3">
                    <section class="xr-content">
                        <span class="xr-badge">Step 3 dari 6</span>
                        <h1 class="xr-heading">Tingkat Keyakinan</h1>
                        <p class="xr-body">Seberapa yakin kamu bisa mencapai target perbaikan ini?</p>
                        
                        <div class="check-group">
                            <label class="check-item"><input type="radio" name="self_efficacy" value="Sangat yakin" required> Sangat Yakin</label>
                            <label class="check-item"><input type="radio" name="self_efficacy" value="Yakin" checked> Yakin</label>
                            <label class="check-item"><input type="radio" name="self_efficacy" value="Kurang yakin"> Kurang Yakin</label>
                        </div>

                        <input type="hidden" name="difficulty_level" id="difficulty_level" value="Normal">

                        <div style="display: flex; gap: 20px; width: 100%; margin-top: 32px;">
                            <button type="button" class="xr-btn xr-btn-secondary prev-step" style="flex:1;">Kembali</button>
                            <button type="button" class="xr-btn xr-btn-primary next-step" style="flex:2;">Selanjutnya</button>
                        </div>
                    </section>
                </div>

                <!-- STEP 4: Target & Topik -->
                <div class="xr-step" data-step="4">
                    <section class="xr-content">
                        <span class="xr-badge">Step 4 dari 6</span>
                        <h1 class="xr-heading">Target Belajar</h1>
                        
                        <div class="xr-form" style="margin-top: 24px;">
                            <label><strong>Pilih Topik Utama:</strong></label>
                            <select name="topik_pilihan" class="xr-form-input" style="font-size: 24px; padding: 16px; border-radius: 16px; width: 100%; margin-bottom: 24px;">
                                <option value="Hoaks">Hoaks</option>
                                <option value="Privasi">Privasi</option>
                                <option value="Keamanan">Keamanan</option>
                                <option value="Etika">Etika</option>
                            </select>

                            <label><strong>Target Skor (0-100):</strong></label>
                            <input type="number" id="target_skor" name="target_skor" min="0" max="100" value="85" required style="font-size: 28px; padding: 16px; border-radius: 16px; width: 100%; margin-bottom: 24px;">

                            <label><strong>Estimasi Waktu Belajar (menit):</strong></label>
                            <input type="number" name="estimasi_waktu" value="30" required style="font-size: 28px; padding: 16px; border-radius: 16px; width: 100%;">
                        </div>

                        <div style="display: flex; gap: 20px; width: 100%; margin-top: 32px;">
                            <button type="button" class="xr-btn xr-btn-secondary prev-step" style="flex:1;">Kembali</button>
                            <button type="button" class="xr-btn xr-btn-primary next-step" style="flex:2;">Hitung Gap</button>
                        </div>
                    </section>
                </div>

                <!-- STEP 5: Gap Analysis & Rekomendasi -->
                <div class="xr-step" data-step="5">
                    <section class="xr-content">
                        <span class="xr-badge">Step 5 dari 6</span>
                        <h1 class="xr-heading">Gap Analysis</h1>
                        <p class="xr-body">Ini adalah selisih antara target dan kemampuanmu saat ini.</p>
                        
                        <div class="gap-result" id="gap-result-container">
                            <!-- Diisi oleh Javascript -->
                        </div>

                        <input type="hidden" name="gap_data" id="gap_data_input" value="{}">
                        <input type="hidden" name="recommendation_level" id="recommendation_input" value="Normal Learning">

                        <div style="display: flex; gap: 20px; width: 100%; margin-top: 32px;">
                            <button type="button" class="xr-btn xr-btn-secondary prev-step" style="flex:1;">Kembali</button>
                            <button type="button" class="xr-btn xr-btn-primary next-step" style="flex:2;">Komitmen</button>
                        </div>
                    </section>
                </div>

                <!-- STEP 6: Komitmen -->
                <div class="xr-step" data-step="6">
                    <section class="xr-content">
                        <span class="xr-badge">Step 6 dari 6</span>
                        <h1 class="xr-heading">Komitmen Belajar</h1>
                        <p class="xr-body">Centang semua pernyataan di bawah ini untuk mengaktifkan tombol mulai.</p>
                        
                        <div class="check-group">
                            <label class="check-item"><input type="checkbox" class="commitment-check" required> Saya siap belajar hari ini.</label>
                            <label class="check-item"><input type="checkbox" class="commitment-check" required> Saya akan menyelesaikan kasus sampai tuntas.</label>
                            <label class="check-item"><input type="checkbox" class="commitment-check" required> Saya berkomitmen mencapai target saya.</label>
                        </div>

                        <div style="display: flex; gap: 20px; width: 100%; margin-top: 32px;">
                            <button type="button" class="xr-btn xr-btn-secondary prev-step" style="flex:1;">Kembali</button>
                            <button type="submit" id="submitBtn" class="xr-btn xr-btn-primary" style="flex:2; opacity: 0.5; pointer-events: none;">Mulai Kasus</button>
                        </div>
                    </section>
                </div>

            </form>
        <?php endif; ?>

    </main>

    <!-- JAVASCRIPT LOGIC WIZARD -->
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const steps = document.querySelectorAll('.xr-step');
        if (steps.length === 0) return;
        let currentStep = 0;

        function updateView() {
            steps.forEach((step, index) => {
                step.classList.toggle('active', index === currentStep);
            });
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }

        document.querySelectorAll('.next-step').forEach(btn => {
            btn.addEventListener('click', () => {
                // Kalkulasi khusus sebelum pindah step
                if (currentStep === 2) calculateDifficulty(); // Dari Efficacy
                if (currentStep === 3) calculateGap();        // Dari Target Skor
                
                if (currentStep < steps.length - 1) {
                    currentStep++;
                    updateView();
                }
            });
        });

        document.querySelectorAll('.prev-step').forEach(btn => {
            btn.addEventListener('click', () => {
                if (currentStep > 0) {
                    currentStep--;
                    updateView();
                }
            });
        });

        // LOGIC: Self-Efficacy -> Difficulty Level
        function calculateDifficulty() {
            const efficacy = document.querySelector('input[name="self_efficacy"]:checked').value;
            const diffInput = document.getElementById('difficulty_level');
            if (efficacy === 'Sangat yakin') diffInput.value = 'Advanced';
            else if (efficacy === 'Kurang yakin') diffInput.value = 'Easy';
            else diffInput.value = 'Normal';
        }

        // LOGIC: Target Skor -> Gap Analysis
        function calculateGap() {
            const target = parseFloat(document.getElementById('target_skor').value) || 0;
            const pretestScores = <?= json_encode($allIndikators) ?>;
            let gapData = {};
            let maxGap = 0;
            let htmlResult = '';

            pretestScores.forEach(ind => {
                const gap = target - ind.score;
                gapData[ind.key] = gap;
                if (gap > maxGap) maxGap = gap;

                htmlResult += `
                    <div class="gap-item">
                        <span>${ind.key}</span>
                        <span class="gap-val">Gap: ${gap.toFixed(0)}</span>
                    </div>
                `;
            });

            document.getElementById('gap-result-container').innerHTML = htmlResult;
            document.getElementById('gap_data_input').value = JSON.stringify(gapData);

            // Tentukan Rekomendasi berdasarkan Gap Terbesar
            let recommendation = 'Normal Learning';
            if (maxGap > 30) recommendation = 'Additional Learning';
            else if (maxGap < 10) recommendation = 'Advanced Case';
            
            document.getElementById('recommendation_input').value = recommendation;
        }

        // LOGIC: Commitment Checkboxes
        const commitmentChecks = document.querySelectorAll('.commitment-check');
        const submitBtn = document.getElementById('submitBtn');
        
        commitmentChecks.forEach(check => {
            check.addEventListener('change', () => {
                const allChecked = Array.from(commitmentChecks).every(c => c.checked);
                if (allChecked) {
                    submitBtn.style.opacity = '1';
                    submitBtn.style.pointerEvents = 'auto';
                } else {
                    submitBtn.style.opacity = '0.5';
                    submitBtn.style.pointerEvents = 'none';
                }
            });
        });

        // Prepare JSON string for fokus_indikator before submit
        document.getElementById('srlWizard').addEventListener('submit', (e) => {
            const checkedFocus = Array.from(document.querySelectorAll('input[name="fokus_indikator_raw[]"]:checked')).map(el => el.value);
            const hiddenFocusInput = document.createElement('input');
            hiddenFocusInput.type = 'hidden';
            hiddenFocusInput.name = 'fokus_indikator';
            hiddenFocusInput.value = JSON.stringify(checkedFocus);
            e.target.appendChild(hiddenFocusInput);
        });

    });
    </script>
    <?php $target_page_title = "Dashboard SRL"; require_once __DIR__ . '/../includes/splash.php'; ?>
</body>
</html>