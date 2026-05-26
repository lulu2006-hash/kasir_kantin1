<?php
// ============================================
// transaksi.php - CRUD Transaksi
// Kantin Gracia POS System
// ============================================

session_start();
if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit; }

require_once 'koneksi.php';
$page_title = 'Kasir & Transaksi';

// ============================================
// PROSES SIMPAN TRANSAKSI (AJAX / POST)
// ============================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'simpan_transaksi') {
    header('Content-Type: application/json');
    
    $items = json_decode($_POST['items'] ?? '[]', true);
    $bayar = (float)($_POST['bayar'] ?? 0);
    $total = (float)($_POST['total'] ?? 0);
    
    if (empty($items)) {
        echo json_encode(['success' => false, 'message' => 'Keranjang kosong!']);
        exit;
    }
    if ($bayar < $total) {
        echo json_encode(['success' => false, 'message' => 'Uang bayar kurang!']);
        exit;
    }
    
    $kode = generateKodeTransaksi();
    $kembalian = $bayar - $total;
    $kasir = $_SESSION['nama_lengkap'] ?? $_SESSION['username'];
    
    // Mulai transaksi database
    $koneksi->begin_transaction();
    
    try {
        // Insert transaksi
        $stmt = $koneksi->prepare("INSERT INTO transaksi (kode_transaksi, total_harga, bayar, kembalian, kasir) VALUES (?,?,?,?,?)");
        $stmt->bind_param("sddds", $kode, $total, $bayar, $kembalian, $kasir);
        $stmt->execute();
        $id_transaksi = $koneksi->insert_id;
        $stmt->close();
        
        // Insert detail & update stok
        foreach ($items as $item) {
            $id_produk   = (int)$item['id_produk'];
            $nama        = $item['nama_produk'];
            $harga       = (float)$item['harga'];
            $jumlah      = (int)$item['jumlah'];
            $subtotal    = $harga * $jumlah;
            
            // Detail transaksi
            $stmt2 = $koneksi->prepare("INSERT INTO detail_transaksi (id_transaksi, id_produk, nama_produk, harga, jumlah, subtotal) VALUES (?,?,?,?,?,?)");
            $stmt2->bind_param("iisdid", $id_transaksi, $id_produk, $nama, $harga, $jumlah, $subtotal);
            $stmt2->execute();
            $stmt2->close();
            
            // Kurangi stok
            $stmt3 = $koneksi->prepare("UPDATE produk SET stok = stok - ? WHERE id_produk = ? AND stok >= ?");
            $stmt3->bind_param("iii", $jumlah, $id_produk, $jumlah);
            $stmt3->execute();
            
            if ($stmt3->affected_rows === 0) {
                throw new Exception("Stok produk \"$nama\" tidak mencukupi!");
            }
            $stmt3->close();
        }
        
        $koneksi->commit();
        echo json_encode([
            'success' => true,
            'kode' => $kode,
            'total' => $total,
            'bayar' => $bayar,
            'kembalian' => $kembalian,
            'message' => 'Transaksi berhasil!'
        ]);
        
    } catch (Exception $e) {
        $koneksi->rollback();
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit;
}

// ============================================
// Ambil data untuk halaman
// ============================================
$produk_list   = $koneksi->query("SELECT p.*, k.nama_kategori FROM produk p LEFT JOIN kategori k ON p.id_kategori=k.id_kategori WHERE p.stok > 0 ORDER BY k.nama_kategori, p.nama_produk");
$kategori_list = $koneksi->query("SELECT * FROM kategori ORDER BY nama_kategori");

// Riwayat transaksi
$riwayat = $koneksi->query("SELECT t.*, (SELECT COUNT(*) FROM detail_transaksi WHERE id_transaksi=t.id_transaksi) as jumlah_item FROM transaksi t ORDER BY t.tanggal DESC LIMIT 20");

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
        <h2>Kasir & Transaksi</h2>
        <p>Proses transaksi penjualan dengan cepat dan mudah</p>
    </div>
</div>

