/**
 * assets/js/peserta.js
 * -----------------------------------------------------------------
 * Modul JS sisi peserta. Disiapkan sebagai namespace tunggal
 * `window.Peserta` supaya fungsi-fungsi penting (narasi TTS, popup
 * investigasi, navigasi scene) mudah dipanggil dari Unity via
 * Vuplex WebView pada tahap TTS & Integrasi Vuplex nanti, tanpa
 * perlu mengekspos banyak fungsi global secara terpisah.
 * -----------------------------------------------------------------
 */
window.Peserta = window.Peserta || {};

(function (Peserta) {
    'use strict';

    // Placeholder namespace. Fungsi seperti playNarration(), stopNarration(),
    // openInvestigation(), closePopup(), goNextScene() akan ditambahkan
    // di sini pada tahap Text-to-Speech & Integrasi Vuplex.

    Peserta.init = function () {
        // Titik masuk inisialisasi tiap halaman peserta jika diperlukan nanti.
    };

    document.addEventListener('DOMContentLoaded', Peserta.init);
})(window.Peserta);
