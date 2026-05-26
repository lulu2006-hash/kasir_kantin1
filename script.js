// ============================================
// script.js - Kantin Gracia POS System
// JavaScript untuk semua interaksi halaman
// ============================================

'use strict';

// ============================================
// SIDEBAR TOGGLE
// ============================================

function toggleSidebar() {
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebarOverlay');
    if (!sidebar) return;

    sidebar.classList.toggle('open');
    overlay.classList.toggle('open');
}

// ============================================
// LOGIN PAGE
// ============================================

function togglePassword() {
    const input  = document.getElementById('passwordInput');
    const icon   = document.getElementById('eyeIcon');
    if (!input) return;

    if (input.type === 'password') {
        input.type = 'text';
        icon.classList.replace('fa-eye', 'fa-eye-slash');
    } else {
        input.type = 'password';
        icon.classList.replace('fa-eye-slash', 'fa-eye');
    }
}

// ============================================
// LIVE CLOCK (TOPBAR)
// ============================================

function updateClock() {
    const el = document.getElementById('topbarTime');
    if (!el) return;

    const now = new Date();
    const h   = String(now.getHours()).padStart(2, '0');
    const m   = String(now.getMinutes()).padStart(2, '0');
    const s   = String(now.getSeconds()).padStart(2, '0');
    el.textContent = `${h}:${m}:${s}`;
}
setInterval(updateClock, 1000);
updateClock();

// ============================================
// CONFIRM DIALOGS
// ============================================

function confirmDelete(nama) {
    return confirm(`⚠️ Hapus "${nama}"?\n\nData yang dihapus tidak dapat dikembalikan.`);
}

function confirmLogout() {
    return confirm('Apakah Anda yakin ingin keluar dari sistem?');
}

// ============================================
// IMAGE PREVIEW (UPLOAD)
// ============================================

function previewImage(input) {
    const preview = document.getElementById('imagePreview');
    const placeholder = document.getElementById('uploadPlaceholder');

    if (!preview || !input.files || !input.files[0]) return;

    const reader = new FileReader();
    reader.onload = (e) => {
        preview.src = e.target.result;
        preview.style.display = 'block';
        if (placeholder) placeholder.style.display = 'none';
    };
    reader.readAsDataURL(input.files[0]);
}

// ============================================
// AUTO-DISMISS ALERTS
// ============================================

document.addEventListener('DOMContentLoaded', () => {
    const alerts = document.querySelectorAll('.alert-dismissible');
    alerts.forEach(alert => {
        setTimeout(() => {
            alert.style.transition = 'opacity .4s ease, transform .4s ease';
            alert.style.opacity = '0';
            alert.style.transform = 'translateY(-8px)';
            setTimeout(() => alert.remove(), 400);
        }, 4000);
    });
});

// ============================================
// DASHBOARD CHART (Chart.js CDN)
// ============================================

document.addEventListener('DOMContentLoaded', () => {
    const canvas = document.getElementById('revenueChart');
    if (!canvas || typeof chartData === 'undefined') return;

    // Load Chart.js dynamically
    const script = document.createElement('script');
    script.src = 'https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js';
    script.onload = () => renderChart(canvas);
    document.head.appendChild(script);
});