<!-- ============ KASIR LAYOUT ============ -->
<div class="kasir-layout">

    <!-- PANEL KIRI: Daftar Produk -->
    <div class="kasir-products">
        <div class="card h-full">
            <div class="card-header">
                <h3><i class="fas fa-box-open"></i> Pilih Produk</h3>
            </div>
            <div class="card-body">

                <!-- Search + Filter -->
                <div class="kasir-filter">
                    <div class="search-box">
                        <i class="fas fa-search"></i>
                        <input type="text" id="searchProduk" placeholder="Cari produk..." oninput="filterProduk()">
                    </div>
                    <select id="filterKategori" class="form-select" onchange="filterProduk()">
                        <option value="">Semua</option>
                        <?php while ($kat = $kategori_list->fetch_assoc()): ?>
                            <option value="<?= htmlspecialchars($kat['nama_kategori']) ?>">
                                <?= htmlspecialchars($kat['nama_kategori']) ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <!-- Grid Produk -->
                <div class="produk-grid" id="produkGrid">
                    <?php if ($produk_list->num_rows > 0): ?>
                        <?php while ($p = $produk_list->fetch_assoc()): ?>
                        <div class="produk-card" 
                             data-nama="<?= strtolower(htmlspecialchars($p['nama_produk'])) ?>"
                             data-kategori="<?= htmlspecialchars($p['nama_kategori'] ?? '') ?>"
                             onclick="tambahKeKeranjang(<?= $p['id_produk'] ?>, '<?= addslashes(htmlspecialchars($p['nama_produk'])) ?>', <?= $p['harga'] ?>, <?= $p['stok'] ?>)">
                            <div class="produk-card-img">
                                <?php if ($p['gambar'] && file_exists('uploads/' . $p['gambar'])): ?>
                                    <img src="uploads/<?= htmlspecialchars($p['gambar']) ?>" alt="<?= htmlspecialchars($p['nama_produk']) ?>">
                                <?php else: ?>
                                    <div class="produk-no-img"><i class="fas fa-utensils"></i></div>
                                <?php endif; ?>
                            </div>
                            <div class="produk-card-info">
                                <p class="produk-card-name"><?= htmlspecialchars($p['nama_produk']) ?></p>
                                <p class="produk-card-price"><?= formatRupiah($p['harga']) ?></p>
                                <span class="produk-card-stok">Stok: <?= $p['stok'] ?></span>
                            </div>
                        </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="empty-state"><i class="fas fa-box-open"></i><p>Tidak ada produk tersedia</p></div>
                    <?php endif; ?>
                </div>

            </div>
        </div>
    </div>

    <!-- PANEL KANAN: Keranjang & Checkout -->
    <div class="kasir-cart">
        <div class="card h-full">
            <div class="card-header">
                <h3><i class="fas fa-shopping-cart"></i> Keranjang</h3>
                <button class="btn-sm btn-danger" onclick="kosongkanKeranjang()">
                    <i class="fas fa-trash"></i> Kosongkan
                </button>
            </div>
            <div class="card-body kasir-cart-body">

                <!-- Daftar Item Keranjang -->
                <div id="keranjangList" class="keranjang-list">
                    <div class="empty-cart" id="emptyCart">
                        <i class="fas fa-shopping-cart"></i>
                        <p>Keranjang masih kosong</p>
                        <small>Klik produk untuk menambahkan</small>
                    </div>
                </div>

                <!-- Divider -->
                <div class="cart-divider"></div>

                <!-- Summary & Checkout -->
                <div class="cart-summary">
                    <div class="summary-row">
                        <span>Total Item:</span>
                        <strong id="totalItem">0 item</strong>
                    </div>
                    <div class="summary-row summary-total">
                        <span>TOTAL:</span>
                        <strong id="totalHarga">Rp 0</strong>
                    </div>

                    <div class="form-group mt-3">
                        <label><i class="fas fa-money-bill"></i> Uang Bayar</label>
                        <div class="input-prefix">
                            <span>Rp</span>
                            <input type="number" id="uangBayar" class="form-control" placeholder="0" min="0" oninput="hitungKembalian()">
                        </div>
                    </div>

                    <!-- Nominal Cepat -->
                    <div class="quick-pay">
                        <button onclick="setQuickPay(5000)">5K</button>
                        <button onclick="setQuickPay(10000)">10K</button>
                        <button onclick="setQuickPay(20000)">20K</button>
                        <button onclick="setQuickPay(50000)">50K</button>
                        <button onclick="setQuickPay(100000)">100K</button>
                        <button onclick="bayarPas()">Pas</button>
                    </div>

                    <div class="summary-row" id="kembalianRow" style="display:none;">
                        <span>Kembalian:</span>
                        <strong id="kembalian" class="text-success">Rp 0</strong>
                    </div>

                    <button class="btn btn-primary btn-full btn-checkout" onclick="prosesTransaksi()">
                        <i class="fas fa-cash-register"></i> Proses Pembayaran
                    </button>
                </div>

            </div>
        </div>
    </div>
