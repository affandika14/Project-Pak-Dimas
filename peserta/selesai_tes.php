<?php
/**
 * peserta/selesai_tes.php
 * -----------------------------------------------------------------
 * Diproses saat siswa klik "Selesai" di halaman kerjakan_tes.php.
 * Menghitung nilai otomatis (benar = +bobot, salah = 0), menyimpan
 * seluruh jawaban, lalu menutup attempt (status -> 'selesai').
 * -----------------------------------------------------------------
 */
require_once __DIR__ . '/../includes/bootstrap.php';

$peserta = requirePesertaSession();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirectTo(BASE_URL . '/peserta/tes.php');
}

if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
    setFlash('error', 'Sesi form tidak valid. Silakan coba lagi.');
    redirectTo(BASE_URL . '/peserta/tes.php');
}

$attemptId = (int) ($_POST['attempt_id'] ?? 0);
$attempt = $attemptId > 0 ? getAttemptById($attemptId) : null;

// Guard ketat: attempt harus milik peserta ini & masih berjalan.
if ($attempt === null || (int) $attempt['peserta_id'] !== (int) $peserta['id'] || $attempt['status'] !== TEST_BERJALAN) {
    setFlash('error', 'Sesi tes tidak valid atau sudah selesai sebelumnya.');
    redirectTo(BASE_URL . '/peserta/tes.php');
}

// $_POST['jawaban'] berbentuk [soal_id => 'A'|'B'|'C'|'D']
$jawabanMentah = $_POST['jawaban'] ?? [];
$jawabanBersih = [];
foreach ($jawabanMentah as $soalId => $pilihan) {
    if (in_array($pilihan, ['A', 'B', 'C', 'D'], true)) {
        $jawabanBersih[(int) $soalId] = $pilihan;
    }
}

// Waktu pengerjaan (detik) dari timer maju di kerjakan_tes.php
$durasiDetik = isset($_POST['durasi_detik']) ? max(0, (int) $_POST['durasi_detik']) : null;

saveJawabanAndFinish($attemptId, (int) $attempt['jenis_test_id'], $jawabanBersih, $durasiDetik);

redirectTo(BASE_URL . '/peserta/hasil_tes.php?attempt_id=' . $attemptId);