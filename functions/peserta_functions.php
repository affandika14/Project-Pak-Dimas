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
 * Digunakan di awal Dashboard SRL untuk menampilkan skor awal (baseline).
 */
function getLatestFinishedPretest(int $pesertaId): ?array
{
    $conn = getConnection();
    // Cari attempt dengan status selesai dan jenis tesnya "Pretest"
    $query = "
        SELECT ht.* 
        FROM hasil_test ht
        JOIN jenis_test jt ON ht.jenis_test_id = jt.id
        WHERE ht.peserta_id = ? AND ht.status = 'selesai' AND jt.nama_jenis = 'Pretest'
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
 */
function saveScene6Decision(int $pesertaId, int $beritaId, string $kesimpulan, bool $isCorrect, string $alasanJson, string $tindakan, int $keyakinan): int
{
    $conn = getConnection();
    $stmt = mysqli_prepare($conn, "
        INSERT INTO decisions (peserta_id, berita_id, kesimpulan, is_correct, alasan, tindakan, keyakinan) 
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");
    mysqli_stmt_bind_param($stmt, 'iissssi', $pesertaId, $beritaId, $kesimpulan, $isCorrect, $alasanJson, $tindakan, $keyakinan);
    mysqli_stmt_execute($stmt);
    $id = (int) mysqli_insert_id($conn);
    mysqli_stmt_close($stmt);
    return $id;
}