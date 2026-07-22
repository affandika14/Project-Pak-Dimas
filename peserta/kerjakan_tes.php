<?php
/**
 * peserta/kerjakan_tes.php
 * -----------------------------------------------------------------
 * Alur baru Scene 2: Petunjuk -> Simulasi Kasus VR -> Soal
 ----------------------------------------------------------------- */
require_once __DIR__ . '/../includes/bootstrap.php';

 $peserta = requirePesertaSession();

 $attemptId = (int) ($_GET['attempt_id'] ?? 0);
 $attempt = $attemptId > 0 ? getAttemptById($attemptId) : null;

if ($attempt === null || (int) $attempt['peserta_id'] !== (int) $peserta['id'] || $attempt['status'] !== TEST_BERJALAN) {
    setFlash('error', 'Sesi tes tidak valid atau sudah selesai.');
    redirectTo(BASE_URL . '/peserta/tes.php');
}

 $jenisTest = getJenisTestById((int) $attempt['jenis_test_id']);
 $daftarSoal = getSoalAktifByJenisTest((int) $attempt['jenis_test_id']);
 $totalSoal = count($daftarSoal);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= escapeOutput($jenisTest['nama_jenis'] ?? 'Tes') ?> - <?= escapeOutput(APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/xr-ui.css?v=<?= filemtime(__DIR__ . '/../assets/css/xr-ui.css') ?>">
</head>
<body>
    <main class="xr-screen">
        <?php if (empty($daftarSoal)): ?>
            <section class="xr-content">
                <p class="xr-body">Belum ada soal aktif untuk tes ini. Hubungi Admin.</p>
            </section>
        <?php else: ?>
            <form id="tesForm" method="POST" action="<?= BASE_URL ?>/peserta/selesai_tes.php" style="width:100%; display:flex; flex-direction:column; gap:24px;">
                <?= csrfField() ?>
                <input type="hidden" name="attempt_id" value="<?= (int) $attempt['id'] ?>">

                <!-- STEP 0: PETUNJUK PRETEST -->
                <div class="xr-step active" data-type="instruksi">
                    <span class="xr-badge">Persiapan</span>
                    <h1 class="xr-heading">Petunjuk Pengerjaan</h1>
                    <div class="xr-body" style="text-align: left; margin-bottom: 32px;">
                        <p>1. Bacalah kasus simulasi literasi digital dengan saksama.</p>
                        <p>2. Jawablah seluruh soal berdasarkan kasus tersebut.</p>
                        <p>3. Pilih satu jawaban yang paling tepat pada tiap soal.</p>
                        <p>4. Klik "Selesai" setelah semua soal dijawakn.</p>
                    </div>
                    <button type="button" class="xr-btn xr-btn-primary xr-btn-next-step xr-btn-center">Mulai Membaca Kasus</button>
                </div>

                <!-- STEP DYNAMIS: KASUS & SOAL -->
                <?php 
                $shownCases = []; // Track kasus mana yang sudah ditampilkan
                ?>
                
                <?php foreach ($daftarSoal as $index => $soal): ?>
                    
                    <!-- Jika soal ini punya kasus dan belum pernah ditampilkan, buat step kasus duluan -->
                    <?php if (!empty($soal['kasus_id']) && !isset($shownCases[$soal['kasus_id']])): ?>
                    <div class="xr-step" data-type="kasus">
                        <span class="xr-badge">Simulasi Kasus</span>
                        <h1 class="xr-heading"><?= escapeOutput($soal['kasus_judul']) ?></h1>
                        <p class="xr-body" style="text-align: left; white-space: pre-line; margin-bottom: 36px; background: #e2e8f0; padding: 24px; border-radius: var(--xr-radius);"><?= escapeOutput($soal['kasus_konten']) ?></p>
                        
                        <button type="button" class="xr-btn xr-btn-primary xr-btn-next-step xr-btn-center">Saya Sudah Membaca, Lanjut ke Soal</button>
                    </div>
                    <?php $shownCases[$soal['kasus_id']] = true; ?>
                    <?php endif; ?>

                    <!-- Step Soal -->
                    <div class="xr-step" data-type="soal">
                        <div class="xr-question">
                            <div class="xr-question-number">Soal <?= $index + 1 ?> dari <?= $totalSoal ?></div>
                            <div class="xr-question-text"><?= escapeOutput($soal['pertanyaan']) ?></div>

                            <?php foreach (['A' => 'pilihan_a', 'B' => 'pilihan_b', 'C' => 'pilihan_c', 'D' => 'pilihan_d'] as $kode => $field): ?>
                            <label class="xr-option">
                                <input type="radio" name="jawaban[<?= (int) $soal['id'] ?>]" value="<?= $kode ?>">
                                <span><strong><?= $kode ?>.</strong> <?= escapeOutput($soal[$field]) ?></span>
                            </label>
                            <?php endforeach; ?>
                        </div>

                        <div class="xr-nav-buttons">
                            <button type="button" class="xr-btn xr-btn-secondary xr-btn-prev-step">Sebelumnya</button>
                            
                            <?php if ($index < $totalSoal - 1): ?>
                                <button type="button" class="xr-btn xr-btn-primary xr-btn-next-step">Selanjutnya</button>
                            <?php else: ?>
                                <button type="submit" class="xr-btn xr-btn-primary">Selesai & Kirim</button>
                            <?php endif; ?>
                        </div>
                    </div>

                <?php endforeach; ?>
            </form>
        <?php endif; ?>
    </main>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const steps = document.querySelectorAll('.xr-step');
        if (steps.length === 0) return;

        let currentStep = 0;

        function updateView() {
            steps.forEach((step, index) => {
                if (index === currentStep) {
                    step.classList.add('active');
                } else {
                    step.classList.remove('active');
                }
            });
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }

        // Tombol Next
        document.querySelectorAll('.xr-btn-next-step').forEach(btn => {
            btn.addEventListener('click', function() {
                const currentStepEl = steps[currentStep];
                
                // Jika step sekarang adalah soal, validasi dulu
                if (currentStepEl.dataset.type === 'soal') {
                    const selected = currentStepEl.querySelector('input[type="radio"]:checked');
                    if (!selected) {
                        alert('Pilih jawaban terlebih dahulu sebelum lanjut.');
                        return;
                    }
                }

                if (currentStep < steps.length - 1) {
                    currentStep++;
                    updateView();
                }
            });
        });

        // Tombol Prev
        document.querySelectorAll('.xr-btn-prev-step').forEach(btn => {
            btn.addEventListener('click', function() {
                if (currentStep > 0) {
                    currentStep--;
                    updateView();
                }
            });
        });

        updateView();
    });
    </script>
</body>
</html>