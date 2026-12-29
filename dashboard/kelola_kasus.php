<?php
require_once __DIR__ . '/../includes/bootstrap.php';
requireAuthLogin();

 $isAjax = isset($_GET['ajax']);

// Handle Aksi Form (Tambah / Edit) - Hanya Admin
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isAdmin()) {
    $act = $_POST['act'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);
    $jenis_test_id = (int) ($_POST['jenis_test_id'] ?? 0);
    $judul = cleanInput($_POST['judul'] ?? '');
    $konten = cleanInput($_POST['konten'] ?? '');
    $urutan = (int) ($_POST['urutan'] ?? 1);
    $status = cleanInput($_POST['status'] ?? 'aktif');

    if ($act === 'tambah') {
        createKasus($jenis_test_id, $judul, $konten, $urutan, $status);
        setFlash('success', 'Kasus berhasil ditambahkan.');
    } elseif ($act === 'edit') {
        updateKasus($id, $jenis_test_id, $judul, $konten, $urutan, $status);
        setFlash('success', 'Kasus berhasil diupdate.');
    }
    header('Location: ' . BASE_URL . '/dashboard/kelola_kasus.php');
    exit;
}

// Handle Hapus - Hanya Admin
if (isset($_GET['act']) && $_GET['act'] === 'hapus' && isset($_GET['id']) && isAdmin()) {
    deleteKasus((int) $_GET['id']);
    setFlash('success', 'Kasus berhasil dihapus.');
    header('Location: ' . BASE_URL . '/dashboard/kelola_kasus.php');
    exit;
}

// Fungsi Render Form (Digunakan bersama oleh AJAX & Halaman Utama)
function renderKasusForm($formTitle, $formData, $isReadOnly, $daftarJenisTest) {
    $readonlyAttr = $isReadOnly ? 'readonly' : '';
    $disabledAttr = $isReadOnly ? 'disabled' : '';
    ?>
    <h2><?= $formTitle ?></h2>
    <form method="POST" action="<?= BASE_URL ?>/dashboard/kelola_kasus.php">
        <?php if ($formData): ?>
            <input type="hidden" name="act" value="edit">
            <input type="hidden" name="id" value="<?= $formData['id'] ?>">
        <?php else: ?>
            <input type="hidden" name="act" value="tambah">
        <?php endif; ?>

        <label>Jenis Tes:</label>
        <select name="jenis_test_id" required <?= $disabledAttr ?>>
            <?php if (!$isReadOnly): ?><option value="">-- Pilih Jenis Tes --</option><?php endif; ?>
            <?php foreach ($daftarJenisTest as $jt): ?>
                <option value="<?= $jt['id'] ?>" <?= ($formData && $formData['jenis_test_id'] == $jt['id']) ? 'selected' : '' ?>>
                    <?= escapeOutput($jt['nama_jenis']) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <label>Judul Kasus:</label>
        <input type="text" name="judul" value="<?= escapeOutput($formData['judul'] ?? '') ?>" required <?= $readonlyAttr ?>>

        <label>Konten Narasi VR:</label>
        <textarea name="konten" rows="6" required <?= $readonlyAttr ?>><?= escapeOutput($formData['konten'] ?? '') ?></textarea>

        <label>Urutan Tampil:</label>
        <input type="number" name="urutan" value="<?= escapeOutput($formData['urutan'] ?? 1) ?>" min="1" required <?= $readonlyAttr ?>>

        <label>Status:</label>
        <select name="status" <?= $disabledAttr ?>>
            <option value="aktif" <?= ($formData && $formData['status'] === 'aktif') ? 'selected' : '' ?>>Aktif</option>
            <option value="nonaktif" <?= ($formData && $formData['status'] === 'nonaktif') ? 'selected' : '' ?>>Nonaktif</option>
        </select>

        <?php if (!$isReadOnly): ?>
            <button type="submit" class="btn-submit">Simpan</button>
            <button type="button" class="btn-batal btn-cancel-ajax">Batal</button>
        <?php else: ?>
            <button type="button" class="btn-batal btn-close-detail">← Tutup Detail</button>
        <?php endif; ?>
    </form>
    <?php
}

