<?php
require_once __DIR__ . '/../includes/bootstrap.php';
requireAuthLogin();

 $isAjax = isset($_GET['ajax']);

// Handle Aksi Form (Tambah / Edit) - Hanya Admin
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isAdmin()) {
    $act = $_POST['act'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);
    $jenis_test_id = (int) ($_POST['jenis_test_id'] ?? 0);
    $kasus_id = (int) ($_POST['kasus_id'] ?? 0);
    // Indikator Facione hanya relevan utk Pretest. Jenis lain -> kosongkan (NULL).
    $jenisTesDipilih = getJenisTestById($jenis_test_id);
    $isPretest = $jenisTesDipilih && strtolower(trim($jenisTesDipilih['nama_jenis'])) === 'pretest';
    $indikator = $isPretest ? cleanInput($_POST['indikator'] ?? 'Interpretation') : '';
    $pertanyaan = cleanInput($_POST['pertanyaan'] ?? '');
    $pilihan_a = cleanInput($_POST['pilihan_a'] ?? '');
    $pilihan_b = cleanInput($_POST['pilihan_b'] ?? '');
    $pilihan_c = cleanInput($_POST['pilihan_c'] ?? '');
    $pilihan_d = cleanInput($_POST['pilihan_d'] ?? '');
    $jawaban_benar = cleanInput($_POST['jawaban_benar'] ?? '');
    $bobot_nilai = (float) ($_POST['bobot_nilai'] ?? 20.00);
    $status = cleanInput($_POST['status'] ?? 'aktif');

    if ($act === 'tambah') {
        createSoal($jenis_test_id, $kasus_id, $indikator, $pertanyaan, $pilihan_a, $pilihan_b, $pilihan_c, $pilihan_d, $jawaban_benar, $bobot_nilai, $status);
        setFlash('success', 'Soal berhasil ditambahkan.');
    } elseif ($act === 'edit') {
        updateSoal($id, $jenis_test_id, $kasus_id, $indikator, $pertanyaan, $pilihan_a, $pilihan_b, $pilihan_c, $pilihan_d, $jawaban_benar, $bobot_nilai, $status);
        setFlash('success', 'Soal berhasil diupdate.');
    }
    header('Location: ' . BASE_URL . '/dashboard/kelola_soal.php');
    exit;
}

// Handle Hapus - Hanya Admin
if (isset($_GET['act']) && $_GET['act'] === 'hapus' && isset($_GET['id']) && isAdmin()) {
    $id = (int) $_GET['id'];
    deleteSoal($id);
    setFlash('success', 'Soal berhasil dihapus.');
    header('Location: ' . BASE_URL . '/dashboard/kelola_soal.php');
    exit;
}

