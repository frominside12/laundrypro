// LaundryPro - Main JavaScript
// SPA-style navigation, semua halaman dimuat via AJAX

let currentPage = '';

const PAGE_TITLES = {
  dashboard: 'Dashboard',
  layanan: 'Kelola Layanan',
  users: 'Kelola User',
  pelanggan: 'Data Pelanggan',
  laporan: 'Laporan Keuangan',
  pengeluaran: 'Pengeluaran',
  penggajian: 'Penggajian Karyawan',
  'transaksi-baru': 'Transaksi Baru',
  monitoring: 'Monitoring Transaksi',
  'kelola-laundry': 'Kelola Laundry',
  akun: 'Informasi Akun',
  gaji: 'Gaji & Lembur',
};

function navigateTo(page) {
  currentPage = page;

  // Update active nav
  document.querySelectorAll('.nav-item').forEach(el => el.classList.remove('active'));
  const navEl = document.getElementById('nav-' + page);
  if (navEl) navEl.classList.add('active');

  // Update title
  document.getElementById('topbar-title').textContent = PAGE_TITLES[page] || page;

  // Show loading
  document.getElementById('content').innerHTML = `
    <div style="display:flex;align-items:center;justify-content:center;height:200px;color:#9ca3af;font-size:15px;">
      <span class="spinner"></span> Memuat halaman...
    </div>`;

  // Load page via AJAX
  fetch(`api/page.php?page=${page}`)
    .then(r => r.text())
    .then(html => {
      document.getElementById('content').innerHTML = html;
      // Init any scripts inside the loaded content
      document.querySelectorAll('#content script').forEach(s => {
        const ns = document.createElement('script');
        ns.textContent = s.textContent;
        document.body.appendChild(ns);
      });
    })
    .catch(err => {
      document.getElementById('content').innerHTML = `
        <div class="notice warning">⚠️ Gagal memuat halaman: ${err.message}</div>`;
    });
}

// ===== MODAL =====
function openModal(title, bodyHtml, footerHtml = '') {
  document.getElementById('modal-title').textContent = title;
  document.getElementById('modal-body').innerHTML = bodyHtml;
  document.getElementById('modal-footer').innerHTML = footerHtml;
  document.getElementById('modal-overlay').classList.add('open');
}

function closeModal(e) {
  if (e.target.id === 'modal-overlay') closeModalDirect();
}

function closeModalDirect() {
  document.getElementById('modal-overlay').classList.remove('open');
}

// ===== API HELPERS =====
async function apiPost(url, data) {
  const res = await fetch(url, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(data),
  });
  return res.json();
}

async function apiGet(url) {
  const res = await fetch(url);
  return res.json();
}

// ===== NOTIFICATION =====
function showToast(message, type = 'success') {
  const el = document.createElement('div');
  el.style.cssText = `
    position:fixed;bottom:24px;right:24px;z-index:9999;
    background:${type === 'success' ? '#22c55e' : '#ef4444'};
    color:white;padding:12px 20px;border-radius:10px;
    font-weight:600;font-size:14px;box-shadow:0 4px 12px rgba(0,0,0,.2);
    animation:slideIn .3s ease;
  `;
  el.textContent = message;
  document.body.appendChild(el);
  setTimeout(() => el.remove(), 3000);
}

// ===== STATUS BADGE =====
function statusBadge(status) {
  const labels = {
    proses: 'Menunggu', dicuci: 'Dicuci', dikeringkan: 'Dikeringkan',
    disetrika: 'Disetrika', selesai: 'Selesai'
  };
  return `<span class="badge ${status}">${labels[status] || status}</span>`;
}

// ===== FORMAT =====
function formatRupiah(n) {
  return 'Rp ' + parseInt(n).toLocaleString('id-ID');
}

// ===== PERIOD FILTER =====
function setPeriod(el) {
  document.querySelectorAll('.period-btn').forEach(b => b.classList.remove('active'));
  el.classList.add('active');
}

// CSS animation for toast
const style = document.createElement('style');
style.textContent = '@keyframes slideIn{from{transform:translateY(20px);opacity:0}to{transform:translateY(0);opacity:1}}';
document.head.appendChild(style);
