<?php
/**
 * peserta/scene4_orientasi.php
 * -----------------------------------------------------------------
 * Scene 4: Orientasi Kasus (Briefing).
 * Mahasiswa membaca berita kasus yang diambil secara random.
 * Tidak ada bukti virtual dari sistem (peserta mencari sendiri di Scene 5).
 * -----------------------------------------------------------------
 */
require_once __DIR__ . '/../includes/bootstrap.php';

 $peserta = requirePesertaSession();

// 1. Pastikan peserta sudah punya Rencana Belajar (SRL Plan)
 $srlPlan = getActiveSrlPlan((int) $peserta['id']);
if (!$srlPlan) {
    redirectTo(BASE_URL . '/peserta/srl_dashboard.php');
}

// 2. Ambil 1 berita kasus secara random dari tabel `berita`
 $berita = getRandomBeritaAktif();
if (!$berita) {
    $berita = [
        'id' => 0,
        'judul' => 'Tidak Ada Kasus',
        'isi' => 'Belum ada berita kasus yang dikonfigurasi oleh Admin untuk simulasi ini.',
        'status_kebenaran' => 'hoaks' // default fallback
    ];
}

// 3. Simpan ID berita dan Ground Truth (status_kebenaran) ke session
// Ini sangat penting agar sistem tahu jawaban benar/salah di Scene 6 nanti
 $_SESSION['current_berita_id'] = (int) $berita['id'];
 $_SESSION['current_berita_truth'] = $berita['status_kebenaran'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Orientasi Kasus - <?= escapeOutput(APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/xr-ui.css?v=6">
    <style>
        /* CSS untuk TTS */
        .tts-controls { display: flex; gap: 16px; justify-content: center; margin-bottom: 24px; }
        .btn-tts { background: #0ea5e9; color: white; border-radius: 50%; width: 64px; height: 64px; font-size: 28px; border: none; cursor: pointer; display: flex; align-items: center; justify-content: center; box-shadow: 0 4px 6px rgba(0,0,0,0.1); transition: transform 0.1s; }
        .btn-tts:active { transform: scale(0.95); }
        
        /* CSS untuk Modal Pop-up */
        .modal-overlay { display: none; position: fixed; top:0; left:0; width:100%; height:100%; background: rgba(0,0,0,0.7); z-index: 100; align-items: center; justify-content: center; padding: 32px; }
        .modal-overlay.active { display: flex; }
        .modal-content { background: white; border-radius: 24px; padding: 40px; max-width: 800px; width: 100%; max-height: 90vh; overflow-y: auto; position: relative; animation: xrFadeIn 0.2s ease; }

        /* CSS untuk Tombol Rata Tengah */
        .xr-btn-center { display: block; width: 100%; max-width: 540px; margin-left: auto; margin-right: auto; }
    </style>
</head>
<body>
    <main class="xr-screen">
        <section class="xr-content">
            <span class="xr-badge">Scene 4: Orientasi Kasus</span>
            <h1 class="xr-heading"><?= escapeOutput($berita['judul']) ?></h1>
            
            <!-- TTS Controls -->
            <div class="tts-controls">
                <button type="button" class="btn-tts" id="btn-play" title="Putar Suara">▶</button>
                <button type="button" class="btn-tts" id="btn-pause" title="Jeda" style="background: #64748b;">⏸</button>
            </div>

            <!-- Narasi Berita Kasus -->
            <div class="xr-body" id="case-text" style="text-align: left; background: #ffffff; padding: 32px; border-radius: 20px; box-shadow: 0 4px 12px rgba(0,0,0,0.05); margin-bottom: 32px;">
                <?= nl2br(escapeOutput($berita['isi'])) ?>
            </div>

            <!-- Tombol Lanjut ke Scene 5 -->
            <button type="button" class="xr-btn xr-btn-primary xr-btn-center" style="margin-top: 48px;" onclick="openInvestigationModal()">Saya Sudah Memahami Kasus</button>
        </section>
    </main>

        <!-- Modal Instruksi Investigasi (Jembatan Scene 5) -->
    <div class="modal-overlay" id="investigation-modal">
        <div class="modal-content" style="text-align: center;">
            <h2 class="xr-heading" style="font-size: 32px; margin-bottom: 16px;">🔍 Tahap Investigasi</h2>
            <p class="xr-body" style="margin-bottom: 32px;">
                Sebelum mengambil keputusan, carilah data dan bukti terkait kasus ini menggunakan panel browser atau lingkungan VR Anda. Verifikasi informasi yang Anda temukan!
            </p>
            <a href="<?= BASE_URL ?>/peserta/scene6_decision.php" class="xr-btn xr-btn-primary xr-btn-center">
                Saya Sudah Selesai Investigasi
            </a>
        </div>
    </div>

    <!-- Script TTS & Modal -->
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const caseTextElement = document.getElementById('case-text');
        const btnPlay = document.getElementById('btn-play');
        const btnPause = document.getElementById('btn-pause');
        
        const synth = window.speechSynthesis;
        let utterance = new SpeechSynthesisUtterance(caseTextElement.innerText);
        utterance.lang = 'id-ID'; 
        utterance.rate = 0.9;     
        
        btnPlay.addEventListener('click', () => {
            if (synth.speaking && synth.paused) {
                synth.resume();
            } else if (!synth.speaking) {
                synth.speak(utterance);
            }
        });

        btnPause.addEventListener('click', () => {
            if (synth.speaking && !synth.paused) {
                synth.pause();
            }
        });
    });

    // Logic Modal Investigasi
    function openInvestigationModal() {
        document.getElementById('investigation-modal').classList.add('active');
        
        // Jeda TTS jika sedang berjalan saat modal muncul
        if (window.speechSynthesis.speaking && !window.speechSynthesis.paused) {
            window.speechSynthesis.pause();
        }
    }
    </script>
    <?php $target_page_title = "Orientasi Kasus"; require_once __DIR__ . '/../includes/splash.php'; ?>
</body>
</html>