<?php
// includes/mailer.php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/src/PHPMailer.php';
require_once __DIR__ . '/src/SMTP.php';
require_once __DIR__ . '/src/Exception.php';

/**
 * $certImagePath (opsional): path absolut gambar sertifikat hasil
 * generateCertificateImage(). Jika ada, sertifikat ditampilkan
 * langsung sebagai gambar di body email DAN dilampirkan sebagai file.
 */
function sendCompletionEmail($toEmail, $toName, $data, $certImagePath = null) {
    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host       = 'mail.smtp2go.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'affandika';
        $mail->Password   = 'Dika0203';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 2525;
        $mail->CharSet    = 'UTF-8';

        $mail->setFrom('no-reply@apanproject.my.id', 'Tim Penelitian VR Literasi Digital');
        $mail->addAddress($toEmail, $toName);

        $mail->isHTML(true);
        $mail->Subject = 'Sertifikat & Hasil Simulasi VR - ' . $toName;

        $badgeText = !empty($data['badges']) ? implode(', ', array_map(fn($b) => $b['name'], $data['badges'])) : 'Belum ada badge';

        // Sisipkan gambar sertifikat sebagai embedded image (tampil langsung di body email)
        $certImgHtml = '';
        if (!empty($certImagePath) && file_exists($certImagePath)) {
            $mail->addEmbeddedImage($certImagePath, 'certimg', basename($certImagePath));
            $mail->addAttachment($certImagePath, 'Sertifikat-' . $toName . '.png');
            $certImgHtml = "
                <div style='text-align:center; padding: 20px 0;'>
                    <img src='cid:certimg' style='max-width:100%; border-radius:12px; border:1px solid #e2e8f0;'>
                </div>
            ";
        }

        $mail->Body = "
            <div style='font-family: Arial, sans-serif; max-width: 600px; margin: auto; border: 1px solid #e2e8f0; border-radius: 16px; overflow: hidden;'>
                <div style='background: #1e3a8a; color: white; padding: 24px; text-align: center;'>
                    <h2>Sertifikat Penyelesaian</h2>
                    <p>Simulasi Literasi Digital Berbasis VR</p>
                </div>
                <div style='padding: 24px; color: #334155;'>
                    <h3>Selamat, {$toName}!</h3>
                    <p>Anda telah berhasil menyelesaikan seluruh tahapan simulasi penelitian. Berikut adalah ringkasan hasil belajar Anda:</p>
                    <ul style='line-height: 1.8;'>
                        <li><strong>Skor Pretest:</strong> {$data['pretest']}</li>
                        <li><strong>Skor Posttest:</strong> {$data['posttest']}</li>
                        <li><strong>N-Gain:</strong> {$data['n_gain']} (Kategori: {$data['category']})</li>
                        <li><strong>Badge Kompetensi:</strong> {$badgeText}</li>
                    </ul>
                    {$certImgHtml}
                    <p>Sertifikat juga terlampir sebagai file gambar pada email ini. Pindai QR Code di sertifikat untuk mengunduh versi PDF-nya.</p>
                    <p>Terima kasih atas partisipasi Anda dalam penelitian ini.</p>
                </div>
                <div style='background: #f8fafc; padding: 16px; text-align: center; font-size: 12px; color: #94a3b8;'>
                    &copy; " . date('Y') . " Tim Penelitian VR. Semua hak dilindungi.
                </div>
            </div>
        ";

        $mail->AltBody = "Selamat {$toName}! Anda telah menyelesaikan simulasi. Skor Posttest: {$data['posttest']}, N-Gain: {$data['n_gain']} ({$data['category']}).";

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("Email gagal terkirim ke {$toEmail}. Error: {$mail->ErrorInfo}");
        return false;
    }
}