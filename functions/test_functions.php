<?php
/**
 * functions/test_functions.php
 * -----------------------------------------------------------------
 * Business logic Bank Soal generik & Sesi Tes attempt-based.
 * Berlaku untuk SEMUA jenis tes (Pretest, Main Test, Post Test, dst)
 * — tidak ada logic yang di-hardcode khusus untuk satu jenis tes.
 * -----------------------------------------------------------------
 */

/**
 * Mengambil seluruh jenis tes yang aktif, urut sesuai kolom `urutan`.
 */
function getActiveJenisTest(): array
{
    $conn = getConnection();
    $result = mysqli_query($conn, "SELECT id, nama_jenis, deskripsi FROM jenis_test WHERE status = 'aktif' ORDER BY urutan ASC, id ASC");
    $rows = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $rows[] = $row;
    }
    return $rows;
}

/**
 * Mengambil detail 1 jenis tes berdasarkan ID (dan harus berstatus aktif).
 */
function getJenisTestById(int $jenisTestId): ?array
{
    $conn = getConnection();
    $stmt = mysqli_prepare($conn, "SELECT id, nama_jenis, deskripsi FROM jenis_test WHERE id = ? AND status = 'aktif' LIMIT 1");
    mysqli_stmt_bind_param($stmt, 'i', $jenisTestId);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    return $row ?: null;
}

/**
 * Mencari attempt yang MASIH BERJALAN untuk kombinasi peserta+jenis tes ini.
 */
function getRunningAttempt(int $pesertaId, int $jenisTestId): ?array
{
    $conn = getConnection();
    $stmt = mysqli_prepare($conn, "SELECT id FROM hasil_test WHERE peserta_id = ? AND jenis_test_id = ? AND status = 'berjalan' LIMIT 1");
    mysqli_stmt_bind_param($stmt, 'ii', $pesertaId, $jenisTestId);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    return $row ?: null;
}

/**
 * Membuat 1 ROW BARU di hasil_test (1 attempt baru).
 */
function createAttempt(int $pesertaId, int $jenisTestId): int
{
    $conn = getConnection();
    $stmt = mysqli_prepare($conn, "INSERT INTO hasil_test (peserta_id, jenis_test_id, waktu_mulai, status) VALUES (?, ?, NOW(), 'berjalan')");
    mysqli_stmt_bind_param($stmt, 'ii', $pesertaId, $jenisTestId);
    mysqli_stmt_execute($stmt);
    $id = (int) mysqli_insert_id($conn);
    mysqli_stmt_close($stmt);
    return $id;
}

/**
 * Klik "Mulai": jika ada attempt yang masih berjalan -> lanjutkan attempt
 * itu. Jika tidak ada -> buat attempt baru.
 */
function startOrResumeAttempt(int $pesertaId, int $jenisTestId): int
{
    $running = getRunningAttempt($pesertaId, $jenisTestId);
    return $running ? (int) $running['id'] : createAttempt($pesertaId, $jenisTestId);
}

/**
 * Mengambil detail 1 attempt (hasil_test) berdasarkan ID.
 */
function getAttemptById(int $attemptId): ?array
{
    $conn = getConnection();
    $stmt = mysqli_prepare($conn, "SELECT * FROM hasil_test WHERE id = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt, 'i', $attemptId);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    return $row ?: null;
}

/**
 * Mengambil seluruh soal AKTIF untuk 1 jenis tes tertentu.
 * UPDATE SCENE 2: Sekarang me-LEFT JOIN tabel kasus untuk membawa
 * konten simulasi VR, dan diurutkan berdasarkan urutan kasus.
 */
function getSoalAktifByJenisTest(int $jenisTestId): array
{
    $conn = getConnection();
    $query = "
        SELECT s.id, s.pertanyaan, s.pilihan_a, s.pilihan_b, s.pilihan_c, s.pilihan_d, 
               s.jawaban_benar, s.bobot_nilai, s.kasus_id, s.indikator,
               k.judul AS kasus_judul, k.konten AS kasus_konten
        FROM soal s
        LEFT JOIN kasus k ON s.kasus_id = k.id
        WHERE s.jenis_test_id = ? AND s.status = 'aktif'
        ORDER BY k.urutan ASC, s.id ASC
    ";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, 'i', $jenisTestId);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $rows = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $rows[] = $row;
    }
    mysqli_stmt_close($stmt);
    return $rows;
}

/**
 * Menyimpan seluruh jawaban peserta untuk 1 attempt, menghitung nilai
 * total DAN skor per indikator Facione secara otomatis, lalu menutup 
 * attempt (status -> 'selesai').
 *
 * UPDATE SCENE 2: Sekarang menghitung skor_interpretation, skor_analysis,
 * skor_evaluation, skor_inference, skor_explanation.
 */