// Fungsi Render Form Soal
function renderSoalForm($formTitle, $formData, $isReadOnly, $daftarJenisTest, $daftarKasus, $indikatorList) {
    $readonlyAttr = $isReadOnly ? 'readonly' : '';
    $disabledAttr = $isReadOnly ? 'disabled' : '';
    ?>
    <h2><?= $formTitle ?></h2>
    <form method="POST" action="<?= BASE_URL ?>/dashboard/kelola_soal.php">
        <?php if ($formData): ?>
            <input type="hidden" name="act" value="edit">
            <input type="hidden" name="id" value="<?= $formData['id'] ?>">
        <?php else: ?>
            <input type="hidden" name="act" value="tambah">
        <?php endif; ?>
        <input type="hidden" name="is_readonly" value="<?= $isReadOnly ? '1' : '0' ?>">

        <label>Jenis Tes:</label>
        <select name="jenis_test_id" required <?= $disabledAttr ?>>
            <?php if (!$isReadOnly): ?><option value="">-- Pilih Jenis Tes --</option><?php endif; ?>
            <?php foreach ($daftarJenisTest as $jt): ?>
                <option value="<?= $jt['id'] ?>" data-ispretest="<?= (strtolower(trim($jt['nama_jenis'])) === 'pretest') ? '1' : '0' ?>" <?= ($formData && $formData['jenis_test_id'] == $jt['id']) ? 'selected' : '' ?>>
                    <?= escapeOutput($jt['nama_jenis']) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <label>Kasus VR Terkait:</label>
        <select name="kasus_id" <?= $disabledAttr ?>>
            <option value="0">-- Tanpa Kasus (Soal Mandiri) --</option>
            <?php foreach ($daftarKasus as $k): ?>
                <option value="<?= $k['id'] ?>" <?= ($formData && $formData['kasus_id'] == $k['id']) ? 'selected' : '' ?>>
                    <?= escapeOutput($k['judul']) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <div class="form-indikator">
        <label>Indikator Facione:</label>
        <select name="indikator" required <?= $disabledAttr ?>>
            <?php foreach ($indikatorList as $ind): ?>
                <option value="<?= $ind ?>" <?= ($formData && $formData['indikator'] === $ind) ? 'selected' : '' ?>>
                    <?= $ind ?>
                </option>
            <?php endforeach; ?>
        </select>
        </div>

        <label>Pertanyaan:</label>
        <textarea name="pertanyaan" rows="4" required <?= $readonlyAttr ?>><?= escapeOutput($formData['pertanyaan'] ?? '') ?></textarea>

        <label>Pilihan A:</label>
        <input type="text" name="pilihan_a" value="<?= escapeOutput($formData['pilihan_a'] ?? '') ?>" required <?= $readonlyAttr ?>>
        
        <label>Pilihan B:</label>
        <input type="text" name="pilihan_b" value="<?= escapeOutput($formData['pilihan_b'] ?? '') ?>" required <?= $readonlyAttr ?>>
        
        <label>Pilihan C:</label>
        <input type="text" name="pilihan_c" value="<?= escapeOutput($formData['pilihan_c'] ?? '') ?>" required <?= $readonlyAttr ?>>
        
        <label>Pilihan D:</label>
        <input type="text" name="pilihan_d" value="<?= escapeOutput($formData['pilihan_d'] ?? '') ?>" required <?= $readonlyAttr ?>>

        <div style="display: flex; gap: 15px;">
            <div style="flex: 1;">
                <label>Kunci Jawaban:</label>
                <select name="jawaban_benar" required <?= $disabledAttr ?>>
                    <option value="A" <?= ($formData && $formData['jawaban_benar'] === 'A') ? 'selected' : '' ?>>A</option>
                    <option value="B" <?= ($formData && $formData['jawaban_benar'] === 'B') ? 'selected' : '' ?>>B</option>
                    <option value="C" <?= ($formData && $formData['jawaban_benar'] === 'C') ? 'selected' : '' ?>>C</option>
                    <option value="D" <?= ($formData && $formData['jawaban_benar'] === 'D') ? 'selected' : '' ?>>D</option>
                </select>
            </div>
            <div style="flex: 1;">
                <label>Bobot Nilai:</label>
                <input type="number" step="0.01" name="bobot_nilai" value="<?= escapeOutput($formData['bobot_nilai'] ?? 20.00) ?>" required <?= $readonlyAttr ?>>
            </div>
        </div>

        <label>Status:</label>
        <select name="status" <?= $disabledAttr ?>>
            <option value="aktif" <?= ($formData && $formData['status'] === 'aktif') ? 'selected' : '' ?>>Aktif</option>
            <option value="nonaktif" <?= ($formData && $formData['status'] === 'nonaktif') ? 'selected' : '' ?>>Nonaktif</option>
        </select>

        <?php if (!$isReadOnly): ?>
            <button type="submit" class="btn-submit">Simpan Soal</button>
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
    $formTitle = 'Tambah Soal Baru';
    $daftarJenisTest = getActiveJenisTest();
    $daftarKasus = getAllKasus();
    $indikatorList = ['Interpretation', 'Analysis', 'Evaluation', 'Inference', 'Explanation'];

    if (isset($_GET['act']) && isset($_GET['id'])) {
        $id = (int) $_GET['id'];
        if ($_GET['act'] === 'lihat') {
            $formData = getSoalByIdAdmin($id);
            $isReadOnly = true;
            $formTitle = 'Detail Soal';
        } elseif ($_GET['act'] === 'edit' && isAdmin()) {
            $formData = getSoalByIdAdmin($id);
            $isReadOnly = false;
            $formTitle = 'Edit Soal';
        }
    } elseif (isset($_GET['act']) && $_GET['act'] === 'tambah' && isAdmin()) {
        $formTitle = 'Tambah Soal Baru';
    }
    
    renderSoalForm($formTitle, $formData, $isReadOnly, $daftarJenisTest, $daftarKasus, $indikatorList);
    exit;
}

