<?php
require_once __DIR__ . '/../includes/bootstrap.php';
requireAdminLogin();

 $isAjax = isset($_GET['ajax']);

// Handle Tambah / Edit
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isAdmin()) {
    $act = $_POST['act'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);
    $judul = cleanInput($_POST['judul'] ?? '');
    $ringkasan = cleanInput($_POST['ringkasan'] ?? '');
    $isi = cleanInput($_POST['isi'] ?? '');
    $status_kebenaran = cleanInput($_POST['status_kebenaran'] ?? 'hoaks');
    $status = cleanInput($_POST['status'] ?? 'aktif');

    if ($act === 'tambah') {
        createBerita($judul, $ringkasan, $isi, $status_kebenaran, $status);
        setFlash('success', 'Berita berhasil ditambahkan.');
    } elseif ($act === 'edit') {
        updateBerita($id, $judul, $ringkasan, $isi, $status_kebenaran, $status);
        setFlash('success', 'Berita berhasil diupdate.');
    }
    header('Location: ' . BASE_URL . '/dashboard/kelola_berita.php');
    exit;
}

// Handle Hapus
if (isset($_GET['act']) && $_GET['act'] === 'hapus' && isset($_GET['id']) && isAdmin()) {
    deleteBerita((int) $_GET['id']);
    setFlash('success', 'Berita berhasil dihapus.');
    header('Location: ' . BASE_URL . '/dashboard/kelola_berita.php');
    exit;
}

 $formData = null;
