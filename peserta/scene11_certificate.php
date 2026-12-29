<?php
/**
 * peserta/scene11_certificate.php
 * -----------------------------------------------------------------
 * Scene 11: Generate Certificate PDF using Dompdf.
 * Dipanggil saat user klik "Unduh Sertifikat" di scene11_closure.php.
 * -----------------------------------------------------------------
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../vendor/autoload.php'; // Dompdf autoload

use Dompdf\Dompdf;

 $peserta = requirePesertaSession();
 $scene11ClosureId = (int) ($_GET['closure_id'] ?? $_SESSION['scene11_closure_id'] ?? 0);
if ($scene11ClosureId === 0) die("Data Closure tidak valid.");

 $pesertaId = (int) $peserta['id'];
 $srlPlan = getActiveSrlPlan($pesertaId);
 $decision = getDecisionForCurrentCase($pesertaId, (int)$_SESSION['current_berita_id']);
 $posttestData = getLatestFinishedPosttest($pesertaId);
 $pretestData = getLatestFinishedPretest($pesertaId);
 $scene11ClosureData = getScene11ClosureById($scene11ClosureId);

 $pretestScore = (float) $pretestData['nilai'];
 $posttestScore = (float) $posttestData['nilai'];
 $gain = $posttestScore - $pretestScore;
 $nGain = ($maxScore - $pretestScore == 0) ? 0 : $gain / ($maxScore - $pretestScore);

 $badges = json_decode($scene11ClosureData['competence_badges_json'] ?? '[]', true);

 $html = '
<!DOCTYPE html>
<html lang="id">
<head><meta charset="UTF-8"><style>
body { font-family: "Helvetica", sans-serif; text-align: center; padding: 40px; }
.cert-border { border: 4px solid #1e3a8a; padding: 40px; border-radius: 8px; background: #fff; }
.cert-title { font-size: 36px; font-weight: 800; color: #1e3a8a; margin-bottom: 24px; }
.cert-name { font-size: 28px; font-weight: 600; color: #0f172a; margin-bottom: 8px; }
.cert-details { font-size: 18px; color: #334155; margin-bottom: 16px; }
.cert-badge { display: inline-block; background: #eff6ff; padding: 8px 16px; border-radius: 8px; margin: 4px; font-size: 14px; color: #1e40af; font-weight: 600; }
.cert-footer { font-size: 14px; color: #64748b; margin-top: 32px; }
</style></head>
<body>
<div class="cert-border">
    <div class="cert-title">SERTIFIKAT PENYELESAIAN</div>
    <div class="cert-title" style="font-size: 24px;">Simulasi Literasi Digital Berbasis VR</div>
    <div style="margin-bottom: 24px;">
        <div class="cert-name">' . escapeOutput($peserta['nama_lengkap']) . '</div>
        <div class="cert-details">NIM: ' . escapeOutput($peserta['nim']) . ' | Universitas: ' . escapeOutput($peserta['universitas']) . '</div>
    </div>
    <div class="cert-details">
        Skor Pretest: ' . number_format($pretestScore, 2) . '<br>
        Skor Posttest: ' . number_format($posttestScore, 2) . '<br>
        N-Gain: ' . number_format($nGain, 2) . ' (' . $scene11ClosureData['n_gain_category'] . ')
    </div>
    <div style="margin-bottom: 16px;">
        ' . (!empty($badges) ? implode(' ', array_map(fn($b) => '<span class="cert-badge">' . $b['name'] . '</span>', $badges)) : '<span class="cert-badge">Belum Ada Badge</span>') . '
    </div>
    <div class="cert-footer">Dicetak pada: ' . date('d F Y') . '</div>
</div>
</body></html>
';

 $dompdf = new Dompdf();
 $dompdf->loadHtml($html);
 $dompdf->setPaper('A4', 'portrait');
 $dompdf->render();
 $dompdf->stream("Sertifikat_" . $peserta['nim'] . ".pdf", ["Attachment" => false]);