</div>

<!-- ============ RIWAYAT TRANSAKSI ============ -->
<div class="card mt-4">
    <div class="card-header">
        <h3><i class="fas fa-history"></i> Riwayat Transaksi Terbaru</h3>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Total</th>
                        <th>Bayar</th>
                        <th>Kembalian</th>
                        <th>Kasir</th>
                        <th>Waktu</th>
                        <th>Detail</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($riwayat->num_rows > 0): ?>
                        <?php while ($row = $riwayat->fetch_assoc()): ?>
                        <tr>
                            <td><span class="badge-code"><?= htmlspecialchars($row['kode_transaksi']) ?></span></td>
                            <td><strong class="text-primary"><?= formatRupiah($row['total_harga']) ?></strong></td>
                            <td><?= formatRupiah($row['bayar']) ?></td>
                            <td><?= formatRupiah($row['kembalian']) ?></td>
                            <td><?= htmlspecialchars($row['kasir'] ?? '-') ?></td>
                            <td><small><?= date('d/m/Y H:i', strtotime($row['tanggal'])) ?></small></td>
                            <td>
                                <button class="btn-action btn-view" 
                                        onclick="lihatDetail(<?= $row['id_transaksi'] ?>)"
                                        title="Lihat Detail">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="7" class="text-center text-muted">Belum ada transaksi</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- ============ MODAL SUKSES TRANSAKSI ============ -->
<div class="modal-overlay" id="modalSukses" style="display:none;">
    <div class="modal-card">
        <div class="modal-success-icon">
            <i class="fas fa-check-circle"></i>
        </div>
        <h2>Transaksi Berhasil!</h2>
        <div class="receipt">
            <div class="receipt-header">
                <h3>Kantin Gracia</h3>
                <p id="receiptKode">-</p>
            </div>
            <div class="receipt-body" id="receiptBody"></div>
            <div class="receipt-footer">
                <div class="receipt-row"><span>Total:</span><strong id="receiptTotal">-</strong></div>
                <div class="receipt-row"><span>Bayar:</span><strong id="receiptBayar">-</strong></div>
                <div class="receipt-row receipt-kembalian"><span>Kembalian:</span><strong id="receiptKembalian">-</strong></div>
            </div>
        </div>
        <button class="btn btn-primary btn-full" onclick="tutupModal()">
            <i class="fas fa-check"></i> Tutup & Transaksi Baru
        </button>
    </div>
</div>

<!-- ============ MODAL DETAIL TRANSAKSI ============ -->
<div class="modal-overlay" id="modalDetail" style="display:none;">
    <div class="modal-card">
        <div class="modal-header-detail">
            <h3><i class="fas fa-receipt"></i> Detail Transaksi</h3>
            <button onclick="tutupModalDetail()"><i class="fas fa-times"></i></button>
        </div>
        <div id="detailContent" class="detail-content">
            <div class="loading"><i class="fas fa-spinner fa-spin"></i> Memuat...</div>
        </div>
    </div>
</div>

<!-- Data produk untuk JavaScript -->
<script>
const semuaProduk = <?= json_encode(
    array_map(function($p) {
        return [
            'id_produk' => $p['id_produk'],
            'nama_produk' => $p['nama_produk'],
            'harga' => (float)$p['harga'],
            'stok' => (int)$p['stok'],
            'kategori' => $p['nama_kategori'] ?? ''
        ];
    }, array_values((function() use ($koneksi) {
        $arr = [];
        $r = $koneksi->query("SELECT p.*, k.nama_kategori FROM produk p LEFT JOIN kategori k ON p.id_kategori=k.id_kategori WHERE p.stok > 0");
        while ($row = $r->fetch_assoc()) $arr[] = $row;
        return $arr;
    })()))
) ?>;
</script>

<?php include 'includes/footer.php'; ?>