if (isset($_GET['act']) && $_GET['act'] === 'edit' && isset($_GET['id']) && isAdmin()) {
    $formData = getBeritaById((int) $_GET['id']);
}

 $q = trim($_GET['q'] ?? '');
 $filterStatusKebenaran = trim($_GET['kebenaran'] ?? '');
 $filterStatus = trim($_GET['status'] ?? '');

 $daftarBerita = getAllBeritaAdmin($q, $filterStatusKebenaran, $filterStatus);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kelola Berita Kasus - VR Learning</title>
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
        input, select, textarea { width: 100%; padding: 10px; border: 1px solid #cbd5e1; border-radius: 6px; box-sizing: border-box; margin-bottom: 15px; font-family: inherit; }
        .btn-submit { padding: 10px 20px; background: #2563eb; color: white; border: none; border-radius: 6px; cursor: pointer; font-weight: 600; }
        .btn-batal { padding: 10px 20px; background: #e2e8f0; color: #475569; border: none; border-radius: 6px; cursor: pointer; text-decoration: none; margin-left: 10px; }
        table { width: 100%; border-collapse: collapse; font-size: 14px; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #e2e8f0; }
        th { background: #f8fafc; color: #475569; }
        .action-link { color: #2563eb; text-decoration: none; font-weight: 500; font-size: 13px; }
        .action-delete { color: #dc2626; }
        .flash-success { background: #dcfce7; color: #166534; padding: 12px; border-radius: 6px; margin-bottom: 20px; border: 1px solid #bbf7d0; }
        .filter-bar { display: flex; gap: 10px; margin-bottom: 15px; align-items: center; }
        .filter-bar input, .filter-bar select { margin-bottom: 0; width: auto; }
        .filter-bar input[type="text"] { flex: 1; min-width: 160px; }
        .badge-truth { padding: 4px 10px; border-radius: 6px; font-size: 12px; font-weight: 700; }
        .truth-hoaks { background: #fee2e2; color: #b91c1c; }
        .truth-valid { background: #dcfce7; color: #166534; }
        .truth-phishing { background: #fef9c3; color: #854d0e; }
        .truth-kebocoran { background: #e0e7ff; color: #3730a3; }
    </style>
</head>
<body>
    <div class="navbar">
        <h3>VR Learning System</h3>
        <div>
            <a href="<?= BASE_URL ?>/dashboard/index.php">Dashboard</a>
            <a href="<?= BASE_URL ?>/auth/logout.php">Logout</a>
        </div>
    </div>

    <div class="container">
        <?php if (isset($_SESSION['flash_success'])): ?>
            <div class="flash-success"><?= $_SESSION['flash_success']; unset($_SESSION['flash_success']); ?></div>
        <?php endif; ?>

        <div class="flex-container">
            <!-- Form Tambah/Edit Berita -->
            <div class="form-panel">
                <h2><?= $formData ? 'Edit Berita Kasus' : 'Tambah Berita Kasus Baru' ?></h2>
                <form method="POST">
                    <input type="hidden" name="act" value="<?= $formData ? 'edit' : 'tambah' ?>">
                    <?php if ($formData): ?>
                        <input type="hidden" name="id" value="<?= $formData['id'] ?>">
                    <?php endif; ?>

                    <label>Judul Berita:</label>
                    <input type="text" name="judul" value="<?= escapeOutput($formData['judul'] ?? '') ?>" required>

                    <label>Ringkasan (Tampilan singkat):</label>
                    <input type="text" name="ringkasan" value="<?= escapeOutput($formData['ringkasan'] ?? '') ?>" required>

                    <label>Isi Konten Berita (Narasi yang dibaca peserta di Scene 4):</label>
                    <textarea name="isi" rows="8" required><?= escapeOutput($formData['isi'] ?? '') ?></textarea>

                    <label>Status Kebenaran (Ground Truth untuk Scene 6):</label>
                    <select name="status_kebenaran" required>
                        <option value="hoaks" <?= ($formData && $formData['status_kebenaran'] === 'hoaks') ? 'selected' : '' ?>>Hoaks</option>
                        <option value="phishing" <?= ($formData && $formData['status_kebenaran'] === 'phishing') ? 'selected' : '' ?>>Phishing</option>
                        <option value="kebocoran_data" <?= ($formData && $formData['status_kebenaran'] === 'kebocoran_data') ? 'selected' : '' ?>>Kebocoran Data</option>
                        <option value="valid" <?= ($formData && $formData['status_kebenaran'] === 'valid') ? 'selected' : '' ?>>Valid (Berita Asli)</option>
                    </select>

                    <label>Status Tampil:</label>
                    <select name="status">
                        <option value="aktif" <?= ($formData && $formData['status'] === 'aktif') ? 'selected' : '' ?>>Aktif</option>
                        <option value="nonaktif" <?= ($formData && $formData['status'] === 'nonaktif') ? 'selected' : '' ?>>Nonaktif</option>
                    </select>

                    <button type="submit" class="btn-submit">Simpan Berita</button>
                    <?php if ($formData): ?>
                        <a href="<?= BASE_URL ?>/dashboard/kelola_berita.php" class="btn-batal">Batal</a>
                    <?php endif; ?>
                </form>
            </div>

            <!-- Tabel Daftar Berita -->
            <div class="table-panel">
                <h2>Daftar Berita Kasus</h2>
                <form method="GET" action="" class="filter-bar">
                    <input type="text" name="q" value="<?= escapeOutput($q) ?>" placeholder="Cari judul, ringkasan, isi...">
                    <select name="kebenaran" onchange="this.form.submit()">
                        <option value="">Semua Kebenaran</option>
                        <option value="hoaks" <?= $filterStatusKebenaran === 'hoaks' ? 'selected' : '' ?>>Hoaks</option>
                        <option value="phishing" <?= $filterStatusKebenaran === 'phishing' ? 'selected' : '' ?>>Phishing</option>
                        <option value="kebocoran_data" <?= $filterStatusKebenaran === 'kebocoran_data' ? 'selected' : '' ?>>Kebocoran Data</option>
                        <option value="valid" <?= $filterStatusKebenaran === 'valid' ? 'selected' : '' ?>>Valid</option>
                    </select>
                    <select name="status" onchange="this.form.submit()">
                        <option value="">Semua Status</option>
                        <option value="aktif" <?= $filterStatus === 'aktif' ? 'selected' : '' ?>>Aktif</option>
                        <option value="nonaktif" <?= $filterStatus === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
                    </select>
                    <button type="submit" class="btn-submit">Cari</button>
                    <?php if ($q !== '' || $filterStatusKebenaran !== '' || $filterStatus !== ''): ?>
                        <a href="<?= BASE_URL ?>/dashboard/kelola_berita.php" class="btn-batal">Reset</a>
                    <?php endif; ?>
                </form>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Judul</th>
                            <th>Kebenaran</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($daftarBerita)): ?>
                            <tr><td colspan="5" style="text-align:center;">Belum ada berita.</td></tr>
                        <?php else: ?>
                            <?php foreach ($daftarBerita as $b): ?>
                            <tr>
                                <td><?= $b['id'] ?></td>
                                <td><strong><?= escapeOutput($b['judul']) ?></strong></td>
                                <td>
                                    <span class="badge-truth truth-<?= $b['status_kebenaran'] ?>">
                                        <?= ucfirst(str_replace('_', ' ', $b['status_kebenaran'])) ?>
                                    </span>
                                </td>
                                <td><?= ucfirst($b['status']) ?></td>
                                <td>
                                    <a href="?act=edit&id=<?= $b['id'] ?>" class="action-link">Edit</a> | 
                                    <a href="?act=hapus&id=<?= $b['id'] ?>" class="action-link action-delete" onclick="return confirm('Yakin hapus berita ini?')">Hapus</a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>