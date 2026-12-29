<?php
/**
 * peserta/kerjakan_tes.php
 * -----------------------------------------------------------------
 * Alur Scene 2 (Pretest): Splash -> Kasus -> Pop-up Cari Informasi ->
 * Soal (dengan timer maju untuk penilaian kecepatan).
 *
 * 1 kasus acak ditampilkan; soalnya mengikuti kasus itu (10 soal,
 * 2 per indikator Facione). Timer dimulai saat peserta klik
 * "Sudah mengumpulkan informasi, lanjut ke pretes" dan dikirim
 * sebagai durasi_detik saat submit.
 * -----------------------------------------------------------------
 */
require_once __DIR__ . '/../includes/bootstrap.php';

 $peserta = requirePesertaSession();

 $attemptId = (int) ($_GET['attempt_id'] ?? 0);
 $attempt = $attemptId > 0 ? getAttemptById($attemptId) : null;

if ($attempt === null || (int) $attempt['peserta_id'] !== (int) $peserta['id'] || $attempt['status'] !== TEST_BERJALAN) {
    setFlash('error', 'Sesi tes tidak valid atau sudah selesai.');
    redirectTo(BASE_URL . '/peserta/tes.php');
}

 $jenisTest = getJenisTestById((int) $attempt['jenis_test_id']);
 $kasus = getRandomKasusAktifByJenisTest((int) $attempt['jenis_test_id']);
 $daftarSoal = $kasus ? getSoalAktifByKasus((int) $kasus['id']) : [];
 $totalSoal = count($daftarSoal);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= escapeOutput($jenisTest['nama_jenis'] ?? 'Tes') ?> - <?= escapeOutput(APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/xr-ui.css?v=<?= filemtime(__DIR__ . '/../assets/css/xr-ui.css') ?>">
    <style>
        /* Timer maju */
        .xr-timer {
            position: fixed;
            top: 24px;
            right: 24px;
            z-index: 50;
            background: #2563eb;
            color: #ffffff;
            font-size: 28px;
            font-weight: 700;
            font-variant-numeric: tabular-nums;
            padding: 12px 24px;
            border-radius: 999px;
            display: none;
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.3);
        }
        .xr-timer.active { display: block; }

        /* Badge indikator soal */
        .xr-indicator {
            display: inline-block;
            background: #eff6ff;
            color: #2563eb;
            font-size: 20px;
            font-weight: 600;
            padding: 6px 18px;
            border-radius: 999px;
            margin-bottom: 14px;
        }
    </style>
</head>
<body>
    <main class="xr-screen">
        <?php if (empty($kasus) || empty($daftarSoal)): ?>
            <section class="xr-content">
                <p class="xr-body">Belum ada kasus &amp; soal aktif untuk tes ini. Hubungi Admin.</p>
            </section>
        <?php else: ?>
            <form id="tesForm" method="POST" action="<?= BASE_URL ?>/peserta/selesai_tes.php" style="width:100%; display:flex; flex-direction:column; gap:24px;">
                <?= csrfField() ?>
                <input type="hidden" name="attempt_id" value="<?= (int) $attempt['id'] ?>">
                <input type="hidden" name="durasi_detik" id="durasi_detik" value="0">

                <!-- STEP 1: BACA KASUS -->
                <div class="xr-step active" data-type="kasus">
                    <span class="xr-badge">Baca Kasus</span>
                    <h1 class="xr-heading"><?= escapeOutput($kasus['judul']) ?></h1>
                    <p class="xr-body" style="text-align: left; white-space: pre-line; margin-bottom: 36px; background: #e2e8f0; padding: 24px; border-radius: var(--xr-radius);"><?= escapeOutput($kasus['konten']) ?></p>

                    <button type="button" class="xr-btn xr-btn-primary xr-btn-center" id="btn-baca-selesai">Saya Sudah Membaca, Lanjut ke Pengumpulan Informasi</button>
                </div>

                <!-- POP-UP: CARI INFORMASI -->
                <div class="modal-overlay" id="info-modal" style="position: fixed; inset: 0; display: none; align-items: center; justify-content: center; background: rgba(0,0,0,0.7); z-index: 100;">
                    <div class="modal-content" style="background: #fff; border-radius: 24px; padding: 40px; max-width: 720px; width: 100%; text-align: center;">
                        <h2 class="xr-heading" style="font-size: 36px; margin-bottom: 16px;">🔍 Silahkan Cari Informasi di Browser Anda</h2>
                        <p class="xr-body" style="margin-bottom: 32px; font-size: 26px;">
                            Gunakan browser untuk mencari dan memverifikasi informasi terkait kasus ini sebelum menjawab soal.
                        </p>
                        <button type="button" class="xr-btn xr-btn-primary xr-btn-center" id="btn-mulai-soal">Sudah Mengumpulkan Informasi, Lanjut ke Pretes</button>
                    </div>
                </div>

                <!-- STEP SOAL (timer mulai setelah klik #btn-mulai-soal) -->
                <?php foreach ($daftarSoal as $index => $soal): ?>
                    <div class="xr-step" data-type="soal">
                        <div class="xr-question">
                            <span class="xr-indicator"><?= escapeOutput($soal['indikator']) ?></span>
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

            <div class="xr-timer" id="xr-timer">00:00</div>
        <?php endif; ?>
    </main>

    <script>
    document.addEventListener('DOMContentLoaded', function () {
        var steps = document.querySelectorAll('.xr-step');
        if (steps.length === 0) return;

        var currentStep = 0;
        var timerEl = document.getElementById('xr-timer');
        var durasiEl = document.getElementById('durasi_detik');
        var timerStart = null;
        var timerInterval = null;

        function updateView() {
            steps.forEach(function (step, index) {
                step.classList.toggle('active', index === currentStep);
            });
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }

        function startTimer() {
            if (timerInterval) return;
            timerEl.classList.add('active');
            timerStart = Date.now();
            timerInterval = setInterval(function () {
                var detik = Math.floor((Date.now() - timerStart) / 1000);
                var mm = String(Math.floor(detik / 60)).padStart(2, '0');
                var ss = String(detik % 60).padStart(2, '0');
                timerEl.textContent = mm + ':' + ss;
                durasiEl.value = detik;
            }, 1000);
        }

        // Baca kasus selesai -> buka pop-up cari informasi
        document.getElementById('btn-baca-selesai').addEventListener('click', function () {
            document.getElementById('info-modal').style.display = 'flex';
        });

        // Klik pop-up -> tutup modal, mulai timer, masuk step soal pertama
        document.getElementById('btn-mulai-soal').addEventListener('click', function () {
            document.getElementById('info-modal').style.display = 'none';
            startTimer();
            currentStep = 0; // step pertama bertipe 'soal'
            // Lewati step kasus (index 0) jika masih aktif
            if (steps[0].dataset.type === 'kasus') {
                currentStep = 1;
            }
            updateView();
        });

        // Tombol Next (validasi pilihan)
        document.querySelectorAll('.xr-btn-next-step').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var currentStepEl = steps[currentStep];
                if (currentStepEl.dataset.type === 'soal') {
                    var selected = currentStepEl.querySelector('input[type="radio"]:checked');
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
        document.querySelectorAll('.xr-btn-prev-step').forEach(function (btn) {
            btn.addEventListener('click', function () {
                if (currentStep > 0) {
                    currentStep--;
                    updateView();
                }
            });
        });

        updateView();
    });
    </script>

    <?php $target_page_title = strtoupper($jenisTest['nama_jenis'] ?? 'Tes'); require_once __DIR__ . '/../includes/splash.php'; ?>
</body>
</html>
