<?php
// ============================================
// kategori.php - CRUD Kategori
// Kantin Gracia POS System
// ============================================

session_start();
if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit; }

require_once 'koneksi.php';
$page_title = 'Manajemen Kategori';

$errors = [];
$edit_data = null;

// ============================================
// PROSES TAMBAH / EDIT KATEGORI
// ============================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action    = $_POST['action'] ?? 'tambah';
    $nama      = bersihkan($_POST['nama_kategori'] ?? '');
    $deskripsi = bersihkan($_POST['deskripsi'] ?? '');
    $edit_id   = (int)($_POST['edit_id'] ?? 0);

    if (empty($nama)) {
        $errors[] = 'Nama kategori wajib diisi!';
    }

    if (empty($errors)) {
        if ($action === 'edit' && $edit_id) {
            // Update kategori
            $stmt = $koneksi->prepare("UPDATE kategori SET nama_kategori=?, deskripsi=? WHERE id_kategori=?");
            $stmt->bind_param("ssi", $nama, $deskripsi, $edit_id);
            if ($stmt->execute()) {
                setFlash('success', "Kategori \"$nama\" berhasil diperbarui!");
            } else {
                setFlash('danger', 'Gagal memperbarui kategori!');
            }
            $stmt->close();
        } else {
            // Tambah kategori baru
            $stmt = $koneksi->prepare("INSERT INTO kategori (nama_kategori, deskripsi) VALUES (?, ?)");
            $stmt->bind_param("ss", $nama, $deskripsi);
            if ($stmt->execute()) {
                setFlash('success', "Kategori \"$nama\" berhasil ditambahkan!");
            } else {
                setFlash('danger', 'Gagal menambahkan kategori!');
            }
            $stmt->close();
        }
        header("Location: kategori.php");
        exit;
    }
}

// ============================================
// PROSES HAPUS KATEGORI
// ============================================
if (isset($_GET['hapus'])) {
    $hapus_id = (int)$_GET['hapus'];
    
    // Cek apakah kategori digunakan produk
    $cek = $koneksi->query("SELECT COUNT(*) as total FROM produk WHERE id_kategori=$hapus_id")->fetch_assoc();
    
    if ($cek['total'] > 0) {
        setFlash('danger', "Tidak dapat menghapus! Kategori ini digunakan oleh {$cek['total']} produk.");
    } else {
        $stmt = $koneksi->prepare("DELETE FROM kategori WHERE id_kategori=?");
        $stmt->bind_param("i", $hapus_id);
        if ($stmt->execute()) {
            setFlash('success', 'Kategori berhasil dihapus!');
        } else {
            setFlash('danger', 'Gagal menghapus kategori!');
        }
        $stmt->close();
    }
    header("Location: kategori.php");
    exit;
}