// Handle AJAX Request
if ($isAjax) {
    $formData = null;
    $isReadOnly = false;
    $formTitle = 'Tambah Kasus Baru';
    $daftarJenisTest = getActiveJenisTest();

    if (isset($_GET['act']) && isset($_GET['id'])) {
        $id = (int) $_GET['id'];
        if ($_GET['act'] === 'lihat') {
            $formData = getKasusById($id);
            $isReadOnly = true;
            $formTitle = 'Detail Kasus';
        } elseif ($_GET['act'] === 'edit' && isAdmin()) {
            $formData = getKasusById($id);
            $isReadOnly = false;
            $formTitle = 'Edit Kasus';
        }
    } elseif (isset($_GET['act']) && $_GET['act'] === 'tambah' && isAdmin()) {
        $formTitle = 'Tambah Kasus Baru';
    }
    
    renderKasusForm($formTitle, $formData, $isReadOnly, $daftarJenisTest);
    exit; // Hentikan eksekusi agar layout utama tidak ikut tercetak
}

// Load Data untuk Halaman Utama
 $daftarKasus = getAllKasus();
 $daftarJenisTest = getActiveJenisTest();
 // Filter daftar kasus (search + jenis tes + status)
$q = trim($_GET['q'] ?? '');
$filterJenis = (int) ($_GET['jenis'] ?? 0);
$filterStatus = trim($_GET['status'] ?? '');

