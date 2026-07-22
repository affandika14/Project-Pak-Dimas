<?php
/**
 * peserta/mulai_tes.php
 * -----------------------------------------------------------------
 * Dipanggil saat siswa klik tombol "Mulai" pada Daftar Tes.
 * Membuat attempt baru di hasil_test (atau melanjutkan attempt yang
 * masih berjalan bila ada), lalu redirect ke halaman pengerjaan soal.
 * -----------------------------------------------------------------
 */
require_once __DIR__ . '/../includes/bootstrap.php';

$peserta = requirePesertaSession();

$jenisTestId = (int) ($_GET['jenis_test_id'] ?? 0);
$jenisTest = $jenisTestId > 0 ? getJenisTestById($jenisTestId) : null;

if ($jenisTest === null) {
    setFlash('error', 'Jenis tes tidak ditemukan atau sudah tidak aktif.');
    redirectTo(BASE_URL . '/peserta/tes.php');
}

$attemptId = startOrResumeAttempt((int) $peserta['id'], $jenisTestId);

redirectTo(BASE_URL . '/peserta/kerjakan_tes.php?attempt_id=' . $attemptId);