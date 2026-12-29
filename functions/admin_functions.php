<?php
/**
 * functions/admin_functions.php
 * -----------------------------------------------------------------
 * Business logic khusus modul Admin (CRUD Kasus & Soal).
 * -----------------------------------------------------------------
 */

// =====================================================================
// FUNGSI KASUS (SIMULASI VR)
// =====================================================================

function getAllKasus(): array
{
    $conn = getConnection();
    $query = "SELECT k.*, jt.nama_jenis
              FROM kasus k
              LEFT JOIN jenis_test jt ON k.jenis_test_id = jt.id
              ORDER BY k.jenis_test_id ASC, k.urutan ASC, k.id ASC";
    $result = mysqli_query($conn, $query);
    $rows = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $rows[] = $row;
    }
    return $rows;
}

function getKasusById(int $id): ?array
{
    $conn = getConnection();
    $stmt = mysqli_prepare($conn, "SELECT * FROM kasus WHERE id = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    return $row ?: null;
}

function createKasus(int $jenisTestId, string $judul, string $konten, int $urutan, string $status): int
{
    $conn = getConnection();
    $stmt = mysqli_prepare($conn, "INSERT INTO kasus (jenis_test_id, judul, konten, urutan, status) VALUES (?, ?, ?, ?, ?)");
    mysqli_stmt_bind_param($stmt, 'issis', $jenisTestId, $judul, $konten, $urutan, $status);
    mysqli_stmt_execute($stmt);
    $id = (int) mysqli_insert_id($conn);
    mysqli_stmt_close($stmt);
    return $id;
}

function updateKasus(int $id, int $jenisTestId, string $judul, string $konten, int $urutan, string $status): bool
{
    $conn = getConnection();
    $stmt = mysqli_prepare($conn, "UPDATE kasus SET jenis_test_id = ?, judul = ?, konten = ?, urutan = ?, status = ? WHERE id = ?");
    mysqli_stmt_bind_param($stmt, 'issisi', $jenisTestId, $judul, $konten, $urutan, $status, $id);
    $success = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    return $success;
}

function deleteKasus(int $id): bool
{
    $conn = getConnection();
    $stmt = mysqli_prepare($conn, "DELETE FROM kasus WHERE id = ?");
    mysqli_stmt_bind_param($stmt, 'i', $id);
    $success = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    return $success;
}

// =====================================================================
// FUNGSI DATA PESERTA (ADMIN & INSTRUKTUR)
// =====================================================================

/**
 * Mengambil seluruh data sesi peserta, diurutkan dari yang terbaru.
 */
function getAllPesertaAdmin(): array
{
    $conn = getConnection();
    $query = "SELECT * FROM peserta ORDER BY created_at DESC";
    $result = mysqli_query($conn, $query);
    $rows = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $rows[] = $row;
    }
    return $rows;
}

// =====================================================================
// FUNGSI SOAL (DENGAN KASUS & INDIKATOR FACIONE)
// =====================================================================

function getAllSoalAdmin(): array
{
    $conn = getConnection();
    $query = "
        SELECT s.*, jt.nama_jenis, k.judul AS kasus_judul 
        FROM soal s
        LEFT JOIN jenis_test jt ON s.jenis_test_id = jt.id
        LEFT JOIN kasus k ON s.kasus_id = k.id
        ORDER BY s.jenis_test_id ASC, s.id ASC
    ";
    $result = mysqli_query($conn, $query);
    $rows = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $rows[] = $row;
    }
    return $rows;
}

