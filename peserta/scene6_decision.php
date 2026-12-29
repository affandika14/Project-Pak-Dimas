<?php
/**
 * peserta/scene6_decision.php
 * -----------------------------------------------------------------
 * Scene 6: Analysis & Decision Engine.
 * Mahasiswa memutuskan status berita, alasan, tindakan, dan tingkat keyakinan.
 * 
 * FIXES APPLIED:
 * 1. Hapus HTML5 'required' di hidden step (penyebab tombol submit tidak bisa diklik).
 * 2. Validasi dipindah ke Javascript saat klik Next.
 * 3. Redirect POST dikembalikan ke scene7_consequence.php (penyebab looping).
 * 4. Tombol submit di-disable saat diklik (cegah double submit loop).
 * 5. Ditambahkan CSRF Token validation.
 * -----------------------------------------------------------------
 */
require_once __DIR__ . '/../includes/bootstrap.php';

 $peserta = requirePesertaSession();

// Pastikan peserta sudah melewati Scene 4 dan punya Ground Truth di session
if (!isset($_SESSION['current_berita_id']) || !isset($_SESSION['current_berita_truth'])) {
    redirectTo(BASE_URL . '/peserta/scene4_orientasi.php');
}

 $beritaId = (int) $_SESSION['current_berita_id'];
 $groundTruth = $_SESSION['current_berita_truth'];

