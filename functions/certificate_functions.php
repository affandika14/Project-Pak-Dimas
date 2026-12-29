<?php
/**
 * functions/certificate_functions.php
 * -----------------------------------------------------------------
 * Generate sertifikat sebagai GAMBAR (GD Library, bawaan PHP) di atas
 * template assets/images/sertifikat_template.png, lalu simpan info
 * nomor/token/path ke scene11_closure. Endpoint download PDF terpisah
 * di peserta/download_sertifikat.php memakai FPDF untuk membungkus
 * gambar ini jadi file PDF yang otomatis ke-download saat QR dipindai.
 *
 * KOORDINAT di bawah diukur langsung dari template asli 1492x1054 px
 * (analisis piksel), bukan kira-kira.
 * -----------------------------------------------------------------
 */

/**
 * Nomor sertifikat: CERT/VR-LD/{tahun}/{id 6 digit}.
 */
function generateCertificateNumber(int $closureId): string
{
    return 'CERT/VR-LD/' . date('Y') . '/' . str_pad((string) $closureId, 6, '0', STR_PAD_LEFT);
}

/**
 * Token acak (bukan ID sequential) untuk URL publik sertifikat —
 * mencegah orang menebak-nebak URL sertifikat peserta lain (IDOR).
 */
function generateCertificateToken(): string
{
    return bin2hex(random_bytes(24)); // 48 karakter hex
}

/**
 * Menyimpan nomor/token/path sertifikat ke scene11_closure.
 */
function saveCertificateInfo(int $closureId, string $certNumber, string $certToken, string $imagePath): bool
{
    $conn = getConnection();
    $stmt = mysqli_prepare($conn, "UPDATE scene11_closure SET certificate_number = ?, certificate_token = ?, certificate_image_path = ? WHERE id = ?");
    mysqli_stmt_bind_param($stmt, 'sssi', $certNumber, $certToken, $imagePath, $closureId);
    $success = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    return $success;
}

/**
 * Mencari data sertifikat + data peserta terkait berdasarkan token publik.
 * Dipakai endpoint download PDF (diakses TANPA session peserta, mis. via
 * scan QR dari perangkat lain).
 */