function getSoalByIdAdmin(int $id): ?array
{
    $conn = getConnection();
    $stmt = mysqli_prepare($conn, "SELECT * FROM soal WHERE id = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    return $row ?: null;
}

function createSoal(
    int $jenisTestId, 
    ?int $kasusId, 
    string $indikator, 
    string $pertanyaan, 
    string $pilihanA, 
    string $pilihanB, 
    string $pilihanC, 
    string $pilihanD, 
    string $jawabanBenar, 
    float $bobotNilai, 
    string $status
): int {
    $conn = getConnection();
    $kasusIdDb = $kasusId > 0 ? $kasusId : null;
    
    $stmt = mysqli_prepare($conn, "
        INSERT INTO soal 
        (jenis_test_id, kasus_id, indikator, pertanyaan, pilihan_a, pilihan_b, pilihan_c, pilihan_d, jawaban_benar, bobot_nilai, status) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    
    mysqli_stmt_bind_param(
        $stmt, 
        'iisssssssds', 
        $jenisTestId, $kasusIdDb, $indikator, $pertanyaan, 
        $pilihanA, $pilihanB, $pilihanC, $pilihanD, 
        $jawabanBenar, $bobotNilai, $status
    );
    
    mysqli_stmt_execute($stmt);
    $id = (int) mysqli_insert_id($conn);
    mysqli_stmt_close($stmt);
    return $id;
}

function updateSoal(
    int $id, 
    int $jenisTestId, 
    ?int $kasusId, 
    string $indikator, 
    string $pertanyaan, 
    string $pilihanA, 
    string $pilihanB, 
    string $pilihanC, 
    string $pilihanD, 
    string $jawabanBenar, 
    float $bobotNilai, 
    string $status
): bool {
    $conn = getConnection();
    $kasusIdDb = $kasusId > 0 ? $kasusId : null;
    
    $stmt = mysqli_prepare($conn, "
        UPDATE soal SET 
        jenis_test_id = ?, kasus_id = ?, indikator = ?, pertanyaan = ?, 
        pilihan_a = ?, pilihan_b = ?, pilihan_c = ?, pilihan_d = ?, 
        jawaban_benar = ?, bobot_nilai = ?, status = ? 
        WHERE id = ?
    ");
    
    mysqli_stmt_bind_param(
        $stmt, 
        'iisssssssdsi', 
        $jenisTestId, $kasusIdDb, $indikator, $pertanyaan, 
        $pilihanA, $pilihanB, $pilihanC, $pilihanD, 
        $jawabanBenar, $bobotNilai, $status, $id
    );
    
    $success = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    return $success;
}

function deleteSoal(int $id): bool
{
    $conn = getConnection();
    $stmt = mysqli_prepare($conn, "DELETE FROM soal WHERE id = ?");
    mysqli_stmt_bind_param($stmt, 'i', $id);
    $success = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    return $success;
}

/**
 * Mengambil riwayat attempt (hasil_test) seorang peserta berdasarkan ID Peserta.
 */
function getRiwayatTesByPesertaId(int $pesertaId): array
{
    $conn = getConnection();
    $query = "
        SELECT ht.*, jt.nama_jenis 
        FROM hasil_test ht
        LEFT JOIN jenis_test jt ON ht.jenis_test_id = jt.id
        WHERE ht.peserta_id = ? 
        ORDER BY ht.waktu_mulai DESC
    ";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, 'i', $pesertaId);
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
 * Mengambil data profile 1 peserta by ID.
 */
function getPesertaById(int $pesertaId): ?array
{
    $conn = getConnection();
    $stmt = mysqli_prepare($conn, "SELECT * FROM peserta WHERE id = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt, 'i', $pesertaId);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    return $row ?: null;
}

// =====================================================================
// FUNGSI BERITA KASUS (SCENE 4)
// =====================================================================

function getAllBeritaAdmin(?string $q = null, ?string $filterStatusKebenaran = null, ?string $filterStatus = null): array
{
    $conn = getConnection();
    $sql = "SELECT * FROM berita WHERE 1=1";
    $params = [];
    $types = "";

    if ($q !== null && $q !== '') {
        $sql .= " AND (judul LIKE ? OR ringkasan LIKE ? OR isi LIKE ?)";
        $params[] = '%' . $q . '%';
        $params[] = '%' . $q . '%';
        $params[] = '%' . $q . '%';
        $types .= "sss";
    }

    if ($filterStatusKebenaran !== null && $filterStatusKebenaran !== '' && $filterStatusKebenaran !== 'semua') {
        $sql .= " AND status_kebenaran = ?";
        $params[] = $filterStatusKebenaran;
        $types .= "s";
    }

    if ($filterStatus !== null && $filterStatus !== '' && $filterStatus !== 'semua') {
        $sql .= " AND status = ?";
        $params[] = $filterStatus;
        $types .= "s";
    }

    $sql .= " ORDER BY id DESC";

    $stmt = mysqli_prepare($conn, $sql);

    if (!empty($params)) {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }

    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    $rows = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $rows[] = $row;
    }
    mysqli_stmt_close($stmt);
    return $rows;
}

function getBeritaById(int $id): ?array
{
    $conn = getConnection();
    $stmt = mysqli_prepare($conn, "SELECT * FROM berita WHERE id = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    return $row ?: null;
}

function createBerita(string $judul, string $ringkasan, string $isi, string $statusKebenaran, string $status): int
{
    $conn = getConnection();
    $stmt = mysqli_prepare($conn, "INSERT INTO berita (judul, ringkasan, isi, status_kebenaran, status) VALUES (?, ?, ?, ?, ?)");
    mysqli_stmt_bind_param($stmt, 'sssss', $judul, $ringkasan, $isi, $statusKebenaran, $status);
    mysqli_stmt_execute($stmt);
    $id = (int) mysqli_insert_id($conn);
    mysqli_stmt_close($stmt);
    return $id;
}

function updateBerita(int $id, string $judul, string $ringkasan, string $isi, string $statusKebenaran, string $status): bool
{
    $conn = getConnection();
    $stmt = mysqli_prepare($conn, "UPDATE berita SET judul = ?, ringkasan = ?, isi = ?, status_kebenaran = ?, status = ? WHERE id = ?");
    mysqli_stmt_bind_param($stmt, 'sssssi', $judul, $ringkasan, $isi, $statusKebenaran, $status, $id);
    $success = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    return $success;
}

function deleteBerita(int $id): bool
{
    $conn = getConnection();
    $stmt = mysqli_prepare($conn, "DELETE FROM berita WHERE id = ?");
    mysqli_stmt_bind_param($stmt, 'i', $id);
    $success = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    return $success;
}