function renderChart(canvas) {
    const labels = chartData.map(d => d.label);
    const data   = chartData.map(d => d.total);

    new Chart(canvas.getContext('2d'), {
        type: 'line',
        data: {
            labels,
            datasets: [{
                label: 'Pendapatan (Rp)',
                data,
                fill: true,
                tension: 0.4,
                borderColor: '#2563eb',
                backgroundColor: 'rgba(59,130,246,0.12)',
                pointBackgroundColor: '#2563eb',
                pointBorderColor: 'white',
                pointBorderWidth: 2,
                pointRadius: 5,
                borderWidth: 2.5,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: ctx => ' Rp ' + ctx.raw.toLocaleString('id-ID')
                    },
                    backgroundColor: '#1e3a8a',
                    titleFont: { family: 'Poppins' },
                    bodyFont:  { family: 'Poppins' },
                    padding: 12,
                    cornerRadius: 10,
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    grid: { color: 'rgba(0,0,0,.04)', drawBorder: false },
                    ticks: {
                        font: { family: 'Poppins', size: 11 },
                        color: '#94a3b8',
                        callback: v => 'Rp ' + (v / 1000) + 'K'
                    }
                },
                x: {
                    grid: { display: false },
                    ticks: { font: { family: 'Poppins', size: 11 }, color: '#94a3b8' }
                }
            }
        }
    });
}

// ============================================
// KASIR / TRANSAKSI — KERANJANG BELANJA
// ============================================

let keranjang = []; // Array of { id_produk, nama_produk, harga, jumlah, stok }

function tambahKeKeranjang(id, nama, harga, stok) {
    const idx = keranjang.findIndex(i => i.id_produk === id);

    if (idx >= 0) {
        if (keranjang[idx].jumlah >= stok) {
            showToast('⚠️ Stok tidak mencukupi!', 'warning');
            return;
        }
        keranjang[idx].jumlah++;
    } else {
        keranjang.push({ id_produk: id, nama_produk: nama, harga, jumlah: 1, stok });
    }

    renderKeranjang();
    showToast(`✓ ${nama} ditambahkan`, 'success');
}

function ubahJumlah(id, delta) {
    const idx = keranjang.findIndex(i => i.id_produk === id);
    if (idx < 0) return;

    keranjang[idx].jumlah += delta;

    if (keranjang[idx].jumlah > keranjang[idx].stok) {
        keranjang[idx].jumlah = keranjang[idx].stok;
        showToast('Stok maksimal tercapai!', 'warning');
    }
    if (keranjang[idx].jumlah <= 0) {
        keranjang.splice(idx, 1);
    }

    renderKeranjang();
}

function hapusDariKeranjang(id) {
    keranjang = keranjang.filter(i => i.id_produk !== id);
    renderKeranjang();
}

function kosongkanKeranjang() {
    if (keranjang.length === 0) return;
    if (!confirm('Kosongkan semua item di keranjang?')) return;
    keranjang = [];
    renderKeranjang();
}

function renderKeranjang() {
    const listEl   = document.getElementById('keranjangList');
    const emptyEl  = document.getElementById('emptyCart');
    const totalQty = document.getElementById('totalItem');
    const totalHrg = document.getElementById('totalHarga');
    if (!listEl) return;

    // Hitung total
    const total = keranjang.reduce((sum, i) => sum + i.harga * i.jumlah, 0);
    const qty   = keranjang.reduce((sum, i) => sum + i.jumlah, 0);

    // Tampilkan / sembunyikan empty state
    if (emptyEl) emptyEl.style.display = keranjang.length === 0 ? 'block' : 'none';

    // Render items (hapus yang lama, bukan clear seluruh)
    const existing = listEl.querySelectorAll('.cart-item');
    existing.forEach(el => el.remove());

    keranjang.forEach(item => {
        const subtotal = item.harga * item.jumlah;
        const div = document.createElement('div');
        div.className = 'cart-item';
        div.innerHTML = `
            <div class="cart-item-info">
                <div class="cart-item-name">${escHtml(item.nama_produk)}</div>
                <div class="cart-item-price">${formatRp(item.harga)} / pcs</div>
            </div>
            <div class="cart-item-controls">
                <button class="cart-qty-btn cart-qty-minus" onclick="ubahJumlah(${item.id_produk}, -1)">−</button>
                <span class="cart-qty">${item.jumlah}</span>
                <button class="cart-qty-btn cart-qty-plus" onclick="ubahJumlah(${item.id_produk}, 1)">+</button>
            </div>
            <div class="cart-item-subtotal">${formatRp(subtotal)}</div>
            <button class="cart-item-del" onclick="hapusDariKeranjang(${item.id_produk})">
                <i class="fas fa-times"></i>
            </button>
        `;
        listEl.appendChild(div);
    });

    if (totalQty) totalQty.textContent = qty + ' item';
    if (totalHrg) totalHrg.textContent = formatRp(total);

    hitungKembalian();
}