// Ambil data untuk edit
if (isset($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];
    $stmt = $koneksi->prepare("SELECT * FROM kategori WHERE id_kategori=?");
    $stmt->bind_param("i", $edit_id);
    $stmt->execute();
    $edit_data = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

// Ambil semua kategori dengan jumlah produk
$kategori_list = $koneksi->query("
    SELECT k.*, COUNT(p.id_produk) as jumlah_produk 
    FROM kategori k 
    LEFT JOIN produk p ON k.id_kategori = p.id_kategori 
    GROUP BY k.id_kategori 
    ORDER BY k.id_kategori DESC
");

include 'includes/header.php';
?>

<!-- Flash Message -->
<?php $flash = getFlash(); if ($flash): ?>
<div class="alert alert-<?= $flash['type'] ?> alert-dismissible">
    <i class="fas fa-<?= $flash['type'] === 'success' ? 'check-circle' : 'exclamation-circle' ?>"></i>
    <?= htmlspecialchars($flash['message']) ?>
    <button onclick="this.parentElement.remove()"><i class="fas fa-times"></i></button>
</div>
<?php endif; ?>

<!-- ============ PAGE HEADER ============ -->
<div class="page-header">
    <div>
        <h2>Manajemen Kategori</h2>
        <p>Kelola kategori produk kantin</p>
    </div>
</div>

<div class="two-column-layout">

    <!-- ============ FORM KATEGORI ============ -->
    <div class="form-side">
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-<?= $edit_data ? 'edit' : 'plus-circle' ?>"></i> 
                    <?= $edit_data ? 'Edit Kategori' : 'Tambah Kategori' ?>
                </h3>
            </div>
            <div class="card-body">

                <?php if (!empty($errors)): ?>
                <div class="alert alert-danger">
                    <?php foreach ($errors as $err): ?>
                        <p><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($err) ?></p>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>

                <form method="POST" class="form-modern">
                    <input type="hidden" name="action" value="<?= $edit_data ? 'edit' : 'tambah' ?>">
                    <?php if ($edit_data): ?>
                    <input type="hidden" name="edit_id" value="<?= $edit_data['id_kategori'] ?>">
                    <?php endif; ?>

                    <div class="form-group">
                        <label><i class="fas fa-tag"></i> Nama Kategori <span class="required">*</span></label>
                        <input type="text" name="nama_kategori" class="form-control"
                               placeholder="Contoh: Makanan, Minuman, Snack..."
                               value="<?= htmlspecialchars($edit_data['nama_kategori'] ?? $_POST['nama_kategori'] ?? '') ?>"
                               required>
                    </div>

                    <div class="form-group">
                        <label><i class="fas fa-align-left"></i> Deskripsi (Opsional)</label>
                        <textarea name="deskripsi" class="form-control" rows="3"
                                  placeholder="Deskripsi singkat kategori ini..."><?= htmlspecialchars($edit_data['deskripsi'] ?? $_POST['deskripsi'] ?? '') ?></textarea>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary btn-full">
                            <i class="fas fa-<?= $edit_data ? 'save' : 'plus' ?>"></i>
                            <?= $edit_data ? 'Simpan Perubahan' : 'Tambah Kategori' ?>
                        </button>
                        <?php if ($edit_data): ?>
                        <a href="kategori.php" class="btn btn-secondary btn-full">
                            <i class="fas fa-times"></i> Batal Edit
                        </a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- ============ TABEL KATEGORI ============ -->
    <div class="table-side">
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-list"></i> Daftar Kategori
                    <span class="badge-count"><?= $kategori_list->num_rows ?> kategori</span>
                </h3>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Nama Kategori</th>
                                <th>Deskripsi</th>
                                <th>Produk</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($kategori_list->num_rows > 0): ?>
                                <?php $no = 1; while ($row = $kategori_list->fetch_assoc()): ?>
                                <tr class="<?= ($edit_data && $edit_data['id_kategori'] == $row['id_kategori']) ? 'row-highlight' : '' ?>">
                                    <td><?= $no++ ?></td>
                                    <td>
                                        <div class="kat-name">
                                            <div class="kat-icon">
                                                <i class="fas fa-tag"></i>
                                            </div>
                                            <strong><?= htmlspecialchars($row['nama_kategori']) ?></strong>
                                        </div>
                                    </td>
                                    <td><small class="text-muted"><?= $row['deskripsi'] ? htmlspecialchars(substr($row['deskripsi'], 0, 40)) . '...' : '-' ?></small></td>
                                    <td>
                                        <span class="badge-count"><?= $row['jumlah_produk'] ?> produk</span>
                                    </td>
                                    <td>
                                        <div class="action-btns">
                                            <a href="kategori.php?edit=<?= $row['id_kategori'] ?>" 
                                               class="btn-action btn-edit" title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <a href="kategori.php?hapus=<?= $row['id_kategori'] ?>" 
                                               class="btn-action btn-delete" title="Hapus"
                                               onclick="return confirmDelete('<?= htmlspecialchars($row['nama_kategori']) ?>')">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5">
                                        <div class="empty-state">
                                            <i class="fas fa-tags"></i>
                                            <h3>Belum Ada Kategori</h3>
                                            <p>Tambahkan kategori pertama di form sebelah kiri</p>
                                        </div>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>