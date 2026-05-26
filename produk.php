<?php
// ============================================
// produk.php - CRUD Produk
// Kantin Gracia POS System
// ============================================

session_start();
if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit; }

require_once 'koneksi.php';
$page_title = 'Manajemen Produk';

// Ambil semua kategori untuk filter
$kategori_list = $koneksi->query("SELECT * FROM kategori ORDER BY nama_kategori ASC");

// Parameter pencarian & filter
$search = bersihkan($_GET['search'] ?? '');
$filter_kat = (int)($_GET['kategori'] ?? 0);

// Query produk dengan pencarian dan filter
$where = "WHERE 1=1";
if ($search) $where .= " AND p.nama_produk LIKE '%" . $koneksi->real_escape_string($search) . "%'";
if ($filter_kat) $where .= " AND p.id_kategori = $filter_kat";

$produk_list = $koneksi->query("SELECT p.*, k.nama_kategori FROM produk p LEFT JOIN kategori k ON p.id_kategori = k.id_kategori $where ORDER BY p.id_produk DESC");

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
        <h2>Daftar Produk</h2>
        <p>Kelola semua produk kantin dengan mudah</p>
    </div>
    <a href="tambah_produk.php" class="btn btn-primary">
        <i class="fas fa-plus"></i> Tambah Produk
    </a>
</div>

<!-- ============ FILTER & SEARCH ============ -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="filter-form">
            <div class="filter-group">
                <div class="search-box">
                    <i class="fas fa-search"></i>
                    <input type="text" name="search" placeholder="Cari nama produk..." 
                           value="<?= htmlspecialchars($search) ?>">
                </div>
                <select name="kategori" class="form-select">
                    <option value="">Semua Kategori</option>
                    <?php 
                    $kategori_list->data_seek(0);
                    while ($kat = $kategori_list->fetch_assoc()): ?>
                        <option value="<?= $kat['id_kategori'] ?>" <?= $filter_kat == $kat['id_kategori'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($kat['nama_kategori']) ?>
                        </option>
                    <?php endwhile; ?>
                </select>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-filter"></i> Filter
                </button>
                <?php if ($search || $filter_kat): ?>
                <a href="produk.php" class="btn btn-secondary">
                    <i class="fas fa-times"></i> Reset
                </a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<!-- ============ TABEL PRODUK ============ -->
<div class="card">
    <div class="card-header">
        <h3><i class="fas fa-list"></i> Data Produk 
            <span class="badge-count"><?= $produk_list->num_rows ?> produk</span>
        </h3>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Gambar</th>
                        <th>Nama Produk</th>
                        <th>Kategori</th>
                        <th>Harga</th>
                        <th>Stok</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($produk_list->num_rows > 0): ?>
                        <?php $no = 1; while ($row = $produk_list->fetch_assoc()): ?>
                        <tr>
                            <td><?= $no++ ?></td>
                            <td>
                                <?php if ($row['gambar'] && file_exists('uploads/' . $row['gambar'])): ?>
                                    <img src="uploads/<?= htmlspecialchars($row['gambar']) ?>" 
                                         class="product-thumb" alt="<?= htmlspecialchars($row['nama_produk']) ?>">
                                <?php else: ?>
                                    <div class="product-thumb-placeholder">
                                        <i class="fas fa-image"></i>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <strong><?= htmlspecialchars($row['nama_produk']) ?></strong>
                                <br><small class="text-muted">ID: #<?= $row['id_produk'] ?></small>
                            </td>
                            <td>
                                <span class="badge-category"><?= htmlspecialchars($row['nama_kategori'] ?? 'Tanpa Kategori') ?></span>
                            </td>
                            <td><strong class="text-primary"><?= formatRupiah($row['harga']) ?></strong></td>
                            <td>
                                <span class="badge-stok <?= $row['stok'] == 0 ? 'badge-danger' : ($row['stok'] < 10 ? 'badge-warning' : 'badge-success') ?>">
                                    <?= $row['stok'] ?> pcs
                                </span>
                            </td>
                            <td>
                                <div class="action-btns">
                                    <a href="edit_produk.php?id=<?= $row['id_produk'] ?>" 
                                       class="btn-action btn-edit" title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="hapus_produk.php?id=<?= $row['id_produk'] ?>" 
                                       class="btn-action btn-delete" 
                                       title="Hapus"
                                       onclick="return confirmDelete('<?= htmlspecialchars($row['nama_produk']) ?>')">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7">
                                <div class="empty-state">
                                    <i class="fas fa-box-open"></i>
                                    <h3>Belum Ada Produk</h3>
                                    <p>Tambahkan produk pertama Anda sekarang!</p>
                                    <a href="tambah_produk.php" class="btn btn-primary">
                                        <i class="fas fa-plus"></i> Tambah Produk
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>