// Handle Submit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validasi CSRF Token
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        die('Invalid CSRF Token!'); 
    }

    $kesimpulan = cleanInput($_POST['kesimpulan'] ?? '');
    $alasanJson = $_POST['alasan_json'] ?? '[]'; 
    $tindakan = cleanInput($_POST['tindakan'] ?? '');
    $keyakinan = (int) ($_POST['keyakinan'] ?? 3);

    // Jika data kosong (bypass JS), kembali ke step 1
    if (empty($kesimpulan) || empty($tindakan)) {
        redirectTo(BASE_URL . '/peserta/scene6_decision.php');
    }

    // FIX: Hapus (bool). Buat ini murni integer 1 atau 0 agar DB MariaDB menerima.
    $isCorrect = ($kesimpulan === $groundTruth) ? 1 : 0;
    
    // FIX JSON: Jika JS kirim string kosong, paksa jadi array valid '[]'
    if ($alasanJson === '') { $alasanJson = '[]'; }

    // Simpan ke DB
    $saveId = saveScene6Decision((int) $peserta['id'], $beritaId, $kesimpulan, $isCorrect, $alasanJson, $tindakan, $keyakinan);

    // FIX LOOP: Jika DB gagal menyimpan (return 0), JANGAN redirect ke Scene 7!
    if ($saveId === 0) {
        die("Gagal menyimpan keputusan ke database. Silakan cek log error PHP atau refresh halaman.");
    }

    // Simpan hasil ke session (sebagai backup data UI)
    $_SESSION['scene6_result'] = [
        'kesimpulan' => $kesimpulan,
        'is_correct' => $isCorrect
    ];

    session_write_close();

    // Redirect langsung ke Scene 7
    redirectTo(BASE_URL . '/peserta/scene7_consequence.php');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Keputusan Investigasi - <?= escapeOutput(APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/xr-ui.css?v=7">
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
    </style>
</head>
<body>
    <main class="xr-screen">
        <form id="decisionWizard" method="POST" action="" style="width: 100%; display: flex; flex-direction: column; align-items: center;">
            
            <!-- CSRF Token Field -->
            <?= csrfField() ?>

            <!-- STEP 1: Kesimpulan (Inference) -->
            <div class="xr-step active" data-step="1">
                <section class="xr-content">
                    <span class="xr-badge">Step 1 dari 4</span>
                    <h1 class="xr-heading">Apa Kesimpulanmu?</h1>
                    <p class="xr-body">Berdasarkan investigasi yang kamu lakukan, apakah berita/kasus ini termasuk ke dalam kategori mana?</p>
                    
                    <div class="check-group">
                        <!-- Hapus atribut required, validasi dipindah ke JS -->
                        <label class="check-item"><input type="radio" name="kesimpulan" value="hoaks"> Hoaks</label>
                        <label class="check-item"><input type="radio" name="kesimpulan" value="phishing"> Phishing</label>
                        <label class="check-item"><input type="radio" name="kesimpulan" value="kebocoran_data"> Kebocoran Data</label>
                        <label class="check-item"><input type="radio" name="kesimpulan" value="valid"> Valid (Berita Asli)</label>
                    </div>

                    <div style="display: flex; gap: 20px; width: 100%; margin-top: 36px;">
                        <button type="button" class="xr-btn xr-btn-primary next-step" style="flex:1;">Selanjutnya</button>
                    </div>
                </section>
            </div>

            <!-- STEP 2: Alasan (Explanation) -->
            <div class="xr-step" data-step="2">
                <section class="xr-content">
                    <span class="xr-badge">Step 2 dari 4</span>
                    <h1 class="xr-heading">Apa Alasanmu?</h1>
                    <p class="xr-body">Pilih alasan yang mendukung kesimpulanmu (boleh lebih dari satu).</p>
                    
                    <div class="check-group" id="reason-group">
                        <label class="check-item"><input type="checkbox" name="alasan[]" value="tidak_ada_sumber_resmi"> Tidak ada sumber resmi</label>
                        <label class="check-item"><input type="checkbox" name="alasan[]" value="link_mencurigakan"> Link/Domain mencurigakan</label>
                        <label class="check-item"><input type="checkbox" name="alasan[]" value="meminta_data_pribadi"> Meminta data pribadi</label>
                        <label class="check-item"><input type="checkbox" name="alasan[]" value="bahasa_promosi"> Bahasa promosi berlebihan</label>
                        <label class="check-item"><input type="checkbox" name="alasan[]" value="fakta_tidak_sesuai"> Fakta tidak sesuai realita</label>
                    </div>

                    <input type="hidden" name="alasan_json" id="alasan_json_input" value="[]">

                    <div style="display: flex; gap: 20px; width: 100%; margin-top: 36px;">
                        <button type="button" class="xr-btn xr-btn-secondary prev-step" style="flex:1;">Kembali</button>
                        <button type="button" class="xr-btn xr-btn-primary next-step" style="flex:2;">Selanjutnya</button>
                    </div>
                </section>
            </div>

            <!-- STEP 3: Tindakan (Action) -->
            <div class="xr-step" data-step="3">
                <section class="xr-content">
                    <span class="xr-badge">Step 3 dari 4</span>
                    <h1 class="xr-heading">Tindakan Apa yang Kamu Ambil?</h1>
                    <p class="xr-body">Jika informasi ini muncul di timeline-mu, apa yang akan kamu lakukan?</p>
                    
                    <div class="check-group">
                        <!-- Hapus atribut required, validasi dipindah ke JS -->
                        <label class="check-item"><input type="radio" name="tindakan" value="melaporkan"> Melaporkan ke admin</label>
                        <label class="check-item"><input type="radio" name="tindakan" value="menghapus"> Menghapus dari beranda</label>
                        <label class="check-item"><input type="radio" name="tindakan" value="tidak_menyebarkan"> Tidak menyebarkan</label>
                        <label class="check-item"><input type="radio" name="tindakan" value="mengingatkan"> Mengingatkan teman</label>
                    </div>

                    <div style="display: flex; gap: 20px; width: 100%; margin-top: 36px;">
                        <button type="button" class="xr-btn xr-btn-secondary prev-step" style="flex:1;">Kembali</button>
                        <button type="button" class="xr-btn xr-btn-primary next-step" style="flex:2;">Selanjutnya</button>
                    </div>
                </section>
            </div>

            <!-- STEP 4: Self Monitoring (Confidence) -->
            <div class="xr-step" data-step="4">
                <section class="xr-content">
                    <span class="xr-badge">Step 4 dari 4</span>
                    <h1 class="xr-heading">Seberapa Yakin Kamu?</h1>
                    <p class="xr-body">Geser slider di bawah ini untuk menunjukkan tingkat keyakinanmu terhadap keputusan di atas.</p>
                    
                    <div class="slider-container">
                        <input type="range" id="confidence_slider" name="keyakinan" min="1" max="5" value="3" step="1">
                        <div class="slider-value" id="confidence_value">3 / 5</div>
                    </div>

                    <button type="submit" id="btn-submit-decision" class="xr-btn xr-btn-primary xr-btn-center" style="margin-top: 40px;">Konfirmasi Keputusan</button>
                </section>
            </div>

        </form>
    </main>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const steps = document.querySelectorAll('.xr-step');
        const form = document.getElementById('decisionWizard');
        if (steps.length === 0 || !form) return;
        let currentStep = 0;

        function updateView() {
            steps.forEach((step, index) => {
                step.classList.toggle('active', index === currentStep);
            });
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }

        document.querySelectorAll('.next-step').forEach(btn => {
            btn.addEventListener('click', () => {
                // VALIDASI JS SEBELUM MAJU KE STEP SELANJUTNYA
                // Ini menutup bug "tombol submit tidak bisa diklik" akibat HTML5 required di hidden step
                
                // Step 1: Kesimpulan
                if (currentStep === 0) {
                    const kesimpulan = document.querySelector('input[name="kesimpulan"]:checked');
                    if (!kesimpulan) {
                        alert('Pilih satu kesimpulan terlebih dahulu!');
                        return;
                    }
                }

                // Step 2: Alasan
                if (currentStep === 1) {
                    const selectedReasons = Array.from(document.querySelectorAll('input[name="alasan[]"]:checked')).map(el => el.value);
                    if (selectedReasons.length === 0) {
                        alert('Pilih minimal 1 alasan!');
                        return;
                    }
                    document.getElementById('alasan_json_input').value = JSON.stringify(selectedReasons);
                }

                // Step 3: Tindakan
                if (currentStep === 2) {
                    const tindakan = document.querySelector('input[name="tindakan"]:checked');
                    if (!tindakan) {
                        alert('Pilih satu tindakan terlebih dahulu!');
                        return;
                    }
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

        // Logic Slider Keyakinan
        const slider = document.getElementById('confidence_slider');
        const output = document.getElementById('confidence_value');
        slider.addEventListener('input', function() {
            output.textContent = this.value + ' / 5';
        });

        // FIX BUG LOOP: Disable submit button saat diklik untuk cegah double submit / looping refresh
        form.addEventListener('submit', function() {
            const submitBtn = document.getElementById('btn-submit-decision');
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.innerText = 'Menyimpan Keputusan...';
                submitBtn.style.opacity = '0.7';
                submitBtn.style.cursor = 'not-allowed';
            }
        });
    });
    </script>
    <?php $target_page_title = "Keputusan Investigasi"; require_once __DIR__ . '/../includes/splash.php'; ?>
</body>
</html>