<?php
/**
 * includes/splash.php
 * -----------------------------------------------------------------
 * Partial SPLASH SCREEN. Include sebelum tag </body> di setiap halaman
 * modul peserta untuk menampilkan nama halaman tujuan selama 5 detik
 * dengan animasi loading bar sebelum konten muncul.
 *
 * Semua CSS splash inline di sini (TIDAK bergantung pada xr-ui.css)
 * supaya tidak terpengaruh cache CSS lama (?v=3, ?v=6, dst) di
 * browser VR / Vuplex WebView.
 *
 * Cara pakai:
 *   // Sebelum </body>:
 *   $target_page_title = 'PRETEST'; // opsional: override nama di splash
 *   require_once __DIR__ . '/../includes/splash.php';
 *
 * Jika $target_page_title tidak di-set, nama diambil dari <title> halaman
 * (suffix " - APP_NAME" dibuang otomatis di sisi JS).
 * -----------------------------------------------------------------
 */
?>
<style>
    /* Splash: inline, full-viewport overlay, rata tengah */
    #splash-screen {
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        z-index: 9999;
        background: #f1f5f9;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: opacity 0.5s ease;
    }
    #splash-screen.splash-hidden {
        opacity: 0;
        pointer-events: none;
    }
    #splash-screen .splash-content {
        text-align: center;
        max-width: 720px;
        width: 100%;
    }
    #splash-screen .splash-title {
        font-size: 64px;
        font-weight: 800;
        color: #2563eb;
        margin: 0 0 32px;
        line-height: 1.2;
    }
    #splash-screen .loading-bar-container {
        width: 100%;
        max-width: 560px;
        height: 24px;
        background: #cbd5e1;
        border-radius: 999px;
        margin: 0 auto;
        overflow: hidden;
    }
    #splash-screen .loading-bar {
        height: 100%;
        width: 0%;
        background: linear-gradient(90deg, #2563eb, #1d4ed8);
        border-radius: 999px;
        transition: width 0.2s linear;
    }
</style>
<div id="splash-screen">
    <div class="splash-content">
        <h1 class="splash-title" id="splash-page-name"><?= isset($target_page_title) ? escapeOutput($target_page_title) : '' ?></h1>
        <div class="loading-bar-container">
            <div class="loading-bar" id="loading-bar"></div>
        </div>
    </div>
</div>

<script>
(function () {
    'use strict';

    var DURATION = 5000; // 5 detik
    var splash = document.getElementById('splash-screen');
    var bar = document.getElementById('loading-bar');
    if (!splash || !bar) {
        return;
    }

    // Nama halaman: pakai override PHP jika ada, kalau tidak ambil dari <title>.
    var nameEl = document.getElementById('splash-page-name');
    if (nameEl && nameEl.textContent.trim() === '') {
        nameEl.textContent = document.title.replace(/\s*-\s*<?= preg_quote(APP_NAME, '/') ?>\s*$/i, '').trim();
    }

    var start = null;

    function step(timestamp) {
        if (start === null) {
            start = timestamp;
        }
        var progress = Math.min((timestamp - start) / DURATION, 1);
        bar.style.width = (progress * 100) + '%';

        if (progress < 1) {
            requestAnimationFrame(step);
        } else {
            splash.classList.add('splash-hidden');
        }
    }

    requestAnimationFrame(step);
})();
</script>
