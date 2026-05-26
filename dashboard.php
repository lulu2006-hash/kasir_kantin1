<?php
// ============================================
// dashboard.php - Halaman Dashboard
// Kantin Gracia POS System
// ============================================

session_start();
if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit; }

require_once 'koneksi.php';
$page_title = 'Dashboard';

// Ambil statistik
$total_produk    = $koneksi->query("SELECT COUNT(*) as total FROM produk")->fetch_assoc()['total'];
$total_kategori  = $koneksi->query("SELECT COUNT(*) as total FROM kategori")->fetch_assoc()['total'];
$total_transaksi = $koneksi->query("SELECT COUNT(*) as total FROM transaksi")->fetch_assoc()['total'];
$pendapatan_hari = $koneksi->query("SELECT COALESCE(SUM(total_harga),0) as total FROM transaksi WHERE DATE(tanggal)=CURDATE()")->fetch_assoc()['total'];
$pendapatan_bulan= $koneksi->query("SELECT COALESCE(SUM(total_harga),0) as total FROM transaksi WHERE MONTH(tanggal)=MONTH(NOW()) AND YEAR(tanggal)=YEAR(NOW())")->fetch_assoc()['total'];

// Produk stok rendah
$stok_rendah = $koneksi->query("SELECT nama_produk, stok FROM produk WHERE stok < 10 ORDER BY stok ASC LIMIT 5");

// Transaksi terbaru
$transaksi_terbaru = $koneksi->query("SELECT t.kode_transaksi, t.total_harga, t.tanggal, t.kasir FROM transaksi t ORDER BY t.tanggal DESC LIMIT 8");

// Produk terlaris (berdasarkan jumlah terjual)
$produk_terlaris = $koneksi->query("SELECT p.nama_produk, SUM(dt.jumlah) as total_terjual, SUM(dt.subtotal) as total_pendapatan FROM detail_transaksi dt JOIN produk p ON dt.id_produk = p.id_produk GROUP BY dt.id_produk ORDER BY total_terjual DESC LIMIT 5");

// Data chart transaksi 7 hari terakhir
$chart_data = [];
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $label = date('d/m', strtotime("-$i days"));
    $result = $koneksi->query("SELECT COALESCE(SUM(total_harga),0) as total FROM transaksi WHERE DATE(tanggal)='$date'");
    $row = $result->fetch_assoc();
    $chart_data[] = ['label' => $label, 'total' => (float)$row['total']];
}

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

<!-- ============ STATS CARDS ============ -->
<div class="stats-grid">
    <div class="stat-card stat-blue">
        <div class="stat-icon"><i class="fas fa-box-open"></i></div>
        <div class="stat-info">
            <span class="stat-label">Total Produk</span>
            <h2 class="stat-value"><?= $total_produk ?></h2>
            <p class="stat-sub"><i class="fas fa-tags"></i> <?= $total_kategori ?> Kategori</p>
        </div>
    </div>

    <div class="stat-card stat-cyan">
        <div class="stat-icon"><i class="fas fa-receipt"></i></div>
        <div class="stat-info">
            <span class="stat-label">Total Transaksi</span>
            <h2 class="stat-value"><?= $total_transaksi ?></h2>
            <p class="stat-sub"><i class="fas fa-calendar-day"></i> Semua waktu</p>
        </div>
    </div>

    <div class="stat-card stat-green">
        <div class="stat-icon"><i class="fas fa-money-bill-wave"></i></div>
        <div class="stat-info">
            <span class="stat-label">Pendapatan Hari Ini</span>
            <h2 class="stat-value stat-value-sm"><?= formatRupiah($pendapatan_hari) ?></h2>
            <p class="stat-sub"><i class="fas fa-calendar-alt"></i> <?= date('d M Y') ?></p>
        </div>
    </div>

    <div class="stat-card stat-purple">
        <div class="stat-icon"><i class="fas fa-chart-bar"></i></div>
        <div class="stat-info">
            <span class="stat-label">Pendapatan Bulan Ini</span>
            <h2 class="stat-value stat-value-sm"><?= formatRupiah($pendapatan_bulan) ?></h2>
            <p class="stat-sub"><i class="fas fa-calendar"></i> <?= date('F Y') ?></p>
        </div>
    </div>
