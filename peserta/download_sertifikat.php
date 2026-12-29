<?php
/**
 * peserta/download_sertifikat.php
 * -----------------------------------------------------------------
 * Endpoint PUBLIK (tanpa session peserta) yang diakses via QR Code
 * pada sertifikat. Mengubah gambar sertifikat yang sudah tersimpan
 * menjadi PDF, lalu langsung memaksa browser mengunduhnya.
 *
 * Otentikasi memakai token acak (bukan ID sequential) di ?token=,
 * supaya URL sertifikat peserta lain tidak bisa ditebak (anti-IDOR).
 * -----------------------------------------------------------------
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/fpdf/fpdf.php';

$token = $_GET['token'] ?? '';

if ($token === '') {
    http_response_code(400);
    die('Token tidak valid.');
}

$closure = getClosureByToken($token);

if ($closure === null || empty($closure['certificate_image_path']) || !file_exists($closure['certificate_image_path'])) {
    http_response_code(404);
    die('Sertifikat tidak ditemukan.');
}

$imagePath = $closure['certificate_image_path'];
$namaFile = 'Sertifikat-' . preg_replace('/[^A-Za-z0-9_-]/', '_', $closure['nim']) . '.pdf';

// Landscape A4 (rasio 297:210 sangat dekat dengan rasio template 1492:1054)
$pdf = new FPDF('L', 'mm', 'A4');
$pdf->SetAutoPageBreak(false);
$pdf->AddPage();
$pdf->Image($imagePath, 0, 0, 297, 210);
$pdf->Output('D', $namaFile);