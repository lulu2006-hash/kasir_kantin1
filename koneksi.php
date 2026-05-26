<?php
// ============================================
// koneksi.php - Koneksi Database MySQL
// Kantin Gracia POS System
// ============================================

define('DB_HOST', 'localhost');
define('DB_USER', 'root');       // Ganti sesuai username MySQL kamu
define('DB_PASS', '');           // Ganti sesuai password MySQL kamu
define('DB_NAME', 'kasir_kantin1');

// Buat koneksi ke MySQL
$koneksi = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Cek koneksi
if ($koneksi->connect_error) {
    die("
    <div style='font-family:Poppins,sans-serif;display:flex;align-items:center;justify-content:center;min-height:100vh;background:#0f172a;'>
        <div style='background:#1e293b;border:1px solid #ef4444;border-radius:16px;padding:40px;text-align:center;color:white;max-width:400px;'>
            <div style='font-size:48px;margin-bottom:16px;'>⚠️</div>
            <h2 style='color:#ef4444;margin:0 0 12px;'>Koneksi Database Gagal</h2>
            <p style='color:#94a3b8;margin:0;font-size:14px;'>Error: " . $koneksi->connect_error . "</p>
            <p style='color:#64748b;margin:12px 0 0;font-size:12px;'>Pastikan MySQL sudah berjalan dan konfigurasi di koneksi.php sudah benar.</p>
        </div>
    </div>");
}

// Set charset UTF-8
$koneksi->set_charset("utf8mb4");

// ============================================
// Fungsi Helper
// ============================================

// Format Rupiah
function formatRupiah($angka) {
    return 'Rp ' . number_format($angka, 0, ',', '.');
}

// Generate kode transaksi unik
function generateKodeTransaksi() {
    return 'TRX-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -5));
}

// Sanitasi input
function bersihkan($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

// Flash message (simpan ke session)
function setFlash($type, $message) {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

// Tampilkan flash message
function getFlash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}
?>