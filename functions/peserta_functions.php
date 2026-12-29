<?php
/**
 * functions/peserta_functions.php
 * -----------------------------------------------------------------
 * Business logic khusus modul Peserta (siswa, tanpa akun).
 *
 * PENTING: Siswa TIDAK memiliki akun permanen. Setiap kali mengisi
 * Nama Lengkap + NIM + Universitas, satu ROW BARU dibuat di tabel
 * `peserta` — ini dianggap 1 sesi/kunjungan baru, BUKAN pencarian/
 * update data NIM yang sudah ada sebelumnya. `peserta_id` hasil
 * insert inilah yang dipakai sebagai acuan seluruh aktivitas siswa
 * selama sesi berjalan (tes, riwayat attempt, dsb).
 * -----------------------------------------------------------------
 */

/**
 * Menyimpan 1 sesi/kunjungan baru peserta ke database.
 * Selalu INSERT baru — sengaja TIDAK ada pengecekan "NIM sudah ada".
 * Mengembalikan peserta_id (primary key) hasil insert.
 */
function createPesertaEntry(string $namaLengkap, string $nim, string $universitas): int
{
    $conn = getConnection();
    $stmt = mysqli_prepare($conn, "INSERT INTO peserta (nama_lengkap, nim, universitas) VALUES (?, ?, ?)");
    mysqli_stmt_bind_param($stmt, 'sss', $namaLengkap, $nim, $universitas);
    mysqli_stmt_execute($stmt);
    $id = (int) mysqli_insert_id($conn);
    mysqli_stmt_close($stmt);
    return $id;
}

/**
 * Menyimpan data sesi peserta yang baru dibuat ke session PHP,
 * supaya halaman-halaman peserta berikutnya (literasi digital, tes,
 * dashboard, berita, dst) tahu siapa yang sedang berkunjung tanpa
 * perlu login. session_regenerate_id() mencegah session fixation.
 */
function startPesertaSession(int $pesertaId, string $namaLengkap, string $nim, string $universitas): void
{
    session_regenerate_id(true);
    $_SESSION['peserta_id']         = $pesertaId;
    $_SESSION['peserta_nama']       = $namaLengkap;
    $_SESSION['peserta_nim']        = $nim;
    $_SESSION['peserta_universitas'] = $universitas;
    $_SESSION['peserta_masuk']      = time();
}

/**
 * Mengambil data sesi peserta yang sedang aktif dari session.
 * Mengembalikan null jika belum ada sesi (belum isi Nama+NIM+Univ).
 */
function getPesertaSession(): ?array
{
    if (empty($_SESSION['peserta_id'])) {
        return null;
    }
    return [
        'id'           => $_SESSION['peserta_id'],
        'nama_lengkap' => $_SESSION['peserta_nama'],
        'nim'          => $_SESSION['peserta_nim'],
        'universitas'  => $_SESSION['peserta_universitas'] ?? '',
    ];
}

/**
 * Guard untuk setiap halaman peserta (selain halaman input identitas).
 * Jika belum ada sesi aktif, paksa kembali ke halaman input.
 * Mengembalikan data peserta jika valid, supaya langsung dipakai
 * di halaman pemanggil tanpa panggil getPesertaSession() lagi.
 */
function requirePesertaSession(): array
{
    $peserta = getPesertaSession();
    if ($peserta === null) {
        redirectTo(BASE_URL . '/peserta/index.php');
    }
    return $peserta;
}

/**
 * Mengambil konten card Literasi Digital yang aktif (terbaru).
 * Mengembalikan array ['judul' => ..., 'konten' => ...] atau null
 * jika Admin belum mengisi/mengaktifkan konten apa pun.
 */
function getLiterasiDigitalAktif(): ?array
{
    $conn = getConnection();
    $result = mysqli_query(
        $conn,
        "SELECT judul, konten FROM literasi_digital WHERE status = 'aktif' ORDER BY id DESC LIMIT 1"
    );
    $row = $result ? mysqli_fetch_assoc($result) : null;
    return $row ?: null;
}

// =====================================================================
// FUNGSI SRL (SELF-REGULATED LEARNING) - SCENE 3
// =====================================================================