function saveJawabanAndFinish(int $attemptId, int $jenisTestId, array $jawabanPerSoal, ?int $durasiDetik = null): float
{
    $conn = getConnection();
    $soalList = getSoalAktifByJenisTest($jenisTestId);
    
    $totalNilai = 0.0;
    
    // Inisialisasi skor per indikator Facione
    $skorFacione = [
        'Interpretation' => 0.0,
        'Analysis'       => 0.0,
        'Evaluation'     => 0.0,
        'Inference'      => 0.0,
        'Explanation'    => 0.0,
    ];

    $stmtInsert = mysqli_prepare(
        $conn,
        "INSERT INTO jawaban_peserta (hasil_test_id, soal_id, jawaban_dipilih, is_benar, nilai_diperoleh)
         VALUES (?, ?, ?, ?, ?)"
    );

    foreach ($soalList as $soal) {
        $soalId = (int) $soal['id'];
        $dipilih = $jawabanPerSoal[$soalId] ?? null; 
        $isBenar = ($dipilih !== null && $dipilih === $soal['jawaban_benar']) ? 1 : 0;
        $nilaiDiperoleh = $isBenar ? (float) $soal['bobot_nilai'] : 0.0;
        
        $totalNilai += $nilaiDiperoleh;

        // Tambahkan ke skor indikator yang sesuai jika jawaban benar
        if ($isBenar && isset($skorFacione[$soal['indikator']])) {
            $skorFacione[$soal['indikator']] += $nilaiDiperoleh;
        }

        mysqli_stmt_bind_param($stmtInsert, 'iisid', $attemptId, $soalId, $dipilih, $isBenar, $nilaiDiperoleh);
        mysqli_stmt_execute($stmtInsert);
    }
    mysqli_stmt_close($stmtInsert);

    // Update hasil_test dengan total nilai, waktu selesai, durasi pengerjaan,
    // dan 5 skor indikator
    $stmtUpdate = mysqli_prepare(
        $conn,
        "UPDATE hasil_test
         SET nilai = ?, waktu_selesai = NOW(), durasi_detik = ?, status = 'selesai',
             skor_interpretation = ?, skor_analysis = ?, skor_evaluation = ?,
             skor_inference = ?, skor_explanation = ?
         WHERE id = ?"
    );

    mysqli_stmt_bind_param(
        $stmtUpdate,
        'didddddi',
        $totalNilai,
        $durasiDetik,
        $skorFacione['Interpretation'],
        $skorFacione['Analysis'],
        $skorFacione['Evaluation'],
        $skorFacione['Inference'],
        $skorFacione['Explanation'],
        $attemptId
    );
    
    mysqli_stmt_execute($stmtUpdate);
    mysqli_stmt_close($stmtUpdate);

    return $totalNilai;
}

/**
 * Mengambil 1 kasus AKTIF secara acak untuk 1 jenis tes tertentu.
 * Dipakai Pretest: 1 kasus acak ditampilkan, soalnya mengikuti kasus itu.
 */
function getRandomKasusAktifByJenisTest(int $jenisTestId): ?array
{
    $conn = getConnection();
    $stmt = mysqli_prepare($conn, "SELECT id, judul, konten FROM kasus WHERE jenis_test_id = ? AND status = 'aktif' ORDER BY RAND() LIMIT 1");
    mysqli_stmt_bind_param($stmt, 'i', $jenisTestId);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    return $row ?: null;
}

/**
 * Mengambil seluruh soal AKTIF untuk 1 kasus tertentu.
 * Pretest: 1 kasus -> 10 soal (2 per indikator Facione).
 */
function getSoalAktifByKasus(int $kasusId): array
{
    $conn = getConnection();
    $stmt = mysqli_prepare($conn, "SELECT id, pertanyaan, pilihan_a, pilihan_b, pilihan_c, pilihan_d, jawaban_benar, bobot_nilai, kasus_id, indikator FROM soal WHERE kasus_id = ? AND status = 'aktif' ORDER BY FIELD(indikator, 'Interpretation','Analysis','Evaluation','Inference','Explanation'), id ASC");
    mysqli_stmt_bind_param($stmt, 'i', $kasusId);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $rows = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $rows[] = $row;
    }
    mysqli_stmt_close($stmt);
    return $rows;
}

/**
 * Mengambil jenis tes PERTAMA dalam alur (urutan terkecil di antara yang
 * aktif) — dipakai supaya siswa TIDAK memilih tes sendiri dari daftar.
 */
function getFirstActiveJenisTest(): ?array
{
    $conn = getConnection();
    $result = mysqli_query($conn, "SELECT id, nama_jenis, deskripsi FROM jenis_test WHERE status = 'aktif' ORDER BY urutan ASC, id ASC LIMIT 1");
    $row = $result ? mysqli_fetch_assoc($result) : null;
    return $row ?: null;
}