// Load Data Halaman Utama
 $daftarSoal = getAllSoalAdmin();
 $daftarJenisTest = getActiveJenisTest();
 $daftarKasus = getAllKasus();
 $indikatorList = ['Interpretation', 'Analysis', 'Evaluation', 'Inference', 'Explanation'];
 // Filter bank soal (search + jenis tes)
$q = trim($_GET['q'] ?? '');
$filterJenis = (int) ($_GET['jenis'] ?? 0);

if ($q !== '' || $filterJenis > 0) {
    $daftarSoal = array_values(array_filter($daftarSoal, function ($s) use ($q, $filterJenis) {
        if ($filterJenis > 0 && (int) ($s['jenis_test_id'] ?? 0) !== $filterJenis) {
            return false;
        }
        if ($q !== '') {
            $haystack = implode(' ', [
                $s['id'] ?? '',
                $s['pertanyaan'] ?? '',
                $s['pilihan_a'] ?? '', $s['pilihan_b'] ?? '',
                $s['pilihan_c'] ?? '', $s['pilihan_d'] ?? '',
                $s['kasus_judul'] ?? '',
                $s['indikator'] ?? '',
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
    <title>Kelola Bank Soal - VR Learning</title>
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
        .badge-indikator { background: #eff6ff; color: #1d4ed8; padding: 3px 8px; border-radius: 4px; font-size: 12px; }
        .badge-kasus { background: #fef9c3; color: #854d0e; padding: 3px 8px; border-radius: 4px; font-size: 12px; }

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
                    <?php renderSoalForm('Tambah Soal Baru', null, false, $daftarJenisTest, $daftarKasus, $indikatorList); ?>
                <?php endif; ?>
            </div>

            <!-- Tabel Daftar Soal -->
            <div class="table-panel">
                <h2>Bank Soal</h2>
                    <form method="GET" action="" class="filter-bar">
                        <input type="text" name="q" value="<?= escapeOutput($q) ?>" placeholder="Cari pertanyaan, pilihan, kasus...">
                        <select name="jenis" onchange="this.form.submit()">
                            <option value="0">Semua Jenis Tes</option>
                            <?php foreach ($daftarJenisTest as $jt): ?>
                                <option value="<?= (int) $jt['id'] ?>" <?= $filterJenis === (int) $jt['id'] ? 'selected' : '' ?>>
                                    <?= escapeOutput($jt['nama_jenis']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" class="btn-submit">Cari</button>
                        <?php if ($q !== '' || $filterJenis > 0): ?>
                            <a href="<?= BASE_URL ?>/dashboard/kelola_soal.php" class="btn-batal">Reset</a>
                        <?php endif; ?>
                    </form>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Jenis Tes</th>
                            <th>Kasus / Indikator</th>
                            <th>Pertanyaan</th>
                            <th>Jawaban</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($daftarSoal)): ?>
                            <tr><td colspan="6" style="text-align:center;">Belum ada soal.</td></tr>
                        <?php else: ?>
                            <?php foreach ($daftarSoal as $s): ?>
                            <tr>
                                <td><?= $s['id'] ?></td>
                                <td><?= escapeOutput($s['nama_jenis']) ?></td>
                                <td>
                                    <span class="badge-indikator"><?= escapeOutput($s['indikator']) ?></span><br>
                                    <?php if (!empty($s['kasus_judul'])): ?>
                                        <span class="badge-kasus"><?= escapeOutput(substr($s['kasus_judul'], 0, 20)) ?>...</span>
                                    <?php else: ?>
                                        <span style="font-size:11px; color:#94a3b8;">Mandiri</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= escapeOutput(substr($s['pertanyaan'], 0, 40)) ?>...</td>
                                <td><strong><?= $s['jawaban_benar'] ?></strong></td>
                                <td>
                                    <?php if (isAdmin()): ?>
                                        <a href="#" class="action-link btn-quick-view" data-id="<?= $s['id'] ?>" data-act="edit">Edit</a> | 
                                        <a href="?act=hapus&id=<?= $s['id'] ?>" class="action-link action-delete" onclick="return confirm('Yakin hapus?')">Hapus</a>
                                    <?php else: ?>
                                        <a href="#" class="action-link btn-quick-view" data-id="<?= $s['id'] ?>" data-act="lihat">Lihat Detail</a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Script AJAX Soal -->
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const formContainer = document.getElementById('form-panel-container');
        const isAdmin = <?= isAdmin() ? 'true' : 'false' ?>;

        // Indikator Facione hanya tampil utk Jenis Tes "Pretest".
        function setupIndikatorToggle(containerEl) {
            const jtSelect = containerEl.querySelector('select[name="jenis_test_id"]');
            const indWrap = containerEl.querySelector('.form-indikator');
            if (!jtSelect || !indWrap) return;

            const readonlyHidden = containerEl.querySelector('input[name="is_readonly"]');
            const isReadOnly = readonlyHidden ? readonlyHidden.value === '1' : false;

            function apply() {
                const opt = jtSelect.options ? jtSelect.options[jtSelect.selectedIndex] : null;
                const isPretest = opt ? opt.getAttribute('data-ispretest') === '1' : false;
                indWrap.style.display = isPretest ? 'block' : 'none';
                const sel = indWrap.querySelector('select[name="indikator"]');
                if (sel) sel.disabled = isReadOnly || !isPretest;
            }

            jtSelect.addEventListener('change', apply);
            apply();
        }

        function loadForm(act, id) {
            let url = '?ajax=1&act=' + act;
            if (id) url += '&id=' + id;

            formContainer.innerHTML = '<p style="color:#64748b;">Memuat form...</p>';
            formContainer.style.display = 'block';

            fetch(url)
                .then(response => response.text())
                .then(html => {
                    formContainer.innerHTML = html;
                    setupIndikatorToggle(formContainer);
                    formContainer.scrollIntoView({ behavior: 'smooth', block: 'start' });
                });
        }

        document.querySelectorAll('.btn-quick-view').forEach(button => {
            button.addEventListener('click', function(e) {
                e.preventDefault();
                const id = this.getAttribute('data-id');
                const act = this.getAttribute('data-act');
                loadForm(act, id);
            });
        });

        // Form awal (load langsung di panel) — inisialisasi toggel indikator
        setupIndikatorToggle(formContainer);

        formContainer.addEventListener('click', function(e) {
            if (e.target.classList.contains('btn-close-detail')) {
                e.preventDefault();
                if (isAdmin) {
                    loadForm('tambah', null);
                } else {
                    formContainer.style.display = 'none';
                    formContainer.innerHTML = '';
                }
            } else if (e.target.classList.contains('btn-cancel-ajax')) {
                e.preventDefault();
                loadForm('tambah', null);
            }
        });
    });
    </script>
</body>
</html>