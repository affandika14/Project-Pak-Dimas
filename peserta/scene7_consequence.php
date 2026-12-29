<?php
/**
 * peserta/scene7_consequence.php
 * -----------------------------------------------------------------
 * Scene 7: Action & Consequence Simulation.
 * Mahasiswa mengalami dampak dari keputusan Scene 6.
 * Web bertindak sebagai Consequence Engine (Business Rules) karena
 * VR hanya menampilkan Web via Vuplex WebView.
 * -----------------------------------------------------------------
 */
require_once __DIR__ . '/../includes/bootstrap.php';

 $peserta = requirePesertaSession();

// 1. Pastikan peserta sudah melewati Scene 6 dan punya data di session
if (!isset($_SESSION['current_berita_id']) || !isset($_SESSION['scene6_result'])) {
    // JIKA DATA KOSONG, KEMBALI KE AWAL KASUS (Scene 4), BUKAN SCENE 6!
    // Ini memutus infinite loop 302.
    redirectTo(BASE_URL . '/peserta/scene4_orientasi.php');
}

 $beritaId = (int) $_SESSION['current_berita_id'];
 $pesertaId = (int) $peserta['id'];

// 2. Ambil detail keputusan dari DB (Scene 6) untuk di-review dan dihitung
 $decision = getDecisionForCurrentCase($pesertaId, $beritaId);
if (!$decision) {
    // FIX: Jika data DB tidak ada, kembalikan ke Orientasi Kasus (Scene 4). 
    // Jangan kembali ke Scene 6 agar tidak infinite loop 302.
    redirectTo(BASE_URL . '/peserta/scene4_orientasi.php');
}

// =============================================================
// CONSEQUENCE ENGINE (BUSINESS RULES)
// =============================================================
 $isCorrect = (bool) $decision['is_correct'];
 $tindakan = $decision['tindakan'];

// Default Consequence (Partial)
 $consequenceData = [
    'status'    => 'Sebagian Terlindungi',
    'icon'      => '⚠️',
    'desc'      => 'Informasi masih bisa menyebar ke sebagian orang, namun upaya Anda sudah membantu.',
    'victims'   => 15,
    'society'   => 'Waspada'
];

// Rule 1: Positive (Jawaban benar & Tindakan tepat)
if ($isCorrect && in_array($tindakan, ['melaporkan', 'menghapus', 'tidak_menyebarkan'])) {
    $consequenceData = [
        'status'    => 'Berhasil Dihentikan',
        'icon'      => '✅',
        'desc'      => 'Hoaks/penipuan berhasil dilaporkan dan dihapus. Masyarakat terlindungi dari informasi palsu!',
        'victims'   => 0,
        'society'   => 'Terlindungi'
    ];
} 
// Rule 2: Negative/Side-effect (Jawaban salah, berita valid tapi dilaporkan/dihapus)
elseif (!$isCorrect && in_array($tindakan, ['melaporkan', 'menghapus'])) {
    $consequenceData = [
        'status'    => 'Informasi Valid Dihilangkan',
        'icon'      => '❌',
        'desc'      => 'Anda melaporkan/menghapus informasi yang sebenarnya valid (benar). Masyarakat kehilangan akses ke informasi penting.',
        'victims'   => 'Kehilangan Info',
        'society'   => 'Terdampak Misinformation'
    ];
}
// Rule 3: Partial (Hanya mengingatkan teman)
elseif ($tindakan === 'mengingatkan') {
    // Tetap pakai default partial di atas
}

 $confidenceBefore = (int) $decision['keyakinan'];