/**
 * Mengambil data attempt Pretest yang sudah selesai dari seorang peserta.
 * FIX: Menggunakan jenis_test_id = 1 langsung (bukan string nama) agar lebih robust.
 */
function getLatestFinishedPretest(int $pesertaId): ?array
{
    $conn = getConnection();
    // Gunakan ID 1 = Pretest (Sesuai tabel jenis_test Anda)
    $query = "
        SELECT ht.* 
        FROM hasil_test ht
        WHERE ht.peserta_id = ? AND ht.jenis_test_id = 1 AND ht.status = 'selesai'
        ORDER BY ht.waktu_selesai DESC 
        LIMIT 1
    ";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, 'i', $pesertaId);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    return $row ?: null;
}

/**
 * Mengambil data attempt Posttest yang sudah selesai.
 * FIX: Menggunakan jenis_test_id = 3 langsung agar tidak gagal karena spasi di nama_jenis ('Post Test' vs 'Posttest').
 */
function getLatestFinishedPosttest(int $pesertaId): ?array
{
    $conn = getConnection();
    // Gunakan ID 3 = Posttest (Sesuai tabel jenis_test Anda)
    $query = "
        SELECT ht.* 
        FROM hasil_test ht
        WHERE ht.peserta_id = ? AND ht.jenis_test_id = 3 AND ht.status = 'selesai'
        ORDER BY ht.waktu_selesai DESC 
        LIMIT 1
    ";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, 'i', $pesertaId);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    return $row ?: null;
}

/**
 * Mengambil Rencana Belajar (SRL Plan) yang sudah dibuat peserta.
 * Digunakan untuk mengecek apakah peserta sudah membuat rencana atau belum.
 */
function getActiveSrlPlan(int $pesertaId): ?array
{
    $conn = getConnection();
    $stmt = mysqli_prepare($conn, "SELECT * FROM srl_plan WHERE peserta_id = ? ORDER BY created_at DESC LIMIT 1");
    mysqli_stmt_bind_param($stmt, 'i', $pesertaId);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    return $row ?: null;
}

/**
 * Menyimpan Rencana Belajar (SRL Plan) ke database.
 * Dipanggil saat peserta menyelesaikan wizard Step 1-7 dan klik "Mulai Kasus".
 * 
 * Parameter dikirim dalam bentuk array agar pemanggilan fungsi tidak terlalu panjang.
 */
function createSrlPlan(array $data): int
{
    $conn = getConnection();
    $query = "
        INSERT INTO srl_plan 
        (peserta_id, pretest_id, fokus_indikator, self_efficacy, difficulty_level, 
         topik_pilihan, target_skor, estimasi_waktu, gap_data, recommendation_level, commitment_status) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ";
    
    $stmt = mysqli_prepare($conn, $query);
    
    // Urutan tipe data: i=i, i=i, s=s, s=s, s=s, s=s, d=decimal, i=i, s=s, s=s, i=tinyint
    // Total = 11 karakter (sesuai 11 tanda tanya)
    mysqli_stmt_bind_param(
        $stmt, 
        'iissssdissi', 
        $data['peserta_id'], 
        $data['pretest_id'], 
        $data['fokus_indikator'],   // JSON string -> s
        $data['self_efficacy'],     // ENUM -> s
        $data['difficulty_level'],  // ENUM -> s
        $data['topik_pilihan'],     // ENUM -> s
        $data['target_skor'],       // DECIMAL -> d
        $data['estimasi_waktu'],    // INT -> i
        $data['gap_data'],          // JSON string -> s
        $data['recommendation_level'], // ENUM -> s
        $data['commitment_status']  // TINYINT -> i
    );

    mysqli_stmt_execute($stmt);
    $id = (int) mysqli_insert_id($conn);
    mysqli_stmt_close($stmt);
    
    return $id;
}

/**
 * Mengambil 1 kasus aktif berdasarkan ID Jenis Tes.
 * Digunakan di Scene 4 untuk menampilkan orientasi kasus.
 */