</div>

<!-- ============ CHART + TERLARIS ============ -->
<div class="dashboard-grid">

    <!-- Chart Transaksi -->
    <div class="card card-large">
        <div class="card-header">
            <h3><i class="fas fa-chart-area"></i> Pendapatan 7 Hari Terakhir</h3>
        </div>
        <div class="card-body">
            <canvas id="revenueChart" height="280"></canvas>
        </div>
    </div>

    <!-- Produk Terlaris -->
    <div class="card">
        <div class="card-header">
            <h3><i class="fas fa-fire"></i> Produk Terlaris</h3>
        </div>
        <div class="card-body">
            <?php if ($produk_terlaris->num_rows > 0): ?>
                <div class="terlaris-list">
                <?php $rank = 1; while ($row = $produk_terlaris->fetch_assoc()): ?>
                    <div class="terlaris-item">
                        <div class="terlaris-rank rank-<?= $rank ?>"><?= $rank ?></div>
                        <div class="terlaris-info">
                            <p class="terlaris-name"><?= htmlspecialchars($row['nama_produk']) ?></p>
                            <span class="terlaris-qty"><?= $row['total_terjual'] ?> terjual</span>
                        </div>
                        <div class="terlaris-revenue"><?= formatRupiah($row['total_pendapatan']) ?></div>
                    </div>
                <?php $rank++; endwhile; ?>
                </div>
            <?php else: ?>
                <div class="empty-state-sm"><i class="fas fa-inbox"></i><p>Belum ada data</p></div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- ============ TRANSAKSI TERBARU + STOK RENDAH ============ -->
<div class="dashboard-grid">

    <!-- Transaksi Terbaru -->
    <div class="card card-large">
        <div class="card-header">
            <h3><i class="fas fa-clock"></i> Transaksi Terbaru</h3>
            <a href="transaksi.php" class="btn-sm"><i class="fas fa-arrow-right"></i> Lihat Semua</a>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Total</th>
                            <th>Kasir</th>
                            <th>Waktu</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($transaksi_terbaru->num_rows > 0): ?>
                            <?php while ($row = $transaksi_terbaru->fetch_assoc()): ?>
                            <tr>
                                <td><span class="badge-code"><?= htmlspecialchars($row['kode_transaksi']) ?></span></td>
                                <td><strong><?= formatRupiah($row['total_harga']) ?></strong></td>
                                <td><?= htmlspecialchars($row['kasir'] ?? '-') ?></td>
                                <td><small><?= date('d/m/Y H:i', strtotime($row['tanggal'])) ?></small></td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="4" class="text-center text-muted">Belum ada transaksi</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Stok Rendah -->
    <div class="card">
        <div class="card-header">
            <h3><i class="fas fa-exclamation-triangle"></i> Stok Rendah</h3>
            <a href="produk.php" class="btn-sm btn-warning"><i class="fas fa-arrow-right"></i> Kelola</a>
        </div>
        <div class="card-body">
            <?php if ($stok_rendah->num_rows > 0): ?>
                <div class="stok-list">
                <?php while ($row = $stok_rendah->fetch_assoc()): ?>
                    <div class="stok-item">
                        <div class="stok-info">
                            <i class="fas fa-box text-warning"></i>
                            <span><?= htmlspecialchars($row['nama_produk']) ?></span>
                        </div>
                        <span class="badge-stok <?= $row['stok'] == 0 ? 'badge-danger' : 'badge-warning' ?>">
                            <?= $row['stok'] ?> pcs
                        </span>
                    </div>
                <?php endwhile; ?>
                </div>
            <?php else: ?>
                <div class="empty-state-sm">
                    <i class="fas fa-check-circle text-success" style="font-size:32px;"></i>
                    <p>Semua stok aman!</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

</div>

<!-- Chart Script -->
<script>
const chartData = <?= json_encode($chart_data) ?>;
</script>

<?php include 'includes/footer.php'; ?>