// =============================================================
// HANDLE POST SUBMIT (Menyimpan log Scene 7)
// =============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $consequenceStatus = cleanInput($_POST['consequence_status'] ?? $consequenceData['status']);
    $situationalJson = $_POST['situational_json'] ?? '[]';
    $followUpJson = $_POST['follow_up_json'] ?? '[]';
    $confidenceAfter = (int) ($_POST['confidence_after'] ?? 3);

    // Validasi CSRF
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        die('Invalid CSRF Token!');
    }

    // Save ke DB
    saveScene7Consequence(
        $pesertaId, 
        (int) $decision['id'], 
        $consequenceStatus, 
        $situationalJson, 
        $followUpJson, 
        $confidenceBefore, 
        $confidenceAfter
    );

    // Simpan hasil ke session untuk digunakan di Scene 8 & 9
    $_SESSION['scene7_result'] = [
        'consequence_status' => $consequenceStatus,
        'confidence_before'  => $confidenceBefore,
        'confidence_after'   => $confidenceAfter
    ];

    // FIX: Redirect langsung ke Scene 8 (Reflection)
    // Jangan unset session current_berita_id karena Scene 8 butuh itu!
    session_write_close();
    redirectTo(BASE_URL . '/peserta/scene8_reflection.php');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Simulasi Konsekuensi - <?= escapeOutput(APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/xr-ui.css?v=9">
    <style>
        /* Inherit dari Scene 6 & 2 */
        .xr-step { display: none; width: 100%; animation: xrFadeIn 0.3s ease; }
        .xr-step.active { display: block; }

        /* CSS Khusus Scene 7 */
        .review-card { background: #f1f5f9; border: 2px solid #e2e8f0; border-radius: 20px; padding: 24px; margin-bottom: 24px; }
        .review-row { display: flex; justify-content: space-between; margin-bottom: 12px; font-size: 20px; }
        .review-label { font-weight: 600; color: #64748b; }
        .review-val { font-weight: 800; color: #1e293b; }

        .sim-action-btn { background: #dc2626; color: white; padding: 20px 40px; border-radius: 16px; font-size: 24px; font-weight: 700; border: none; cursor: pointer; box-shadow: 0 8px 16px rgba(0,0,0,0.2); transition: transform 0.1s; }
        .sim-action-btn:active { transform: scale(0.95); }
        .sim-action-btn.success-action { background: #16a34a; }

        .dashboard-card { background: white; border-radius: 20px; padding: 32px; box-shadow: 0 4px 12px rgba(0,0,0,0.05); text-align: center; margin-top: 24px; }
        .dash-icon { font-size: 64px; margin-bottom: 16px; }
        .dash-status { font-size: 28px; font-weight: 800; margin-bottom: 8px; }
        .dash-desc { font-size: 20px; color: #475569; margin-bottom: 24px; }
        .dash-metrics { display: flex; justify-content: center; gap: 32px; margin-top: 24px; }
        .metric-box { background: #f8fafc; padding: 16px 24px; border-radius: 12px; }
        .metric-val { font-size: 28px; font-weight: 800; color: #0f172a; }
        .metric-label { font-size: 16px; color: #64748b; }

        /* Simulasi Pop-up */
        .sim-overlay { display: none; position: fixed; top:0; left:0; width:100%; height:100%; background: rgba(0,0,0,0.6); z-index: 100; align-items: center; justify-content: center; padding: 32px; }
        .sim-overlay.active { display: flex; }
        .sim-popup { background: white; border-radius: 24px; padding: 40px; max-width: 600px; width: 100%; text-align: center; animation: xrFadeIn 0.2s ease; }

        /* Follow-up Action (Scene 6 Style) */
        .check-group { display: flex; flex-direction: column; gap: 16px; text-align: left; margin-top: 24px; }
        .check-item { display: flex; align-items: center; gap: 16px; background: #f8fafc; padding: 16px; border-radius: 16px; border: 2px solid #e2e8f0; font-size: 22px; cursor: pointer; }
        .check-item:has(input:checked) { border-color: #2563eb; background: #eff6ff; }
        .check-item input { width: 28px; height: 28px; accent-color: #2563eb; flex-shrink: 0; }

        /* Slider Confidence */
        .slider-container { margin-top: 24px; text-align: center; }
        .slider-container input[type="range"] { width: 100%; height: 12px; -webkit-appearance: none; background: #cbd5e1; border-radius: 6px; outline: none; }
        .slider-container input[type="range"]::-webkit-slider-thumb { -webkit-appearance: none; width: 40px; height: 40px; background: #2563eb; border-radius: 50%; cursor: pointer; }
        .slider-value { font-size: 36px; font-weight: 800; color: #2563eb; margin-top: 12px; }

        /* Navigation Buttons (Dual layout) */
        .xr-nav-buttons { display: flex; gap: 20px; width: 100%; margin-top: 36px; }
        .xr-nav-buttons .xr-btn { flex: 1; }
    </style>
</head>
<body>
    <main class="xr-screen">
        <form id="consequenceWizard" method="POST" action="" style="width: 100%; display: flex; flex-direction: column; align-items: center;">
            
            <!-- Input Hidden untuk data Business Engine & Security -->
            <input type="hidden" name="consequence_status" value="<?= escapeOutput($consequenceData['status']) ?>">
            <input type="hidden" name="confidence_before" value="<?= $confidenceBefore ?>">
            <input type="hidden" name="situational_json" id="situational_json_input" value="[]">
            <input type="hidden" name="follow_up_json" id="follow_up_json_input" value="[]">
            <?= csrfField() ?>

            <!-- STEP 1: Review Keputusan -->
            <div class="xr-step active" data-step="1">
                <section class="xr-content">
                    <span class="xr-badge">Step 1 dari 8</span>
                    <h1 class="xr-heading">Meninjau Keputusan</h1>
                    <p class="xr-body">Sebelum memulai simulasi, ingat kembali keputusan yang Anda ambil pada kasus sebelumnya.</p>
                    
                    <div class="review-card">
                        <div class="review-row">
                            <span class="review-label">Kesimpulan Anda:</span>
                            <span class="review-val"><?= escapeOutput($decision['kesimpulan']) ?></span>
                        </div>
                        <div class="review-row">
                            <span class="review-label">Tindakan Dipilih:</span>
                            <span class="review-val"><?= escapeOutput($decision['tindakan']) ?></span>
                        </div>
                        <div class="review-row" style="margin-bottom:0;">
                            <span class="review-label">Keyakinan Awal:</span>
                            <span class="review-val"><?= $confidenceBefore ?> / 5</span>
                        </div>
                    </div>

                    <div class="xr-nav-buttons">
                        <button type="button" class="xr-btn xr-btn-primary next-step xr-btn-center">Mulai Simulasi</button>
                    </div>
                </section>
            </div>

             <!-- STEP 2: Eksekusi Aksi (Simulasi VR) -->
            <div class="xr-step" data-step="2">
                <section class="xr-content" style="text-align: center;">
                    <span class="xr-badge">Step 2 dari 8</span>
                    <h1 class="xr-heading">Melaksanakan Tindakan</h1>
                    <p class="xr-body">Tekan tombol di bawah ini untuk mensimulasikan aksi yang Anda pilih di dunia virtual.</p>
                    
                    <?php if($tindakan === 'melaporkan'): ?>
                        <button type="button" class="sim-action-btn" data-action-msg="Laporan Terkirim!">🚨 Laporkan ke Admin</button>
                    <?php elseif($tindakan === 'menghapus'): ?>
                        <button type="button" class="sim-action-btn" data-action-msg="Postingan Dihapus!">🗑️ Hapus Postingan</button>
                    <?php elseif($tindakan === 'tidak_menyebarkan'): ?>
                        <button type="button" class="sim-action-btn success-action" data-action-msg="Aksi Dipilih!">🛑 Tidak Menyebarkan</button>
                    <?php else: ?>
                        <button type="button" class="sim-action-btn success-action" data-action-msg="Teman Diberitahu!">💬 Mengingatkan Teman</button>
                    <?php endif; ?>
                </section>
            </div>

                        <!-- Pop-up Sukses Eksekusi Aksi -->
            <div class="sim-overlay" id="sim-popup">
                <div class="sim-popup">
                    <div style="font-size:48px; margin-bottom:16px;">✅</div>
                    <h2 class="xr-heading" style="font-size:28px;" id="sim-popup-text">Aksi Berhasil!</h2>
                    <p class="xr-body" style="margin-top:16px;">Mari kita lihat apa yang terjadi setelah keputusan Anda...</p>
                    <!-- HAPUS onclick disini, tambahkan ID -->
                    <button type="button" class="xr-btn xr-btn-primary" id="btn-close-popup">Lihat Konsekuensi</button>
                </div>
            </div>

            <!-- STEP 3: Mengamati Konsekuensi -->
            <div class="xr-step" data-step="3">
                <section class="xr-content">
                    <span class="xr-badge">Step 3 dari 8</span>
                    <h1 class="xr-heading">Konsekuensi dari Keputusan</h1>
                    
                    <div class="dashboard-card">
                        <div class="dash-icon"><?= $consequenceData['icon'] ?></div>
                        <div class="dash-status" style="color: <?= $isCorrect ? '#16a34a' : '#dc2626' ?>;">
                            <?= escapeOutput($consequenceData['status']) ?>
                        </div>
                        <div class="dash-desc"><?= escapeOutput($consequenceData['desc']) ?></div>
                        
                        <div class="dash-metrics">
                            <div class="metric-box">
                                <div class="metric-val"><?= $consequenceData['victims'] ?></div>
                                <div class="metric-label">Korban Terdampak</div>
                            </div>
                            <div class="metric-box">
                                <div class="metric-val"><?= $consequenceData['society'] ?></div>
                                <div class="metric-label">Status Masyarakat</div>
                            </div>
                        </div>
                    </div>

                    <div class="xr-nav-buttons">
                        <button type="button" class="xr-btn xr-btn-secondary prev-step">Sebelumnya</button>
                        <button type="button" class="xr-btn xr-btn-primary next-step">Selanjutnya</button>
                    </div>
                </section>
            </div>

            <!-- STEP 4: Pertanyaan Situasional 1 (Separated) -->
            <div class="xr-step" data-step="4" data-type="soal_situasional">
                <section class="xr-content">
                    <span class="xr-badge">Step 4 dari 8</span>
                    <h1 class="xr-heading">Pertanyaan Situasional</h1>
                    
                    <div class="xr-question">
                        <div class="xr-question-number">Pertanyaan 1 dari 2</div>
                        <div class="xr-question-text">Mengapa informasi seperti ini berbahaya bagi masyarakat?</div>

                        <label class="xr-option">
                            <input type="radio" name="q_situational_1" value="menyebarkan_kepanikan">
                            <span><strong>A.</strong> Menyebarkan kepanikan</span>
                        </label>
                        <label class="xr-option">
                            <input type="radio" name="q_situational_1" value="merugikan_finansial">
                            <span><strong>B.</strong> Merugikan secara finansial</span>
                        </label>
                        <label class="xr-option">
                            <input type="radio" name="q_situational_1" value="memanipulasi_fakta">
                            <span><strong>C.</strong> Memanipulasi fakta</span>
                        </label>
                        <label class="xr-option">
                            <input type="radio" name="q_situational_1" value="semua_benar">
                            <span><strong>D.</strong> Semua benar</span>
                        </label>
                    </div>

                    <div class="xr-nav-buttons">
                        <button type="button" class="xr-btn xr-btn-secondary prev-step">Sebelumnya</button>
                        <button type="button" class="xr-btn xr-btn-primary next-step">Selanjutnya</button>
                    </div>
                </section>
            </div>

            <!-- STEP 5: Pertanyaan Situasional 2 (Separated) -->
            <div class="xr-step" data-step="5" data-type="soal_situasional">
                <section class="xr-content">
                    <span class="xr-badge">Step 5 dari 8</span>
                    <h1 class="xr-heading">Pertanyaan Situasional</h1>
                    
                    <div class="xr-question">
                        <div class="xr-question-number">Pertanyaan 2 dari 2</div>
                        <div class="xr-question-text">Apa dampak utama dari tindakan yang Anda ambil?</div>

                        <label class="xr-option">
                            <input type="radio" name="q_situational_2" value="masyarakat_terlindungi">
                            <span><strong>A.</strong> Masyarakat terlindungi</span>
                        </label>
                        <label class="xr-option">
                            <input type="radio" name="q_situational_2" value="informasi_terhapus">
                            <span><strong>B.</strong> Informasi terhapus</span>
                        </label>
                        <label class="xr-option">
                            <input type="radio" name="q_situational_2" value="hoaks_menyebar">
                            <span><strong>C.</strong> Hoaks menyebar</span>
                        </label>
                        <label class="xr-option">
                            <input type="radio" name="q_situational_2" value="tidak_ada_dampak">
                            <span><strong>D.</strong> Tidak ada dampak signifikan</span>
                        </label>
                    </div>

                    <div class="xr-nav-buttons">
                        <button type="button" class="xr-btn xr-btn-secondary prev-step">Sebelumnya</button>
                        <button type="button" class="xr-btn xr-btn-primary next-step">Selanjutnya</button>
                    </div>
                </section>
            </div>

            <!-- STEP 6: Tindakan Lanjutan -->
            <div class="xr-step" data-step="6">
                <section class="xr-content">
                    <span class="xr-badge">Step 6 dari 8</span>
                    <h1 class="xr-heading">Tindakan Lanjutan</h1>
                    <p class="xr-body">Setelah melihat konsekuensi, apa langkah terbaik yang harus Anda lakukan selanjutnya? (Boleh lebih dari satu)</p>
                    
                    <div class="check-group">
                        <label class="check-item"><input type="checkbox" name="follow_up[]" value="edukasi_teman"> Edukasi Teman</label>
                        <label class="check-item"><input type="checkbox" name="follow_up[]" value="blokir_akun"> Blokir Akun Penyebar</label>
                        <label class="check-item"><input type="checkbox" name="follow_up[]" value="cek_fakta"> Cek Fakta di Portal Resmi</label>
                        <label class="check-item"><input type="checkbox" name="follow_up[]" value="abaikan"> Abaikan (Tidak ada aksi lanjutan)</label>
                    </div>

                    <div class="xr-nav-buttons">
                        <button type="button" class="xr-btn xr-btn-secondary prev-step">Sebelumnya</button>
                        <button type="button" class="xr-btn xr-btn-primary next-step">Selanjutnya</button>
                    </div>
                </section>
            </div>

            <!-- STEP 7: Self Monitoring (Confidence After) -->
            <div class="xr-step" data-step="7">
                <section class="xr-content">
                    <span class="xr-badge">Step 7 dari 8</span>
                    <h1 class="xr-heading">Evaluasi Keyakinan (Self Monitoring)</h1>
                    <p class="xr-body">Setelah melihat konsekuensi dari keputusan Anda, apakah Anda masih yakin bahwa tindakan Anda tepat?</p>
                    
                    <div style="background:#f8fafc; padding:24px; border-radius:16px; margin-bottom:24px; text-align:center;">
                        <span style="font-size:18px; color:#64748b;">Keyakinan Awal (Scene 6):</span>
                        <span style="font-size:32px; font-weight:800; color:#1e293b;"><?= $confidenceBefore ?> / 5</span>
                    </div>

                    <div class="slider-container">
                        <label style="font-size:22px; font-weight:700; display:block; margin-bottom:12px;">Keyakinan Anda SAAT INI:</label>
                        <input type="range" id="confidence_after_slider" name="confidence_after" min="1" max="5" value="<?= $confidenceBefore ?>" step="1">
                        <div class="slider-value" id="confidence_after_value"><?= $confidenceBefore ?> / 5</div>
                    </div>

                    <div class="xr-nav-buttons">
                        <button type="button" class="xr-btn xr-btn-secondary prev-step">Sebelumnya</button>
                        <button type="button" class="xr-btn xr-btn-primary next-step">Selanjutnya</button>
                    </div>
                </section>
            </div>

            <!-- STEP 8: Konfirmasi & Summary -->
            <div class="xr-step" data-step="8">
                <section class="xr-content">
                    <span class="xr-badge">Step 8 dari 8</span>
                    <h1 class="xr-heading">Ringkasan Simulasi</h1>
                    <p class="xr-body">Berikut adalah keseluruhan siklus keputusan dan pembelajaran Anda hari ini.</p>
                    
                    <div class="review-card">
                        <div class="review-row">
                            <span class="review-label">Keputusan Awal:</span>
                            <span class="review-val"><?= escapeOutput($decision['kesimpulan']) ?></span>
                        </div>
                        <div class="review-row">
                            <span class="review-label">Konsekuensi:</span>
                            <span class="review-val" style="color: <?= $isCorrect ? '#16a34a' : '#dc2626' ?>;">
                                <?= escapeOutput($consequenceData['status']) ?>
                            </span>
                        </div>
                        <div class="review-row">
                            <span class="review-label">Keyakinan Awal ➡ Akhir:</span>
                            <span class="review-val"><?= $confidenceBefore ?> ➡ <span id="summary_conf_after">?</span></span>
                        </div>
                    </div>

                    <button type="submit" class="xr-btn xr-btn-primary xr-btn-center" style="margin-top: 40px;">Konfirmasi & Selesai</button>
                </section>
            </div>

        </form>
    </main>

            <script>
    document.addEventListener('DOMContentLoaded', function() {
        const steps = document.querySelectorAll('.xr-step');
        if (steps.length === 0) return;
        let currentStep = 0;

        // Fungsi utama untuk sinkronisasi tampilan & tracker
        function updateView() {
            steps.forEach((step, index) => {
                step.classList.toggle('active', index === currentStep);
            });
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }

        document.querySelectorAll('.next-step').forEach(btn => {
            btn.addEventListener('click', () => {
                const currentStepEl = steps[currentStep];

                // Khusus Step 4 (Q1 Situational), validasi harus pilih Q1
                if (currentStepEl.dataset.step === "4") {
                    const q1 = document.querySelector('input[name="q_situational_1"]:checked');
                    if (!q1) {
                        alert('Jawab pertanyaan situasional 1 terlebih dahulu.');
                        return;
                    }
                }

                // Khusus Step 5 (Q2 Situational), validasi Q2 lalu PACK JSON Q1+Q2
                if (currentStepEl.dataset.step === "5") {
                    const q1 = document.querySelector('input[name="q_situational_1"]:checked');
                    const q2 = document.querySelector('input[name="q_situational_2"]:checked');
                    if (!q2) {
                        alert('Jawab pertanyaan situasional 2 terlebih dahulu.');
                        return;
                    }
                    document.getElementById('situational_json_input').value = JSON.stringify({q1: q1.value, q2: q2.value});
                }

                // Khusus Step 6 (Follow-up), validasi & pack JSON
                if (currentStepEl.dataset.step === "6") {
                    const actions = Array.from(document.querySelectorAll('input[name="follow_up[]"]:checked')).map(el => el.value);
                    if (actions.length === 0) {
                        alert('Pilih minimal 1 tindakan lanjutan.');
                        return;
                    }
                    document.getElementById('follow_up_json_input').value = JSON.stringify(actions);
                }

                // Khusus Step 7 (Confidence After), update summary di Step 8
                if (currentStepEl.dataset.step === "7") {
                    const confAfter = document.getElementById('confidence_after_slider').value;
                    document.getElementById('summary_conf_after').textContent = confAfter;
                }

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

        // Logic Slider Keyakinan After
        const sliderAfter = document.getElementById('confidence_after_slider');
        const outputAfter = document.getElementById('confidence_after_value');
        if (sliderAfter && outputAfter) {
            sliderAfter.addEventListener('input', function() {
                outputAfter.textContent = this.value + ' / 5';
            });
        }

        // =====================================================================
        // LOGIC SIMULASI EKSEKUSI AKSI (STEP 2) & POPUP - FIX SCOPE BUG
        // =====================================================================
        
        // 1. Bind tombol aksi di Step 2 (Baca pesan dari data-action-msg)
        document.querySelectorAll('.sim-action-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                const msg = this.dataset.actionMsg || 'Aksi Berhasil!';
                document.getElementById('sim-popup-text').innerText = msg;
                document.getElementById('sim-popup').classList.add('active');
            });
        });

        // 2. Bind tombol close popup (Lihat Konsekuensi)
        const btnClosePopup = document.getElementById('btn-close-popup');
        if (btnClosePopup) {
            btnClosePopup.addEventListener('click', function() {
                document.getElementById('sim-popup').classList.remove('active');
                
                // Sekarang currentStep dan updateView bisa diakses karena berada di scope yang sama!
                if (currentStep < steps.length - 1) {
                    currentStep++; // Update tracker
                    updateView();  // Update UI via central function
                }
            });
        }

    });
    </script>
    <?php $target_page_title = "Simulasi Konsekuensi"; require_once __DIR__ . '/../includes/splash.php'; ?>
</body>
</html>