function getFirstKasusByJenisTest(int $jenisTestId): ?array
{
    $conn = getConnection();
    $stmt = mysqli_prepare($conn, "SELECT * FROM kasus WHERE jenis_test_id = ? AND status = 'aktif' ORDER BY urutan ASC, id ASC LIMIT 1");
    mysqli_stmt_bind_param($stmt, 'i', $jenisTestId);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    return $row ?: null;
}

/**
 * Mengambil 1 berita kasus secara random untuk Scene 4.
 * Berita harus berstatus aktif.
 */
function getRandomBeritaAktif(): ?array
{
    $conn = getConnection();
    $query = "SELECT id, judul, isi, status_kebenaran FROM berita WHERE status = 'aktif' ORDER BY RAND() LIMIT 1";
    $result = mysqli_query($conn, $query);
    $row = $result ? mysqli_fetch_assoc($result) : null;
    return $row ?: null;
}

/**
 * Menyimpan keputusan akhir dari Scene 6.
 * FIX: String bind param diperbaiki menjadi 7 karakter (iisissi) sesuai 7 variabel.
 */
function saveScene6Decision(int $pesertaId, int $beritaId, string $kesimpulan, int $isCorrect, string $alasanJson, string $tindakan, int $keyakinan): int
{
    $conn = getConnection();
    
    // FIX: MariaDB strict mode menolak string kosong untuk JSON. Paksa jadi array kosong '[]' jika null/kosong.
    if (empty($alasanJson) || $alasanJson === '') {
        $alasanJson = '[]';
    }

    $stmt = mysqli_prepare($conn, "
        INSERT INTO decisions (peserta_id, berita_id, kesimpulan, is_correct, alasan, tindakan, keyakinan) 
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");
    
    // KOREKSI PENTING: String harus 7 karakter untuk 7 variabel!
    // i = pesertaId (int)
    // i = beritaId (int)
    // s = kesimpulan (string)
    // i = isCorrect (int) -> Diubah dari s ke i
    // s = alasanJson (string)
    // s = tindakan (string)
    // i = keyakinan (int)
    mysqli_stmt_bind_param($stmt, 'iisissi', $pesertaId, $beritaId, $kesimpulan, $isCorrect, $alasanJson, $tindakan, $keyakinan);
    
    $success = mysqli_stmt_execute($stmt);
    
    // DEBUG: Cek apakah insert berhasil. Jika gagal, log errornya.
    if (!$success) {
        error_log("DB Error Scene 6: " . mysqli_stmt_error($stmt));
        mysqli_stmt_close($stmt);
        return 0; // Kembalikan 0 jika gagal
    }
    
    $id = (int) mysqli_insert_id($conn);
    mysqli_stmt_close($stmt);
    return $id;
}

/**
 * Mengambil data keputusan (Scene 6) untuk berita yang sedang aktif
 * di sesi peserta ini. Digunakan di Scene 7 untuk menampilkan review
 * dan menghitung konsekuensi.
 */
function getDecisionForCurrentCase(int $pesertaId, int $beritaId): ?array
{
    $conn = getConnection();
    $stmt = mysqli_prepare($conn, "SELECT * FROM decisions WHERE peserta_id = ? AND berita_id = ? ORDER BY created_at DESC LIMIT 1");
    mysqli_stmt_bind_param($stmt, 'ii', $pesertaId, $beritaId);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    return $row ?: null;
}

/**
 * Menyimpan log konsekuensi dan refleksi dari Scene 7.
 * Ini mencatat perubahan keyakinan (SRL Zimmerman) dan tindakan lanjutan.
 */
function saveScene7Consequence(
    int $pesertaId, 
    int $decisionId, 
    string $consequenceStatus, 
    string $situationalAnswerJson, 
    string $followUpActionJson, 
    int $confidenceBefore, 
    int $confidenceAfter
): int {
    $conn = getConnection();
    $stmt = mysqli_prepare($conn, "
        INSERT INTO consequence 
        (peserta_id, decision_id, consequence_status, situational_answer, follow_up_action, confidence_before, confidence_after) 
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");
    // i=int, i=int, s=string, s=string (json), s=string (json), i=int, i=int
    mysqli_stmt_bind_param($stmt, 'iissiii', $pesertaId, $decisionId, $consequenceStatus, $situationalAnswerJson, $followUpActionJson, $confidenceBefore, $confidenceAfter);
    mysqli_stmt_execute($stmt);
    $id = (int) mysqli_insert_id($conn);
    mysqli_stmt_close($stmt);
    return $id;
}

/**
 * Menyimpan log refleksi Scene 8 (Termasuk Evidence URL JSON).
 */
function saveScene8Reflection(
    int $pesertaId, 
    int $srlPlanId, 
    int $decisionId, 
    string $evidenceValidJson, 
    string $evidenceInvalidJson, 
    int $selfEvalScore, 
    string $attributionJson, 
    string $reflectionNotes, 
    int $satisfactionScore, 
    string $improvementPlanJson
): int {
    $conn = getConnection();
    $stmt = mysqli_prepare($conn, "
        INSERT INTO scene8_reflection 
        (peserta_id, srl_plan_id, decision_id, evidence_valid_json, evidence_invalid_json, self_evaluation_score, attribution_json, reflection_notes, learning_satisfaction, improvement_plan_json) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    // i i i s s i s s i s -> 10 variables
    mysqli_stmt_bind_param($stmt, 'iiissisiss', 
        $pesertaId, $srlPlanId, $decisionId, $evidenceValidJson, $evidenceInvalidJson, 
        $selfEvalScore, $attributionJson, $reflectionNotes, $satisfactionScore, $improvementPlanJson
    );
    
    $success = mysqli_stmt_execute($stmt);
    if (!$success) { error_log("DB Error Scene 8: " . mysqli_stmt_error($stmt)); return 0; }
    
    $id = (int) mysqli_insert_id($conn);
    mysqli_stmt_close($stmt);
    return $id;
}

/**
 * Mengambil data refleksi Scene 8 berdasarkan Peserta ID.
 * Digunakan di Scene 9 untuk Adaptive Feedback (Domain Parsing URL).
 */
function getScene8ReflectionByPesertaId(int $pesertaId): ?array
{
    $conn = getConnection();
    $stmt = mysqli_prepare($conn, "SELECT * FROM scene8_reflection WHERE peserta_id = ? ORDER BY created_at DESC LIMIT 1");
    mysqli_stmt_bind_param($stmt, 'i', $pesertaId);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    return $row ?: null;
}




/**
 * Menyimpan log Self-Evaluation Scene 10 (sebelum Posttest dikerjakan).
 */
function saveScene10SelfEval(int $pesertaId, int $srlPlanId, string $targetAchieved, string $achievementReasonJson, int $finalSatisfaction): int
{
    $conn = getConnection();
    if (empty($achievementReasonJson) || $achievementReasonJson === '') $achievementReasonJson = '[]';

    $stmt = mysqli_prepare($conn, "
        INSERT INTO scene10_self_eval 
        (peserta_id, srl_plan_id, target_achieved, achievement_reason, final_satisfaction) 
        VALUES (?, ?, ?, ?, ?)
    ");
    // i i s s i
    mysqli_stmt_bind_param($stmt, 'iissi', $pesertaId, $srlPlanId, $targetAchieved, $achievementReasonJson, $finalSatisfaction);
    
    $success = mysqli_stmt_execute($stmt);
    if (!$success) { error_log("DB Error Scene 10: " . mysqli_stmt_error($stmt)); return 0; }
    
    $id = (int) mysqli_insert_id($conn);
    mysqli_stmt_close($stmt);
    return $id;
}

/**
 * Mengambil data evaluasi diri Scene 10 berdasarkan Peserta ID.
 * Digunakan di Scene 11 Closure untuk mendapatkan scene10_self_eval_id.
 */
function getScene10ReflectionByPesertaId(int $pesertaId): ?array
{
    $conn = getConnection();
    $stmt = mysqli_prepare($conn, "SELECT * FROM scene10_self_eval WHERE peserta_id = ? ORDER BY created_at DESC LIMIT 1");
    mysqli_stmt_bind_param($stmt, 'i', $pesertaId);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    return $row ?: null;
}

/**
 * Menyimpan log Closure & Achievement Recognition (Scene 11).
 */
function saveScene11Closure(int $pesertaId, int $srlPlanId, int $decisionId, int $scene10SelfEvalId, int $finalSatisfaction, string $targetAchieved, string $improvementPlanJson, string $competenceBadgesJson, string $nGainCategory, string $sertifikatStatus): int
{
    $conn = getConnection();
    
    // JSON validation fallback
    if (empty($improvementPlanJson) || $improvementPlanJson === '') $improvementPlanJson = '[]';
    if (empty($competenceBadgesJson) || $competenceBadgesJson === '') $competenceBadgesJson = '[]';

    $stmt = mysqli_prepare($conn, "
        INSERT INTO scene11_closure 
        (peserta_id, srl_plan_id, decision_id, scene10_self_eval_id, final_satisfaction, target_achieved, improvement_plan_json, competence_badges_json, n_gain_category, sertifikat_status) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    
    if (!$stmt) {
        die("SQL ERROR pada Scene 11 Closure: " . mysqli_error($conn));
    }

    mysqli_stmt_bind_param($stmt, 'iiiissssss', 
        $pesertaId, $srlPlanId, $decisionId, $scene10SelfEvalId, 
        $finalSatisfaction, $targetAchieved, $improvementPlanJson, $competenceBadgesJson, 
        $nGainCategory, $sertifikatStatus
    );
    
    mysqli_stmt_execute($stmt);
    $id = (int) mysqli_insert_id($conn);
    mysqli_stmt_close($stmt);
    
    return $id;
}

/**
 * Mengupdate Email Peserta di Database (Dipanggil di Scene 11).
 */
function updatePesertaEmail(int $pesertaId, string $email): bool
{
    $conn = getConnection();
    $stmt = mysqli_prepare($conn, "UPDATE peserta SET email = ? WHERE id = ?");
    if (!$stmt) { die("SQL ERROR updatePesertaEmail: " . mysqli_error($conn)); }
    mysqli_stmt_bind_param($stmt, 'si', $email, $pesertaId);
    $success = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    return $success;
}

/**
 * Menyimpan log Evaluasi & Research Analytics (Scene 12).
 */
function saveScene12Result(int $pesertaId, int $srlPlanId, int $decisionId, int $scene10SelfEvalId, int $scene11ClosureId, float $pretestScore, float $posttestScore, float $nGain, string $nGainCategory, string $competenceBadges, int $finalSatisfaction, string $targetAchieved, string $improvementPlanJson, int $experienceRating, ?string $experienceComment, bool $researchConsent): int
{
    $conn = getConnection();
    
    // JSON validation fallback
    if (empty($competenceBadges) || $competenceBadges === '') $competenceBadges = '[]';
    if (empty($improvementPlanJson) || $improvementPlanJson === '') $improvementPlanJson = '[]';
    if (empty($experienceComment) || $experienceComment === '') $experienceComment = null;

    $stmt = mysqli_prepare($conn, "
        INSERT INTO scene12_result 
        (peserta_id, srl_plan_id, decision_id, scene10_self_eval_id, scene11_closure_id, pretest_score, posttest_score, n_gain, n_gain_category, competence_badges, final_satisfaction, target_achieved, improvement_plan_json, experience_rating, experience_comment, research_consent) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    
    if (!$stmt) {
        die("SQL ERROR pada Scene 12 Result: " . mysqli_error($conn));
    }

    // researchConsent (bool) di-cast ke int agar cocok dengan tipe 'i'
    $researchConsentInt = (int) $researchConsent;

    // 16 variabel, 16 karakter tipe: i i i i i d d d s s i s s i s i
    mysqli_stmt_bind_param($stmt, 'iiiiidddssissisi',
        $pesertaId, $srlPlanId, $decisionId, $scene10SelfEvalId, $scene11ClosureId,
        $pretestScore, $posttestScore, $nGain, $nGainCategory, $competenceBadges,
        $finalSatisfaction, $targetAchieved, $improvementPlanJson,
        $experienceRating, $experienceComment, $researchConsentInt
    );

    $success = mysqli_stmt_execute($stmt);
    if (!$success) {
        error_log("DB Error Scene 12: " . mysqli_stmt_error($stmt));
    }

    $id = (int) mysqli_insert_id($conn);
    mysqli_stmt_close($stmt);
    
    return $id;
}