function hitungKembalian() {
    const total  = keranjang.reduce((sum, i) => sum + i.harga * i.jumlah, 0);
    const bayar  = parseFloat(document.getElementById('uangBayar')?.value || 0);
    const rowEl  = document.getElementById('kembalianRow');
    const kemEl  = document.getElementById('kembalian');

    if (!rowEl || !kemEl) return;

    if (bayar > 0 && total > 0) {
        rowEl.style.display = 'flex';
        const kembalian = bayar - total;
        kemEl.textContent = formatRp(kembalian);
        kemEl.style.color = kembalian >= 0 ? '#22c55e' : '#ef4444';
    } else {
        rowEl.style.display = 'none';
    }
}

function setQuickPay(nominal) {
    const input = document.getElementById('uangBayar');
    if (!input) return;

    const current = parseFloat(input.value || 0);
    input.value = current + nominal;
    hitungKembalian();
}

function bayarPas() {
    const total = keranjang.reduce((sum, i) => sum + i.harga * i.jumlah, 0);
    const input = document.getElementById('uangBayar');
    if (input) {
        input.value = total;
        hitungKembalian();
    }
}

// ============================================
// PROSES TRANSAKSI — AJAX POST
// ============================================

async function prosesTransaksi() {
    if (keranjang.length === 0) {
        showToast('Keranjang masih kosong!', 'danger');
        return;
    }

    const total = keranjang.reduce((sum, i) => sum + i.harga * i.jumlah, 0);
    const bayar = parseFloat(document.getElementById('uangBayar')?.value || 0);

    if (!bayar || bayar <= 0) {
        showToast('Masukkan uang bayar terlebih dahulu!', 'danger');
        return;
    }

    if (bayar < total) {
        showToast('Uang bayar kurang! Minimal ' + formatRp(total), 'danger');
        return;
    }

    // Disable tombol sementara
    const btnCheckout = document.querySelector('.btn-checkout');
    if (btnCheckout) { btnCheckout.disabled = true; btnCheckout.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Memproses...'; }

    const formData = new FormData();
    formData.append('action', 'simpan_transaksi');
    formData.append('items', JSON.stringify(keranjang));
    formData.append('total', total);
    formData.append('bayar', bayar);

    try {
        const response = await fetch('transaksi.php', { method: 'POST', body: formData });
        const data = await response.json();

        if (data.success) {
            tampilkanStruk(data);
            keranjang = [];
            renderKeranjang();
            if (document.getElementById('uangBayar')) document.getElementById('uangBayar').value = '';
        } else {
            showToast('❌ ' + data.message, 'danger');
        }
    } catch (err) {
        showToast('Terjadi kesalahan jaringan!', 'danger');
        console.error(err);
    }

    if (btnCheckout) { btnCheckout.disabled = false; btnCheckout.innerHTML = '<i class="fas fa-cash-register"></i> Proses Pembayaran'; }
}

// ============================================
// MODAL STRUK TRANSAKSI
// ============================================

function tampilkanStruk(data) {
    const modal      = document.getElementById('modalSukses');
    const kodeEl     = document.getElementById('receiptKode');
    const bodyEl     = document.getElementById('receiptBody');
    const totalEl    = document.getElementById('receiptTotal');
    const bayarEl    = document.getElementById('receiptBayar');
    const kembalianEl = document.getElementById('receiptKembalian');

    if (!modal) return;

    if (kodeEl)      kodeEl.textContent     = data.kode;
    if (totalEl)     totalEl.textContent    = formatRp(data.total);
    if (bayarEl)     bayarEl.textContent    = formatRp(data.bayar);
    if (kembalianEl) kembalianEl.textContent = formatRp(data.kembalian);

    // Render item di struk (pakai snapshot sebelum dikosongkan)
    // Karena keranjang sudah dikosongkan, kita ambil dari data
    modal.style.display = 'flex';
}

function tutupModal() {
    const modal = document.getElementById('modalSukses');
    if (modal) modal.style.display = 'none';
    // Reload riwayat
    location.reload();
}

// ============================================
// MODAL DETAIL TRANSAKSI
// ============================================

async function lihatDetail(id) {
    const modal   = document.getElementById('modalDetail');
    const content = document.getElementById('detailContent');
    if (!modal || !content) return;

    modal.style.display = 'flex';
    content.innerHTML = '<div class="loading"><i class="fas fa-spinner fa-spin"></i> Memuat...</div>';

    try {
        const res = await fetch(`get_detail_transaksi.php?id=${id}`);
        const data = await res.json();

        if (data.error) {
            content.innerHTML = `<div class="alert alert-danger">${data.error}</div>`;
            return;
        }

        const trx = data.transaksi;
        let html = `
            <div class="receipt-header" style="background:var(--grad-blue);color:white;padding:14px;border-radius:10px;text-align:center;margin-bottom:16px;">
                <h3 style="font-size:14px;font-weight:700;">Kantin Gracia</h3>
                <p style="font-size:11px;opacity:.8;">${trx.kode_transaksi}</p>
                <p style="font-size:11px;opacity:.8;">${new Date(trx.tanggal).toLocaleString('id-ID')}</p>
            </div>
            <div style="margin-bottom:12px;">
                <strong style="font-size:12px;color:#64748b;text-transform:uppercase;letter-spacing:.5px;">Item Dibeli</strong>
            </div>
        `;

        data.details.forEach(item => {
            html += `
                <div class="detail-item">
                    <div>
                        <div style="font-size:13px;font-weight:600;">${escHtml(item.nama_produk)}</div>
                        <div style="font-size:11px;color:#94a3b8;">${formatRp(item.harga)} × ${item.jumlah}</div>
                    </div>
                    <strong style="color:#2563eb;">${formatRp(item.subtotal)}</strong>
                </div>
            `;
        });

        html += `
            <div style="margin-top:16px;padding-top:12px;border-top:2px dashed #e2e8f0;">
                <div class="receipt-row"><span>Total:</span><strong style="color:#1d4ed8;font-size:16px;">${formatRp(trx.total_harga)}</strong></div>
                <div class="receipt-row"><span>Bayar:</span><span>${formatRp(trx.bayar)}</span></div>
                <div class="receipt-row"><span>Kembalian:</span><strong style="color:#22c55e;">${formatRp(trx.kembalian)}</strong></div>
                <div class="receipt-row"><span>Kasir:</span><span>${escHtml(trx.kasir || '-')}</span></div>
            </div>
        `;

        content.innerHTML = html;

    } catch (err) {
        content.innerHTML = '<div class="alert alert-danger">Gagal memuat detail!</div>';
        console.error(err);
    }
}

function tutupModalDetail() {
    const modal = document.getElementById('modalDetail');
    if (modal) modal.style.display = 'none';
}

// Tutup modal saat klik overlay
document.addEventListener('click', (e) => {
    if (e.target.classList.contains('modal-overlay')) {
        tutupModal();
        tutupModalDetail();
    }
});

// ============================================
// FILTER PRODUK (KASIR)
// ============================================

function filterProduk() {
    const search  = (document.getElementById('searchProduk')?.value || '').toLowerCase();
    const kategori = (document.getElementById('filterKategori')?.value || '').toLowerCase();
    const cards   = document.querySelectorAll('.produk-card');

    let visible = 0;
    cards.forEach(card => {
        const nama = (card.dataset.nama || '').toLowerCase();
        const kat  = (card.dataset.kategori || '').toLowerCase();

        const matchSearch = !search || nama.includes(search);
        const matchKat    = !kategori || kat === kategori;

        if (matchSearch && matchKat) {
            card.style.display = '';
            visible++;
        } else {
            card.style.display = 'none';
        }
    });

    // Tampilkan pesan jika tidak ada hasil
    const grid = document.getElementById('produkGrid');
    let emptySearch = grid?.querySelector('.empty-search-msg');
    if (visible === 0) {
        if (!emptySearch) {
            emptySearch = document.createElement('div');
            emptySearch.className = 'empty-state empty-search-msg';
            emptySearch.style.gridColumn = '1 / -1';
            emptySearch.innerHTML = '<i class="fas fa-search"></i><p>Produk tidak ditemukan</p>';
            grid?.appendChild(emptySearch);
        }
    } else {
        emptySearch?.remove();
    }
}

// ============================================
// TOAST NOTIFICATION
// ============================================

function showToast(message, type = 'success') {
    // Buat container jika belum ada
    let container = document.getElementById('toastContainer');
    if (!container) {
        container = document.createElement('div');
        container.id = 'toastContainer';
        container.style.cssText = `
            position: fixed; bottom: 24px; right: 24px; z-index: 9999;
            display: flex; flex-direction: column; gap: 8px;
        `;
        document.body.appendChild(container);
    }

    const colors = {
        success: { bg: '#ecfdf5', text: '#065f46', border: '#a7f3d0' },
        danger:  { bg: '#fef2f2', text: '#991b1b', border: '#fecaca' },
        warning: { bg: '#fffbeb', text: '#92400e', border: '#fde68a' },
    };
    const icons = { success: 'check-circle', danger: 'times-circle', warning: 'exclamation-triangle' };
    const c = colors[type] || colors.success;
    const icon = icons[type] || 'info-circle';

    const toast = document.createElement('div');
    toast.style.cssText = `
        background: ${c.bg}; color: ${c.text};
        border: 1px solid ${c.border};
        padding: 12px 18px;
        border-radius: 12px;
        font-family: Poppins, sans-serif;
        font-size: 13px; font-weight: 500;
        box-shadow: 0 8px 24px rgba(0,0,0,.12);
        display: flex; align-items: center; gap: 8px;
        min-width: 240px; max-width: 320px;
        animation: slideInRight .3s ease;
    `;
    toast.innerHTML = `<i class="fas fa-${icon}"></i> ${message}`;

    // Tambah animasi CSS
    if (!document.getElementById('toastStyle')) {
        const style = document.createElement('style');
        style.id = 'toastStyle';
        style.textContent = `
            @keyframes slideInRight { from { transform: translateX(100%); opacity: 0; } to { transform: translateX(0); opacity: 1; } }
            @keyframes slideOutRight { from { transform: translateX(0); opacity: 1; } to { transform: translateX(110%); opacity: 0; } }
        `;
        document.head.appendChild(style);
    }

    container.appendChild(toast);

    setTimeout(() => {
        toast.style.animation = 'slideOutRight .3s ease';
        setTimeout(() => toast.remove(), 300);
    }, 3000);
}

// ============================================
// FORMAT HELPERS
// ============================================

function formatRp(angka) {
    return 'Rp ' + Number(angka).toLocaleString('id-ID');
}

function escHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// ============================================
// KEYBOARD SHORTCUTS
// ============================================

document.addEventListener('keydown', (e) => {
    // Escape = tutup modal
    if (e.key === 'Escape') {
        tutupModal();
        tutupModalDetail();
    }
    // F1 = fokus ke pencarian kasir
    if (e.key === 'F1' && document.getElementById('searchProduk')) {
        e.preventDefault();
        document.getElementById('searchProduk').focus();
    }
});