if ($q !== '' || $filterJenis > 0 || $filterStatus !== '') {
    $daftarKasus = array_values(array_filter($daftarKasus, function ($k) use ($q, $filterJenis, $filterStatus) {
        if ($filterJenis > 0 && (int) ($k['jenis_test_id'] ?? 0) !== $filterJenis) {
            return false;
        }
        if ($filterStatus !== '' && $filterStatus !== 'semua' && ($k['status'] ?? '') !== $filterStatus) {
            return false;
        }
        if ($q !== '') {
            $haystack = implode(' ', [
                $k['id'] ?? '',
                $k['judul'] ?? '',
                $k['konten'] ?? '',
                $k['nama_jenis'] ?? '',
            ]);
            if (mb_stripos($haystack, $q) === false) {
                return false;
            }
        }
        return true;
    }));
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kelola Kasus VR - VR Learning</title>
    <style>
        body { font-family: 'Segoe UI', sans-serif; background: #f4f6f9; margin: 0; }
        .navbar { background: #1e293b; color: white; padding: 15px 30px; display: flex; justify-content: space-between; align-items: center; }
        .navbar h3 { margin: 0; font-size: 18px; }
        .navbar a { color: #94a3b8; text-decoration: none; margin-left: 15px; font-size: 14px; }
        .navbar a:hover { color: white; }
        .container { padding: 30px; }
        .flex-container { display: flex; gap: 30px; }
        .form-panel { flex: 1; background: white; padding: 25px; border-radius: 8px; box-shadow: 0 2px 5px rgba(0,0,0,0.05); align-self: flex-start; }
        .table-panel { flex: 2; background: white; padding: 25px; border-radius: 8px; box-shadow: 0 2px 5px rgba(0,0,0,0.05); }
        h2 { margin-top: 0; color: #1e293b; font-size: 22px; border-bottom: 2px solid #e2e8f0; padding-bottom: 10px; }
        label { display: block; margin-bottom: 5px; font-weight: 600; font-size: 14px; color: #475569; }
        input, select, textarea { width: 100%; padding: 10px; border: 1px solid #cbd5e1; border-radius: 6px; box-sizing: border-box; margin-bottom: 15px; font-family: inherit; background: #fff; }
        input[readonly], select[disabled], textarea[readonly] { background: #f1f5f9; color: #64748b; cursor: not-allowed; border: 1px solid #e2e8f0; }
        textarea { resize: vertical; }
        .btn-submit { padding: 10px 20px; background: #2563eb; color: white; border: none; border-radius: 6px; cursor: pointer; font-weight: 600; }
        .btn-submit:hover { background: #1d4ed8; }
        .btn-batal { padding: 10px 20px; background: #e2e8f0; color: #475569; border: none; border-radius: 6px; cursor: pointer; text-decoration: none; margin-left: 10px; }
        table { width: 100%; border-collapse: collapse; font-size: 14px; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #e2e8f0; }
        th { background: #f8fafc; color: #475569; }
        .action-link { color: #2563eb; text-decoration: none; font-weight: 500; font-size: 13px; cursor: pointer; }
        .action-link:hover { text-decoration: underline; }
        .action-delete { color: #dc2626; }
        .flash-success { background: #dcfce7; color: #166534; padding: 12px; border-radius: 6px; margin-bottom: 20px; border: 1px solid #bbf7d0; }
        .filter-bar { display: flex; gap: 10px; margin-bottom: 15px; align-items: center; }
        .filter-bar input, .filter-bar select { margin-bottom: 0; width: auto; }
        .filter-bar input[type="text"] { flex: 1; min-width: 160px; }
    </style>
</head>
<body>
    <div class="navbar">
        <h3>VR Learning System</h3>
        <div>
            <a href="<?= BASE_URL ?>/dashboard/index.php">Dashboard</a>
            <a href="<?= BASE_URL ?>/dashboard/data_peserta.php">Data Peserta</a>
            <a href="<?= BASE_URL ?>/auth/logout.php">Logout</a>
        </div>
    </div>

    <div class="container">
    <?php if (isset($_SESSION['flash_success'])): ?>
        <div class="flash-success"><?= $_SESSION['flash_success']; unset($_SESSION['flash_success']); ?></div>
    <?php endif; ?>

    <div class="flex-container">
        
        <!-- Panel Form Dinamis -->
        <div id="form-panel-container" class="form-panel">
            <?php if (isAdmin()): ?>
                <?php renderKasusForm('Tambah Kasus Baru', null, false, $daftarJenisTest); ?>
            <?php endif; ?>
        </div>

        <!-- Tabel Daftar Kasus -->
        <div class="table-panel">
            <h2>Daftar Kasus Simulasi</h2>
                <form method="GET" action="" class="filter-bar">
                    <input type="text" name="q" value="<?= escapeOutput($q) ?>" placeholder="Cari judul, narasi, jenis tes...">
                    <select name="jenis" onchange="this.form.submit()">
                        <option value="0">Semua Jenis Tes</option>
                        <?php foreach ($daftarJenisTest as $jt): ?>
                            <option value="<?= (int) $jt['id'] ?>" <?= $filterJenis === (int) $jt['id'] ? 'selected' : '' ?>>
                                <?= escapeOutput($jt['nama_jenis']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <select name="status" onchange="this.form.submit()">
                        <option value="">Semua Status</option>
                        <option value="aktif" <?= $filterStatus === 'aktif' ? 'selected' : '' ?>>Aktif</option>
                        <option value="nonaktif" <?= $filterStatus === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
                    </select>
                    <button type="submit" class="btn-submit">Cari</button>
                    <?php if ($q !== '' || $filterJenis > 0 || $filterStatus !== ''): ?>
                        <a href="<?= BASE_URL ?>/dashboard/kelola_kasus.php" class="btn-batal">Reset</a>
                    <?php endif; ?>
                </form>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Jenis Tes</th>
                        <th>Judul</th>
                        <th>Urutan</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($daftarKasus)): ?>
                        <tr><td colspan="6" style="text-align:center;">Belum ada kasus.</td></tr>
                    <?php else: ?>
                        <?php foreach ($daftarKasus as $k): ?>
                        <tr>
                            <td><?= $k['id'] ?></td>
                            <td><?= escapeOutput($k['nama_jenis']) ?></td>
                            <td><?= escapeOutput($k['judul']) ?></td>
                            <td><?= $k['urutan'] ?></td>
                            <td><?= ucfirst($k['status']) ?></td>
                            <td>
                                <?php if (isAdmin()): ?>
                                    <a href="#" class="action-link btn-quick-view" data-id="<?= $k['id'] ?>" data-act="edit">Edit</a> | 
                                    <a href="?act=hapus&id=<?= $k['id'] ?>" class="action-link action-delete" onclick="return confirm('Yakin hapus kasus ini?')">Hapus</a>
                                <?php else: ?>
                                    <a href="#" class="action-link btn-quick-view" data-id="<?= $k['id'] ?>" data-act="lihat">Lihat Detail</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- PANEL BUKTI KASUS (Muncul saat Edit Kasus) -->
    <div id="evidence-panel" style="display:none; margin-top: 30px; background: white; padding: 25px; border-radius: 8px; box-shadow: 0 2px 5px rgba(0,0,0,0.05);">
        <h2 style="border-bottom: 2px solid #e2e8f0; padding-bottom: 10px;">Kelola Bukti Virtual (Evidence) - <span id="evidence-kasus-title"></span></h2>
        <div id="evidence-list-container">
            <!-- Diisi via AJAX -->
        </div>
    </div>
</div>

<!-- Script AJAX -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const formContainer = document.getElementById('form-panel-container');
    const evidencePanel = document.getElementById('evidence-panel');
    const evidenceTitle = document.getElementById('evidence-kasus-title');
    const evidenceList = document.getElementById('evidence-list-container');
    const isAdmin = <?= isAdmin() ? 'true' : 'false' ?>;

    function loadForm(act, id) {
        let url = '?ajax=1&act=' + act;
        if (id) url += '&id=' + id;

        formContainer.innerHTML = '<p style="color:#64748b;">Memuat form...</p>';
        formContainer.style.display = 'block';

        fetch(url)
            .then(response => response.text())
            .then(html => {
                formContainer.innerHTML = html;
                formContainer.scrollIntoView({ behavior: 'smooth', block: 'start' });
                
                // Jika ini mode Edit, tampilkan panel Bukti
                if (act === 'edit' && id) {
                    loadEvidencePanel(id);
                } else {
                    evidencePanel.style.display = 'none'; // Sembunyikan jika tambah baru
                }
            });
    }

    function loadEvidencePanel(kasusId) {
        evidencePanel.style.display = 'block';
        evidenceList.innerHTML = '<p>Memuat bukti...</p>';
        
        // Untuk sementara tampilkan pesan, nanti kita buat AJAX-nya
        evidenceList.innerHTML = `
            <p style="color:#64748b; font-size:14px;">Fitur pengelolaan bukti untuk Kasus ID: ${kasusId} akan diimplementasikan di langkah berikutnya.</p>
            <p style="color:#64748b; font-size:14px;">Admin dapat menambahkan Screenshot Chat, Link Palsu, dll di sini.</p>
        `;
    }

    // Event listener untuk tombol Edit / Lihat Detail
    document.querySelectorAll('.btn-quick-view').forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            const id = this.getAttribute('data-id');
            const act = this.getAttribute('data-act');
            loadForm(act, id);
        });
    });

    // Event listener untuk tombol Batal / Tutup Detail di dalam Form
    formContainer.addEventListener('click', function(e) {
        if (e.target.classList.contains('btn-close-detail')) {
            e.preventDefault();
            if (isAdmin) {
                loadForm('tambah', null);
            } else {
                formContainer.style.display = 'none';
                formContainer.innerHTML = '';
            }
            evidencePanel.style.display = 'none'; // Tutup panel bukti juga
        } else if (e.target.classList.contains('btn-cancel-ajax')) {
            e.preventDefault();
            loadForm('tambah', null);
            evidencePanel.style.display = 'none';
        }
    });
});
</script>
</body>
</html>