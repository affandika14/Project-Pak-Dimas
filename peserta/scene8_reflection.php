<?php
/**
 * peserta/scene8_reflection.php
 * -----------------------------------------------------------------
 * Scene 8: Refleksi Diri (Self-Reflection Phase - Zimmerman).
 * Mahasiswa menginput bukti URL, evaluasi diri, atribusi, dan rencana perbaikan.
 * -----------------------------------------------------------------
 */
require_once __DIR__ . '/../includes/bootstrap.php';

 $peserta = requirePesertaSession();

// Guard: Pastikan sudah melewati Scene 7
if (!isset($_SESSION['current_berita_id']) || !isset($_SESSION['scene6_result'])) {
    redirectTo(BASE_URL . '/peserta/scene4_orientasi.php');
}

 $beritaId = (int) $_SESSION['current_berita_id'];
 $pesertaId = (int) $peserta['id'];
 $srlPlan = getActiveSrlPlan($pesertaId);
 $decision = getDecisionForCurrentCase($pesertaId, $beritaId);

if (!$srlPlan || !$decision) {
    die("Data target atau keputusan tidak ditemukan. Harap mulai dari Scene 4.");
}

// Handle POST Submit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) die('Invalid CSRF Token!');

    $evidenceValidJson = $_POST['evidence_valid_json'] ?? '[]';
    $evidenceInvalidJson = $_POST['evidence_invalid_json'] ?? '[]';
    $selfEvalScore = (int) ($_POST['self_evaluation_score'] ?? 3);
    $attributionJson = $_POST['attribution_json'] ?? '[]';
    $reflectionNotes = cleanInput($_POST['reflection_notes'] ?? '');
    $satisfactionScore = (int) ($_POST['satisfaction_score'] ?? 3);
    $improvementPlanJson = $_POST['improvement_plan_json'] ?? '[]';

    // Force valid JSON if empty
    if ($evidenceValidJson === '') $evidenceValidJson = '[]';
    if ($evidenceInvalidJson === '') $evidenceInvalidJson = '[]';
    if ($attributionJson === '') $attributionJson = '[]';
    if ($improvementPlanJson === '') $improvementPlanJson = '[]';

    // Simpan ke DB (Menggunakan function saveScene8Reflection)
    saveScene8Reflection(
        $pesertaId, 
        (int) $srlPlan['id'], 
        (int) $decision['id'], 
        $evidenceValidJson, 
        $evidenceInvalidJson, 
        $selfEvalScore, 
        $attributionJson, 
        $reflectionNotes, 
        $satisfactionScore, 
        $improvementPlanJson
    );

    // FIX: Set Session Flag agar Scene 9 tahu bahwa Scene 8 sudah selesai
    $_SESSION['scene8_result'] = [
        'completed' => true
    ];

    session_write_close();
    redirectTo(BASE_URL . '/peserta/scene9_feedback.php'); 
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Refleksi Diri - <?= escapeOutput(APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/xr-ui.css?v=10">
    <style>
        .xr-step { display: none; width: 100%; animation: xrFadeIn 0.3s ease; }
        .xr-step.active { display: block; }
        .check-group { display: flex; flex-direction: column; gap: 16px; text-align: left; margin-top: 24px; }
        .check-item { display: flex; align-items: center; gap: 16px; background: #f8fafc; padding: 16px; border-radius: 16px; border: 2px solid #e2e8f0; font-size: 22px; cursor: pointer; }
        .check-item:has(input:checked) { border-color: #2563eb; background: #eff6ff; }
        .check-item input { width: 28px; height: 28px; accent-color: #2563eb; flex-shrink: 0; }
        .slider-container { margin-top: 24px; text-align: center; }
        .slider-container input[type="range"] { width: 100%; height: 12px; -webkit-appearance: none; background: #cbd5e1; border-radius: 6px; outline: none; }
        .slider-container input[type="range"]::-webkit-slider-thumb { -webkit-appearance: none; width: 40px; height: 40px; background: #2563eb; border-radius: 50%; cursor: pointer; }
        .slider-value { font-size: 36px; font-weight: 800; color: #2563eb; margin-top: 12px; }
        .xr-nav-buttons { display: flex; gap: 20px; width: 100%; margin-top: 36px; }
        .xr-nav-buttons .xr-btn { flex: 1; }

        /* Dynamic URL Form Styles */
        .url-group { margin-bottom: 32px; }
        .url-row { display: flex; gap: 12px; margin-bottom: 12px; align-items: center; }
        .url-row input { flex: 1; padding: 16px; border-radius: 12px; border: 2px solid #e2e8f0; font-size: 18px; background: #fff; }
        .url-row input.invalid-url { border-color: #ef4444; background: #fef2f2; }
        .btn-add-url { background: #16a34a; color: white; border-radius: 12px; padding: 12px 24px; font-size: 20px; border: none; cursor: pointer; }
        .btn-remove-url { background: #dc2626; color: white; border-radius: 12px; padding: 12px 16px; font-size: 20px; border: none; cursor: pointer; }
        .dashboard-metric { background: #f8fafc; padding: 16px; border-radius: 12px; display: inline-block; margin-right: 16px; text-align: center; min-width: 100px; }
        .metric-val { font-size: 28px; font-weight: 800; color: #0f172a; }
        .metric-label { font-size: 16px; color: #64748b; }
    </style>
</head>
<body>
    <main class="xr-screen">
        <!-- FIX UTAMA: Tambahkan novalidate agar browser Vuplex/Chrome tidak memblokir submit karena hidden inputs -->
        <form id="reflectionWizard" method="POST" action="" novalidate style="width: 100%; display: flex; flex-direction: column; align-items: center;">
            
            <?= csrfField() ?>
            <input type="hidden" name="evidence_valid_json" id="evidence_valid_json_input" value="[]">
            <input type="hidden" name="evidence_invalid_json" id="evidence_invalid_json_input" value="[]">
            <input type="hidden" name="attribution_json" id="attribution_json_input" value="[]">
            <input type="hidden" name="improvement_plan_json" id="improvement_plan_json_input" value="[]">

            <!-- STEP 1: Input & Kategorisasi Bukti -->
            <div class="xr-step active" data-step="1">
                <section class="xr-content">
                    <span class="xr-badge">Step 1 dari 7</span>
                    <h1 class="xr-heading">Bukti Investigasi Anda</h1>
                    <p class="xr-body">Masukkan URL/link bukti yang Anda temukan selama investigasi VR. Pisahkan mana yang Anda anggap <strong>Valid</strong> dan <strong>Invalid</strong>.</p>
                    
                    <!-- Dashboard Hitung Bukti (Realtime via JS) -->
                    <div style="text-align: center; margin-bottom: 32px;">
                        <div class="dashboard-metric"><div class="metric-val" id="count_valid">0</div><div class="metric-label">Bukti Valid</div></div>
                        <div class="dashboard-metric"><div class="metric-val" id="count_invalid">0</div><div class="metric-label">Bukti Invalid</div></div>
                        <div class="dashboard-metric"><div class="metric-val" id="count_total">0</div><div class="metric-label">Total Bukti</div></div>
                    </div>

                    <h3 style="color: #16a34a;">✅ Bukti VALID (Kredibel & Terverifikasi)</h3>
                    <div class="url-group" id="valid-url-group">
                        <!-- FIX: Ubah type="url" ke type="text" dan hapus required -->
                        <div class="url-row"><input type="text" placeholder="https://example.com/berita-resmi"><button type="button" class="btn-remove-url" onclick="removeUrl(this)">-</button></div>
                    </div>
                    <button type="button" class="btn-add-url" onclick="addUrl('valid-url-group')">+ Tambah Bukti Valid</button>

                    <h3 style="color: #dc2626; margin-top: 32px;">❌ Bukti INVALID (Tidak Kredibel / Hoaks)</h3>
                    <div class="url-group" id="invalid-url-group">
                        <!-- FIX: Ubah type="url" ke type="text" dan hapus required -->
                        <div class="url-row"><input type="text" placeholder="https://facebook.com/post-hoaks"><button type="button" class="btn-remove-url" onclick="removeUrl(this)">-</button></div>
                    </div>
                    <button type="button" class="btn-add-url" onclick="addUrl('invalid-url-group')">+ Tambah Bukti Invalid</button>

                    <div class="xr-nav-buttons" style="margin-top: 40px;">
                        <button type="button" class="xr-btn xr-btn-primary next-step">Selanjutnya</button>
                    </div>
                </section>
            </div>

            <!-- STEP 2: Self-Evaluation -->
            <div class="xr-step" data-step="2">
                <section class="xr-content">
                    <span class="xr-badge">Step 2 dari 7</span>
                    <h1 class="xr-heading">Evaluasi Diri</h1>
                    <p class="xr-body">Seberapa efektif strategi investigasi Anda?</p>
                    
                    <div class="slider-container">
                        <input type="range" id="self_eval_slider" name="self_evaluation_score" min="1" max="5" value="3" step="1">
                        <div class="slider-value" id="self_eval_value">3 / 5</div>
                    </div>

                    <div class="xr-nav-buttons">
                        <button type="button" class="xr-btn xr-btn-secondary prev-step">Kembali</button>
                        <button type="button" class="xr-btn xr-btn-primary next-step">Selanjutnya</button>
                    </div>
                </section>
            </div>

            <!-- STEP 3: Attribution (Analisis Penyebab) -->
            <div class="xr-step" data-step="3">
                <section class="xr-content">
                    <span class="xr-badge">Step 3 dari 7</span>
                    <h1 class="xr-heading">Analisis Penyebab</h1>
                    <p class="xr-body">Mengapa Anda berhasil atau belum berhasil? (Boleh lebih dari satu)</p>
                    
                    <div class="check-group">
                        <label class="check-item"><input type="checkbox" name="attribution[]" value="memilih_sumber_resmi"> Saya memilih sumber resmi</label>
                        <label class="check-item"><input type="checkbox" name="attribution[]" value="kurang_teliti"> Saya kurang teliti</label>
                        <label class="check-item"><input type="checkbox" name="attribution[]" value="terburu_buru"> Saya terburu-buru</label>
                        <label class="check-item"><input type="checkbox" name="attribution[]" value="kurang_memeriksa_domain"> Saya kurang memeriksa domain</label>
                        <label class="check-item"><input type="checkbox" name="attribution[]" value="tidak_membandingkan_sumber"> Saya tidak membandingkan sumber</label>
                        <label class="check-item"><input type="checkbox" name="attribution[]" value="mengikuti_strategi"> Saya mengikuti strategi investigasi</label>
                    </div>

                    <div class="xr-nav-buttons">
                        <button type="button" class="xr-btn xr-btn-secondary prev-step">Kembali</button>
                        <button type="button" class="xr-btn xr-btn-primary next-step">Selanjutnya</button>
                    </div>
                </section>
            </div>

            <!-- STEP 4: Refleksi Pembelajaran -->
            <div class="xr-step" data-step="4">
                <section class="xr-content">
                    <span class="xr-badge">Step 4 dari 7</span>
                    <h1 class="xr-heading">Catatan Refleksi</h1>
                    <p class="xr-body">Apa pelajaran paling penting yang Anda peroleh hari ini?</p>
                    
                    <textarea name="reflection_notes" rows="4" style="width: 100%; padding: 16px; border-radius: 16px; border: 2px solid #e2e8f0; font-size: 18px;" placeholder="Tuliskan kesimpulan belajar Anda..."></textarea>

                    <div class="xr-nav-buttons">
                        <button type="button" class="xr-btn xr-btn-secondary prev-step">Kembali</button>
                        <button type="button" class="xr-btn xr-btn-primary next-step">Selanjutnya</button>
                    </div>
                </section>
            </div>

            <!-- STEP 5: Self Satisfaction -->
            <div class="xr-step" data-step="5">
                <section class="xr-content">
                    <span class="xr-badge">Step 5 dari 7</span>
                    <h1 class="xr-heading">Kepuasan Belajar</h1>
                    <p class="xr-body">Seberapa puas Anda dengan proses belajar hari ini?</p>
                    
                    <div class="slider-container">
                        <input type="range" id="satisfaction_slider" name="satisfaction_score" min="1" max="5" value="3" step="1">
                        <div class="slider-value" id="satisfaction_value">3 / 5</div>
                    </div>

                    <div class="xr-nav-buttons">
                        <button type="button" class="xr-btn xr-btn-secondary prev-step">Kembali</button>
                        <button type="button" class="xr-btn xr-btn-primary next-step">Selanjutnya</button>
                    </div>
                </section>
            </div>

            <!-- STEP 6: Feed Forward (Rencana Perbaikan) -->
            <div class="xr-step" data-step="6">
                <section class="xr-content">
                    <span class="xr-badge">Step 6 dari 7</span>
                    <h1 class="xr-heading">Rencana Perbaikan</h1>
                    <p class="xr-body">Apa yang akan Anda tingkatkan pada pembelajaran berikutnya?</p>
                    
                    <div class="check-group">
                        <label class="check-item"><input type="checkbox" name="improvement[]" value="analisis"> Analisis</label>
                        <label class="check-item"><input type="checkbox" name="improvement[]" value="evaluasi"> Evaluasi</label>
                        <label class="check-item"><input type="checkbox" name="improvement[]" value="inferensi"> Inferensi</label>
                        <label class="check-item"><input type="checkbox" name="improvement[]" value="verifikasi_bukti"> Verifikasi Bukti</label>
                        <label class="check-item"><input type="checkbox" name="improvement[]" value="time_management"> Time Management</label>
                        <label class="check-item"><input type="checkbox" name="improvement[]" value="self_confidence"> Self Confidence</label>
                    </div>

                    <div class="xr-nav-buttons">
                        <button type="button" class="xr-btn xr-btn-secondary prev-step">Kembali</button>
                        <button type="button" class="xr-btn xr-btn-primary next-step">Selanjutnya</button>
                    </div>
                </section>
            </div>

            <!-- STEP 7: Konfirmasi -->
            <div class="xr-step" data-step="7">
                <section class="xr-content" style="text-align: center;">
                    <span class="xr-badge">Step 7 dari 7</span>
                    <h1 class="xr-heading">Refleksi Selesai</h1>
                    <p class="xr-body">Seluruh evaluasi diri Anda telah tercatat. Data ini akan menjadi dasar Feedback di Scene selanjutnya.</p>
                    
                    <button type="submit" id="btn-submit-reflection" class="xr-btn xr-btn-primary xr-btn-center" style="margin-top: 40px;">Lihat Feedback (Scene 9)</button>
                </section>
            </div>

        </form>
    </main>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const steps = document.querySelectorAll('.xr-step');
        const form = document.getElementById('reflectionWizard');
        if (steps.length === 0 || !form) return;
        let currentStep = 0;

        function updateView() {
            steps.forEach((step, index) => step.classList.toggle('active', index === currentStep));
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }

        // Wizard Navigation with Validation
        document.querySelectorAll('.next-step').forEach(btn => {
            btn.addEventListener('click', () => {
                if (currentStep === 0) { // Step 1: URL Validation
                    // FIX: Ubah selector dari type="url" ke type="text" karena kita hapus native validation
                    const validInputs = document.querySelectorAll('#valid-url-group input[type="text"]');
                    const invalidInputs = document.querySelectorAll('#invalid-url-group input[type="text"]');
                    let urlRegex = /^(https?:\/\/)?([\w-]+\.)+[\w-]+(\/[\w- .\/?%&=]*)?$/;
                    let hasError = false;

                    const filledValidUrls = [];
                    const filledInvalidUrls = [];

                    validInputs.forEach(input => { 
                        if (input.value.trim() !== '') {
                            if (!urlRegex.test(input.value)) { 
                                input.classList.add('invalid-url'); hasError = true; 
                            } else { 
                                input.classList.remove('invalid-url'); 
                                filledValidUrls.push(input.value.trim());
                            }
                        } else {
                            input.classList.remove('invalid-url'); // Bersihkan style jika dikosongkan
                        }
                    });

                    invalidInputs.forEach(input => { 
                        if (input.value.trim() !== '') {
                            if (!urlRegex.test(input.value)) { 
                                input.classList.add('invalid-url'); hasError = true; 
                            } else { 
                                input.classList.remove('invalid-url'); 
                                filledInvalidUrls.push(input.value.trim());
                            }
                        } else {
                            input.classList.remove('invalid-url');
                        }
                    });

                    // Cek apakah minimal ada 1 bukti yang diisi
                    if (filledValidUrls.length === 0 && filledInvalidUrls.length === 0) {
                        alert('Anda harus memasukkan minimal 1 bukti URL (Valid atau Invalid)!');
                        return; // Blokir lanjut
                    }

                    if (hasError) { alert('Pastikan semua URL yang diisi dimulai dengan http/https dan formatnya benar!'); return; }

                    // Pack URLs to JSON & Update Dashboard Counts
                    document.getElementById('evidence_valid_json_input').value = JSON.stringify(filledValidUrls);
                    document.getElementById('evidence_invalid_json_input').value = JSON.stringify(filledInvalidUrls);

                    document.getElementById('count_valid').innerText = filledValidUrls.length;
                    document.getElementById('count_invalid').innerText = filledInvalidUrls.length;
                    document.getElementById('count_total').innerText = filledValidUrls.length + filledInvalidUrls.length;
                }

                if (currentStep === 2) { // Step 3: Attribution
                    const attrChecked = Array.from(document.querySelectorAll('input[name="attribution[]"]:checked')).map(el => el.value);
                    if (attrChecked.length === 0) { alert('Pilih minimal 1 alasan!'); return; }
                    document.getElementById('attribution_json_input').value = JSON.stringify(attrChecked);
                }

                if (currentStep === 5) { // Step 6: Improvement Plan
                    const impChecked = Array.from(document.querySelectorAll('input[name="improvement[]"]:checked')).map(el => el.value);
                    if (impChecked.length === 0) { alert('Pilih minimal 1 rencana perbaikan!'); return; }
                    document.getElementById('improvement_plan_json_input').value = JSON.stringify(impChecked);
                }

                currentStep++;
                updateView();
            });
        });

        document.querySelectorAll('.prev-step').forEach(btn => {
            btn.addEventListener('click', () => { if (currentStep > 0) { currentStep--; updateView(); } });
        });

        // Dynamic URL Buttons Logic
        window.addUrl = function(groupId) {
            const group = document.getElementById(groupId);
            const newRow = document.createElement('div');
            newRow.className = 'url-row';
            // FIX: Ubah type="url" ke type="text"
            newRow.innerHTML = `<input type="text" placeholder="Masukkan URL..."><button type="button" class="btn-remove-url" onclick="removeUrl(this)">-</button>`;
            group.appendChild(newRow);
        };

        window.removeUrl = function(btn) {
            const row = btn.closest('.url-row');
            const group = row.closest('.url-group');
            if (group.querySelectorAll('.url-row').length > 1) { row.remove(); } // Prevent removing last row
        };

        // Sliders Logic
        const selfEvalSlider = document.getElementById('self_eval_slider');
        const selfEvalValue = document.getElementById('self_eval_value');
        selfEvalSlider.addEventListener('input', function() { selfEvalValue.textContent = this.value + ' / 5'; });

        const satisfactionSlider = document.getElementById('satisfaction_slider');
        const satisfactionValue = document.getElementById('satisfaction_value');
        satisfactionSlider.addEventListener('input', function() { satisfactionValue.textContent = this.value + ' / 5'; });

        // Disable submit on click
        form.addEventListener('submit', function() {
            const btn = document.getElementById('btn-submit-reflection');
            btn.disabled = true; btn.innerText = 'Menyimpan...'; btn.style.opacity = '0.7';
        });
    });
    </script>
    <?php $target_page_title = "Refleksi Diri"; require_once __DIR__ . '/../includes/splash.php'; ?>
</body>
</html>