function getClosureByToken(string $token): ?array
{
    $conn = getConnection();
    $stmt = mysqli_prepare($conn, "
        SELECT sc.*, p.nama_lengkap, p.nim
        FROM scene11_closure sc
        JOIN peserta p ON p.id = sc.peserta_id
        WHERE sc.certificate_token = ?
        LIMIT 1
    ");
    mysqli_stmt_bind_param($stmt, 's', $token);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    return $row ?: null;
}

/**
 * Total nilai SEMUA attempt tes (semua jenis_test, semua percobaan)
 * yang sudah selesai milik 1 peserta. Dipakai sebagai "Final Score"
 * di sertifikat sesuai permintaan ("jumlah semua nilai").
 */
function getTotalNilaiSemuaTes(int $pesertaId): float
{
    $conn = getConnection();
    $stmt = mysqli_prepare($conn, "SELECT COALESCE(SUM(nilai), 0) AS total FROM hasil_test WHERE peserta_id = ? AND status = 'selesai'");
    mysqli_stmt_bind_param($stmt, 'i', $pesertaId);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    return (float) ($row['total'] ?? 0);
}

/**
 * Memetakan kategori N-Gain (Tinggi/Sedang/Rendah) ke:
 *   [0] label badge medali (EXPERT/INTERMEDIATE/BEGINNER)
 *   [1] label "Critical Thinking" (High/Medium/Low)
 */
function mapNGainToLevel(string $nGainCategory): array
{
    switch ($nGainCategory) {
        case 'Tinggi':
            return ['EXPERT', 'High'];
        case 'Sedang':
            return ['INTERMEDIATE', 'Medium'];
        default:
            return ['BEGINNER', 'Low'];
    }
}

/**
 * Generate gambar sertifikat final: load template, tulis data dinamis
 * langsung di atas template tanpa background putih, tempel QR code, simpan PNG.
 *
 * $data wajib berisi: nama_lengkap, nim, final_score, posttest_score,
 * n_gain, level_label, critical_thinking_label, badges (array),
 * certificate_number, completion_date, qr_target_url, token.
 *
 * Mengembalikan path absolut file PNG yang tersimpan, atau '' jika gagal.
 */
function generateCertificateImage(array $data): string
{
    if (!file_exists(CERT_TEMPLATE_PATH)) {
        error_log('Certificate template tidak ditemukan: ' . CERT_TEMPLATE_PATH);
        return '';
    }

    $im = imagecreatefrompng(CERT_TEMPLATE_PATH);

    $white = imagecolorallocate($im, 255, 255, 255); // Hanya dipakai untuk background QR
    $navy  = imagecolorallocate($im, 0, 44, 109);
    $dark  = imagecolorallocate($im, 34, 34, 34);

    $fontSerifBold = CERT_FONT_SERIF_BOLD;
    $fontSansBold  = CERT_FONT_SANS_BOLD;
    $fontSansReg   = CERT_FONT_SANS_REGULAR;

    // Helper lokal: tulis teks center-horizontal dalam rentang x tertentu
    $drawCentered = function ($im, $font, $size, $color, $xStart, $xEnd, $baselineY, $text) {
        $bbox = imagettfbbox($size, 0, $font, $text);
        $textWidth = $bbox[2] - $bbox[0];
        $x = $xStart + (($xEnd - $xStart) - $textWidth) / 2;
        imagettftext($im, $size, 0, (int) $x, $baselineY, $color, $font, $text);
    };

    // 1. Nama Mahasiswa (ditulis langsung tanpa background putih)
    $drawCentered($im, $fontSerifBold, 34, $navy, 373, 1122, 397, mb_strtoupper($data['nama_lengkap']));

    // 2. NIM (ditulis langsung tanpa background putih)
    imagettftext($im, 20, 0, 760, 440, $navy, $fontSansBold, $data['nim']);

    // 3. Kotak kiri "Learning Achievement" - value tiap baris (tanpa background putih)
    $rows = [
        610 => number_format($data['final_score'], 2),
        648 => number_format($data['posttest_score'], 2),
        686 => number_format($data['n_gain'], 2),
        724 => $data['critical_thinking_label'],
        764 => $data['level_label'],
    ];
    foreach ($rows as $y => $text) {
        imagettftext($im, 16, 0, 445, $y + 6, $dark, $fontSansReg, $text);
    }

    // 4. Badge tengah medali - label dinamis (EXPERT/INTERMEDIATE/BEGINNER) tanpa background putih
    $badgeFontSize = strlen($data['level_label']) > 8 ? 24 : 34;
    $drawCentered($im, $fontSansBold, $badgeFontSize, $dark, 630, 870, 658, $data['level_label']);

    // 5. Kotak kanan "Competency Achieved" - daftar badge kompetensi
    $badges = $data['badges'] ?? [];
    if (empty($badges)) {
        imagettftext($im, 15, 0, 945, 610, $dark, $fontSansReg, 'Belum ada kompetensi khusus');
    } else {
        $y = 610;
        foreach ($badges as $badge) {
            imagettftext($im, 15, 0, 945, $y, $dark, $fontSansReg, '- ' . $badge['name']);
            $y += 34;
            if ($y > 780) {
                break; // batasi agar tidak tumpah keluar kotak
            }
        }
    }

    // 6. Completion Date & Certificate Number
    imagettftext($im, 16, 0, 770, 883, $dark, $fontSansReg, $data['completion_date']);
    imagettftext($im, 16, 0, 770, 933, $dark, $fontSansBold, $data['certificate_number']);

    // 7. QR Code - generate via API eksternal, tempel di posisi placeholder QR
    // (Background putih tetap dipertahankan HANYA untuk QR agar mudah dipindai)
    $qrBinary = @file_get_contents(
        'https://api.qrserver.com/v1/create-qr-code/?size=300x300&margin=0&data=' . urlencode($data['qr_target_url'])
    );
    if ($qrBinary !== false) {
        $qrImg = @imagecreatefromstring($qrBinary);
        if ($qrImg !== false) {
            imagefilledrectangle($im, 1085, 858, 1192, 965, $white);
            imagecopyresampled($im, $qrImg, 1088, 862, 0, 0, 99, 99, imagesx($qrImg), imagesy($qrImg));
            // imagedestroy($qrImg);
        }
    }

    // 8. Simpan hasil akhir
    if (!is_dir(CERT_OUTPUT_DIR)) {
        mkdir(CERT_OUTPUT_DIR, 0755, true);
    }
    $outputPath = CERT_OUTPUT_DIR . 'sertifikat_' . $data['token'] . '.png';
    imagepng($im, $outputPath, 9);
    // imagedestroy($im);

    return $outputPath;
}