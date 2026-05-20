<?php
require_once '../includes/config.php';
requireLogin();

$user = currentUser();
$role = $user['role'];
$page = $_GET['page'] ?? 'dashboard';

// Validasi halaman per role
$allowed = [
    'admin'    => ['dashboard','layanan','users','pelanggan','laporan','pengeluaran','penggajian'],
    'kasir'    => ['dashboard','transaksi-baru','monitoring','pelanggan'],
    'karyawan' => ['dashboard','kelola-laundry','akun','gaji'],
];

if (!in_array($page, $allowed[$role] ?? [])) {
    echo '<div class="notice warning">⚠️ Halaman tidak ditemukan atau akses ditolak.</div>';
    exit;
}

$db = getDB();

// ============================================================
switch ($page) {

// ============================================================
case 'dashboard':
    if ($role === 'admin') {
        $trxBulanIni = $db->query("SELECT COUNT(*) as c, COALESCE(SUM(total),0) as total FROM transaksi WHERE MONTH(tgl_masuk)=MONTH(CURDATE()) AND YEAR(tgl_masuk)=YEAR(CURDATE())")->fetch();
        $proses      = $db->query("SELECT COUNT(*) as c FROM transaksi WHERE status != 'selesai'")->fetch();
        $selesaiHariIni = $db->query("SELECT COUNT(*) as c FROM transaksi WHERE status='selesai' AND DATE(updated_at)=CURDATE()")->fetch();
        $totalPelanggan = $db->query("SELECT COUNT(*) as c FROM pelanggan")->fetch();
        $recentTrx   = $db->query("SELECT t.*, p.nama as nama_pelanggan, l.nama as nama_layanan FROM transaksi t JOIN pelanggan p ON t.pelanggan_id=p.id JOIN layanan l ON t.layanan_id=l.id ORDER BY t.created_at DESC LIMIT 5")->fetchAll();

        // Chart data per bulan tahun ini
        $chartData = [];
        for ($m = 1; $m <= 12; $m++) {
            $stmt = $db->prepare("SELECT COALESCE(SUM(total),0) as total FROM transaksi WHERE MONTH(tgl_masuk)=? AND YEAR(tgl_masuk)=YEAR(CURDATE())");
            $stmt->execute([$m]);
            $chartData[] = (float)$stmt->fetch()['total'];
        }
        $maxVal = max($chartData) ?: 1;
        $months = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
        $currentMonth = (int)date('n');

        // Layanan populer
        $popularLayanan = $db->query("SELECT l.nama, COUNT(*) as cnt FROM transaksi t JOIN layanan l ON t.layanan_id=l.id GROUP BY t.layanan_id ORDER BY cnt DESC LIMIT 4")->fetchAll();
        $totalTrxAll = array_sum(array_column($popularLayanan, 'cnt')) ?: 1;
        ?>
        <div class="stats-grid">
          <div class="stat-card blue"><div class="icon-wrap">💰</div><div class="label">Pendapatan Bulan Ini</div><div class="value"><?= formatRupiah($trxBulanIni['total']) ?></div><div class="sub"><?= $trxBulanIni['c'] ?> transaksi</div></div>
          <div class="stat-card green"><div class="icon-wrap">📦</div><div class="label">Total Transaksi</div><div class="value"><?= $trxBulanIni['c'] ?></div><div class="sub">Bulan <?= date('F Y') ?></div></div>
          <div class="stat-card amber"><div class="icon-wrap">⏳</div><div class="label">Sedang Diproses</div><div class="value"><?= $proses['c'] ?></div><div class="sub">Order aktif</div></div>
          <div class="stat-card purple"><div class="icon-wrap">✅</div><div class="label">Selesai Hari Ini</div><div class="value"><?= $selesaiHariIni['c'] ?></div><div class="sub">Siap diambil</div></div>
          <div class="stat-card teal"><div class="icon-wrap">👥</div><div class="label">Total Pelanggan</div><div class="value"><?= $totalPelanggan['c'] ?></div></div>
        </div>
        <div class="dash-row">
          <div class="card">
            <div class="card-header"><div class="card-title">Pendapatan <?= date('Y') ?></div></div>
            <div class="card-body">
              <div class="chart-bars" style="height:140px">
                <?php foreach ($chartData as $i => $val): 
                  $h = $val > 0 ? round(($val / $maxVal) * 100) : 3;
                ?>
                <div class="chart-bar-wrap">
                  <div class="chart-bar <?= ($i+1)==$currentMonth?'highlight':'' ?>" style="height:<?= $h ?>%" title="<?= formatRupiah($val) ?>"></div>
                  <div class="chart-label"><?= $months[$i] ?></div>
                </div>
                <?php endforeach; ?>
              </div>
            </div>
          </div>
          <div class="card">
            <div class="card-header"><div class="card-title">Layanan Populer</div></div>
            <div class="card-body">
              <?php 
              $colors = ['#1a73e8','#00897b','#7c3aed','#9ca3af'];
              foreach ($popularLayanan as $i => $l): 
                $pct = round(($l['cnt']/$totalTrxAll)*100);
                $c = $colors[$i] ?? '#9ca3af';
              ?>
              <div style="margin-bottom:12px">
                <div style="display:flex;justify-content:space-between;font-size:13px;margin-bottom:4px">
                  <span><?= htmlspecialchars($l['nama']) ?></span>
                  <span style="font-weight:700;color:<?= $c ?>"><?= $pct ?>%</span>
                </div>
                <div style="background:var(--gray-200);border-radius:4px;height:6px">
                  <div style="background:<?= $c ?>;width:<?= $pct ?>%;height:6px;border-radius:4px"></div>
                </div>
              </div>
              <?php endforeach; ?>
            </div>
          </div>
        </div>
        <div class="card mt-16">
          <div class="card-header">
            <div class="card-title">Transaksi Terbaru</div>
            <button class="btn btn-outline btn-sm" onclick="navigateTo('monitoring')">Lihat Semua</button>
          </div>
          <div class="table-wrap"><table>
            <thead><tr><th>ID</th><th>Pelanggan</th><th>Layanan</th><th>Harga</th><th>Status</th><th>Tanggal</th></tr></thead>
            <tbody>
              <?php foreach ($recentTrx as $t): ?>
              <tr>
                <td class="text-blue fw-bold"><?= htmlspecialchars($t['kode']) ?></td>
                <td><?= htmlspecialchars($t['nama_pelanggan']) ?></td>
                <td><?= htmlspecialchars($t['nama_layanan']) ?></td>
                <td class="fw-bold"><?= formatRupiah($t['total']) ?></td>
                <td><?= statusBadgeHtml($t['status']) ?></td>
                <td class="text-gray"><?= date('d M Y', strtotime($t['tgl_masuk'])) ?></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table></div>
        </div>

        <!-- Analisis AI Python -->
        <div class="ai-section">
          <div class="ai-header">
            <div class="ai-badge">🤖 ANALISIS AI</div>
            <div style="font-size:14px;font-weight:600;color:#0369a1">Insight Otomatis dari Python</div>
          </div>
          <div class="ai-result loading" id="ai-result">
            <span class="spinner"></span> Menjalankan analisis...
          </div>
        </div>
        <script>
        // Muat analisis AI dari Python API
        fetch('api/python_analysis.php?type=dashboard')
          .then(r => r.json())
          .then(d => {
            document.getElementById('ai-result').classList.remove('loading');
            document.getElementById('ai-result').innerHTML = d.html || d.text || 'Tidak ada data.';
          })
          .catch(() => {
            document.getElementById('ai-result').classList.remove('loading');
            document.getElementById('ai-result').textContent = 'Analisis tidak tersedia saat ini.';
          });
        </script>
        <?php

    } elseif ($role === 'kasir') {
        $today = $db->query("SELECT COUNT(*) as c, COALESCE(SUM(total),0) as total FROM transaksi WHERE DATE(tgl_masuk)=CURDATE()")->fetch();
        $proses = $db->query("SELECT COUNT(*) as c FROM transaksi WHERE status != 'selesai'")->fetch();
        $selesai = $db->query("SELECT COUNT(*) as c FROM transaksi WHERE status='selesai' AND DATE(tgl_masuk)=CURDATE()")->fetch();
        $recentTrx = $db->query("SELECT t.*, p.nama as nama_pelanggan, l.nama as nama_layanan FROM transaksi t JOIN pelanggan p ON t.pelanggan_id=p.id JOIN layanan l ON t.layanan_id=l.id ORDER BY t.created_at DESC LIMIT 5")->fetchAll();
        ?>
        <div class="stats-grid">
          <div class="stat-card blue"><div class="icon-wrap">📋</div><div class="label">Transaksi Hari Ini</div><div class="value"><?= $today['c'] ?></div><div class="sub"><?= date('d M Y') ?></div></div>
          <div class="stat-card green"><div class="icon-wrap">💵</div><div class="label">Pendapatan Hari Ini</div><div class="value"><?= formatRupiah($today['total']) ?></div></div>
          <div class="stat-card amber"><div class="icon-wrap">⏳</div><div class="label">Sedang Proses</div><div class="value"><?= $proses['c'] ?></div></div>
          <div class="stat-card purple"><div class="icon-wrap">✅</div><div class="label">Selesai</div><div class="value"><?= $selesai['c'] ?></div></div>
        </div>
        <div class="card">
          <div class="card-header">
            <div class="card-title">Transaksi Terkini</div>
            <button class="btn btn-primary btn-sm" onclick="navigateTo('transaksi-baru')">+ Transaksi Baru</button>
          </div>
          <div class="table-wrap"><table>
            <thead><tr><th>ID</th><th>Pelanggan</th><th>Layanan</th><th>Harga</th><th>Status</th></tr></thead>
            <tbody>
              <?php foreach ($recentTrx as $t): ?>
              <tr>
                <td class="text-blue fw-bold"><?= htmlspecialchars($t['kode']) ?></td>
                <td><?= htmlspecialchars($t['nama_pelanggan']) ?></td>
                <td><?= htmlspecialchars($t['nama_layanan']) ?></td>
                <td class="fw-bold"><?= formatRupiah($t['total']) ?></td>
                <td><?= statusBadgeHtml($t['status']) ?></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table></div>
        </div>
        <?php

    } else { // karyawan
        $antrian = $db->query("SELECT COUNT(*) as c FROM transaksi WHERE status='proses'")->fetch();
        $selesaiHariIni = $db->query("SELECT COUNT(*) as c FROM transaksi WHERE status='selesai' AND DATE(updated_at)=CURDATE()")->fetch();
        $diproses = $db->query("SELECT COUNT(*) as c FROM transaksi WHERE status IN ('dicuci','dikeringkan','disetrika')")->fetch();
        $myQueue = $db->query("SELECT t.*, p.nama as nama_pelanggan, l.nama as nama_layanan FROM transaksi t JOIN pelanggan p ON t.pelanggan_id=p.id JOIN layanan l ON t.layanan_id=l.id WHERE t.status != 'selesai' ORDER BY t.tgl_masuk ASC LIMIT 3")->fetchAll();
        ?>
        <div class="stats-grid">
          <div class="stat-card blue"><div class="icon-wrap">🧺</div><div class="label">Antrian Hari Ini</div><div class="value"><?= $antrian['c'] ?></div></div>
          <div class="stat-card green"><div class="icon-wrap">✅</div><div class="label">Selesai Hari Ini</div><div class="value"><?= $selesaiHariIni['c'] ?></div></div>
          <div class="stat-card amber"><div class="icon-wrap">⏳</div><div class="label">Sedang Diproses</div><div class="value"><?= $diproses['c'] ?></div></div>
        </div>
        <div class="notice info">👷 Halo <?= htmlspecialchars($user['nama']) ?>! Divisi Anda: <strong><?= htmlspecialchars($user['divisi'] ?? '-') ?></strong>.</div>
        <div class="card">
          <div class="card-header">
            <div class="card-title">Laundry Perlu Diproses</div>
            <button class="btn btn-primary btn-sm" onclick="navigateTo('kelola-laundry')">Lihat Semua</button>
          </div>
          <div class="card-body">
            <?php foreach ($myQueue as $t): ?>
            <div class="order-card">
              <div class="order-info">
                <div class="order-id"><?= htmlspecialchars($t['kode']) ?></div>
                <div class="cust-name"><?= htmlspecialchars($t['nama_pelanggan']) ?></div>
                <div class="order-details"><?= htmlspecialchars($t['nama_layanan']) ?> · <?= $t['berat'] ? $t['berat'].' kg' : $t['jumlah'].' pcs' ?></div>
              </div>
              <div class="order-status-col">
                <?= statusBadgeHtml($t['status']) ?>
                <div class="text-gray text-sm"><?= date('d M', strtotime($t['tgl_masuk'])) ?></div>
              </div>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
        <?php
    }
    break;

// ============================================================
case 'layanan':
    $search = $_GET['q'] ?? '';
    $jenis  = $_GET['jenis'] ?? '';
    $sql = "SELECT * FROM layanan WHERE 1=1";
    $params = [];
    if ($search) { $sql .= " AND nama LIKE ?"; $params[] = "%$search%"; }
    if ($jenis)  { $sql .= " AND jenis = ?"; $params[] = $jenis; }
    $sql .= " ORDER BY jenis, nama";
    $stmt = $db->prepare($sql); $stmt->execute($params);
    $layanans = $stmt->fetchAll();
    ?>
    <div class="page-header">
      <div><div class="page-heading">Kelola Layanan</div><div class="page-sub">Manajemen layanan, harga, dan paket laundry</div></div>
      <button class="btn btn-primary" onclick="openAddLayananModal()">+ Tambah Layanan</button>
    </div>
    <div class="toolbar">
      <div class="search-wrap"><span class="search-icon">🔍</span>
        <input type="text" id="search-layanan" placeholder="Cari layanan..." value="<?= htmlspecialchars($search) ?>" oninput="filterLayanan()">
      </div>
      <select class="filter-select" id="filter-jenis" onchange="filterLayanan()">
        <option value="">Semua Jenis</option>
        <option value="Kiloan" <?= $jenis=='Kiloan'?'selected':'' ?>>Kiloan</option>
        <option value="Satuan" <?= $jenis=='Satuan'?'selected':'' ?>>Satuan</option>
        <option value="Tambahan" <?= $jenis=='Tambahan'?'selected':'' ?>>Tambahan</option>
      </select>
    </div>
    <div class="card">
      <div class="table-wrap"><table>
        <thead><tr><th>Nama Layanan</th><th>Jenis</th><th>Harga</th><th>Satuan</th><th>Estimasi</th><th>Status</th><th>Aksi</th></tr></thead>
        <tbody id="tb-layanan">
          <?php foreach ($layanans as $l): ?>
          <tr>
            <td class="fw-bold"><?= htmlspecialchars($l['nama']) ?></td>
            <td><span class="badge info"><?= $l['jenis'] ?></span></td>
            <td class="text-green fw-bold"><?= formatRupiah($l['harga']) ?></td>
            <td class="text-gray"><?= htmlspecialchars($l['satuan']) ?></td>
            <td class="text-gray"><?= htmlspecialchars($l['estimasi'] ?? '-') ?></td>
            <td><span class="badge <?= $l['status']=='Aktif'?'success':'warning' ?>"><?= $l['status'] ?></span></td>
            <td><div class="action-btns">
              <button class="btn btn-outline btn-sm" onclick="editLayanan(<?= $l['id'] ?>)">✏️ Edit</button>
              <button class="btn btn-danger btn-sm" onclick="deleteLayanan(<?= $l['id'] ?>)">🗑️</button>
            </div></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table></div>
    </div>
    <script>
    function filterLayanan() {
      const q = document.getElementById('search-layanan').value;
      const j = document.getElementById('filter-jenis').value;
      fetch(`api/page.php?page=layanan&q=${encodeURIComponent(q)}&jenis=${encodeURIComponent(j)}`)
        .then(r=>r.text()).then(html=>{
          const tmp = document.createElement('div');
          tmp.innerHTML = html;
          const tb = tmp.querySelector('#tb-layanan');
          if (tb) document.getElementById('tb-layanan').innerHTML = tb.innerHTML;
        });
    }

    function openAddLayananModal(data = null) {
      const isEdit = data !== null;
      openModal(isEdit ? 'Edit Layanan' : 'Tambah Layanan Baru', `
        <input type="hidden" id="lay-id" value="${data?.id ?? ''}">
        <div class="form-row">
          <div class="field"><label>Nama Layanan</label><input type="text" id="lay-nama" placeholder="cth: Kiloan Reguler" value="${data?.nama ?? ''}"></div>
          <div class="field"><label>Jenis</label><select id="lay-jenis">
            <option value="Kiloan" ${data?.jenis=='Kiloan'?'selected':''}>Kiloan</option>
            <option value="Satuan" ${data?.jenis=='Satuan'?'selected':''}>Satuan</option>
            <option value="Tambahan" ${data?.jenis=='Tambahan'?'selected':''}>Tambahan</option>
          </select></div>
        </div>
        <div class="form-row">
          <div class="field"><label>Harga (Rp)</label><input type="number" id="lay-harga" placeholder="9000" value="${data?.harga ?? ''}"></div>
          <div class="field"><label>Satuan</label><select id="lay-satuan">
            <option value="/kg" ${data?.satuan=='/kg'?'selected':''}>/kg</option>
            <option value="/pcs" ${data?.satuan=='/pcs'?'selected':''}>/pcs</option>
            <option value="flat" ${data?.satuan=='flat'?'selected':''}>flat</option>
          </select></div>
        </div>
        <div class="field"><label>Estimasi Pengerjaan</label><input type="text" id="lay-estimasi" placeholder="cth: 2-3 hari" value="${data?.estimasi ?? ''}"></div>
        <div class="field"><label>Deskripsi (opsional)</label><textarea id="lay-desc" placeholder="Deskripsi layanan...">${data?.deskripsi ?? ''}</textarea></div>
        <div class="field"><label>Status</label><select id="lay-status">
          <option value="Aktif" ${(!data||data?.status=='Aktif')?'selected':''}>Aktif</option>
          <option value="Nonaktif" ${data?.status=='Nonaktif'?'selected':''}>Nonaktif</option>
        </select></div>
      `, `<button class="btn btn-outline" onclick="closeModalDirect()">Batal</button>
          <button class="btn btn-primary" onclick="saveLayanan()">Simpan Layanan</button>`);
    }

    async function saveLayanan() {
      const id = document.getElementById('lay-id').value;
      const data = {
        id: id || null,
        nama: document.getElementById('lay-nama').value,
        jenis: document.getElementById('lay-jenis').value,
        harga: document.getElementById('lay-harga').value,
        satuan: document.getElementById('lay-satuan').value,
        estimasi: document.getElementById('lay-estimasi').value,
        deskripsi: document.getElementById('lay-desc').value,
        status: document.getElementById('lay-status').value,
      };
      const r = await apiPost('api/layanan.php', data);
      if (r.success) { closeModalDirect(); showToast(r.message); navigateTo('layanan'); }
      else showToast(r.message, 'error');
    }

    async function editLayanan(id) {
      const r = await apiGet(`api/layanan.php?id=${id}`);
      if (r.success) openAddLayananModal(r.data);
    }

    async function deleteLayanan(id) {
      if (!confirm('Hapus layanan ini?')) return;
      const r = await apiPost('api/layanan.php', { action: 'delete', id });
      if (r.success) { showToast(r.message); navigateTo('layanan'); }
      else showToast(r.message, 'error');
    }
    </script>
    <?php
    break;

// ============================================================
case 'transaksi-baru':
    $layanans      = $db->query("SELECT * FROM layanan WHERE status='Aktif' ORDER BY jenis, nama")->fetchAll();
    $pelangganList = $db->query("SELECT id, nama, telepon FROM pelanggan ORDER BY nama")->fetchAll();
    ?>
    <div class="page-header">
      <div><div class="page-heading">Transaksi Baru</div><div class="page-sub">Input transaksi & pilih metode pembayaran</div></div>
    </div>
    <div style="max-width:640px">
      <div class="card">
        <div class="card-header"><div class="card-title">📋 Data Transaksi</div></div>
        <div class="card-body">

          <!-- PELANGGAN -->
          <div class="field">
            <label>Pelanggan</label>
            <select id="trx-pelanggan" onchange="checkPelangganBaru()">
              <option value="">-- Pilih Pelanggan --</option>
              <?php foreach ($pelangganList as $p): ?>
              <option value="<?= $p['id'] ?>"><?= htmlspecialchars($p['nama']) ?><?= $p['telepon'] ? ' — '.$p['telepon'] : '' ?></option>
              <?php endforeach; ?>
              <option value="baru">➕ Pelanggan Baru</option>
            </select>
          </div>
          <div id="form-pelanggan-baru" style="display:none;background:var(--gray-50);border-radius:8px;padding:14px;margin-bottom:16px">
            <div class="form-row">
              <div class="field"><label>Nama</label><input type="text" id="trx-nama-baru" placeholder="Nama lengkap"></div>
              <div class="field"><label>Telepon</label><input type="text" id="trx-telp-baru" placeholder="08xxx"></div>
            </div>
          </div>

          <!-- LAYANAN -->
          <div class="field">
            <label>Layanan Utama</label>
            <select id="trx-layanan" onchange="updateHargaLayanan()">
              <option value="">-- Pilih Layanan --</option>
              <?php foreach ($layanans as $l): if ($l['jenis']==='Tambahan') continue; ?>
              <option value="<?= $l['id'] ?>"
                data-harga="<?= $l['harga'] ?>"
                data-satuan="<?= htmlspecialchars($l['satuan']) ?>"
                data-jenis="<?= $l['jenis'] ?>"
                data-nama="<?= htmlspecialchars($l['nama']) ?>">
                <?= htmlspecialchars($l['nama']) ?> — <?= formatRupiah($l['harga']) ?><?= htmlspecialchars($l['satuan']) ?>
              </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div id="field-berat" class="field" style="display:none">
            <label>Berat (kg)</label>
            <input type="number" id="trx-berat" step="0.1" min="0.1" placeholder="3.5" oninput="hitungTotal()">
          </div>
          <div id="field-pcs" class="field" style="display:none">
            <label>Jumlah (pcs)</label>
            <input type="number" id="trx-pcs" min="1" value="1" oninput="hitungTotal()">
          </div>

          <!-- LAYANAN TAMBAHAN -->
          <div class="field">
            <label>Layanan Tambahan</label>
            <div style="display:flex;flex-wrap:wrap;gap:10px" id="tambahan-list">
              <?php foreach ($layanans as $l): if ($l['jenis']!=='Tambahan') continue; ?>
              <label style="display:flex;align-items:center;gap:6px;cursor:pointer;font-size:13px;padding:8px 12px;border:1.5px solid var(--gray-200);border-radius:8px;background:white;transition:all .15s" id="lbl-tambahan-<?= $l['id'] ?>">
                <input type="checkbox" class="cb-tambahan" value="<?= $l['id'] ?>"
                  data-harga="<?= $l['harga'] ?>"
                  data-nama="<?= htmlspecialchars($l['nama']) ?>"
                  onchange="hitungTotal();styleCheckboxLabel(this)">
                <?= htmlspecialchars($l['nama']) ?> <strong>(<?= formatRupiah($l['harga']) ?>)</strong>
              </label>
              <?php endforeach; ?>
            </div>
          </div>

          <!-- CATATAN -->
          <div class="field">
            <label>Catatan</label>
            <textarea id="trx-catatan" placeholder="Catatan khusus (opsional)..."></textarea>
          </div>

          <!-- RINGKASAN HARGA -->
          <div style="background:var(--blue-light);border-radius:10px;padding:16px;margin-bottom:20px">
            <div style="display:flex;justify-content:space-between;font-size:13px;padding:4px 0">
              <span>Subtotal Layanan</span><span id="lbl-subtotal" class="fw-bold">Rp 0</span>
            </div>
            <div style="display:flex;justify-content:space-between;font-size:13px;padding:4px 0">
              <span>Tambahan</span><span id="lbl-tambahan-total" class="fw-bold">Rp 0</span>
            </div>
            <hr style="border-color:#bfdbfe;margin:10px 0">
            <div style="display:flex;justify-content:space-between;font-size:18px;font-weight:800;color:var(--blue)">
              <span>TOTAL</span><span id="lbl-total">Rp 0</span>
            </div>
          </div>

          <!-- METODE PEMBAYARAN -->
          <div class="field">
            <label>💳 Metode Pembayaran</label>
            <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:8px" id="metode-list">
              <?php
              $metodes = [
                ['id'=>'tunai',   'icon'=>'💵','label'=>'Tunai'],
                ['id'=>'transfer','icon'=>'🏦','label'=>'Transfer'],
                ['id'=>'qris',    'icon'=>'📱','label'=>'QRIS'],
              ];
              foreach ($metodes as $m): ?>
              <label id="mlbl-<?= $m['id'] ?>" style="display:flex;flex-direction:column;align-items:center;gap:6px;padding:12px 8px;border:2px solid var(--gray-200);border-radius:10px;cursor:pointer;background:white;transition:all .2s;font-size:13px;font-weight:600;color:var(--gray-600)">
                <input type="radio" name="metode-bayar" value="<?= $m['id'] ?>" style="display:none" onchange="pilihMetode('<?= $m['id'] ?>')">
                <span style="font-size:22px"><?= $m['icon'] ?></span>
                <?= $m['label'] ?>
              </label>
              <?php endforeach; ?>
            </div>
          </div>

          <!-- INPUT TUNAI -->
          <div id="field-tunai" style="display:none">
            <div class="field">
              <label>Jumlah Uang Diterima</label>
              <input type="number" id="trx-dibayar" placeholder="cth: 50000" oninput="hitungKembalian()">
            </div>
            <div style="display:flex;justify-content:space-between;background:#f0fdf4;padding:12px;border-radius:8px;font-size:14px">
              <span>Kembalian</span>
              <span id="lbl-kembalian" class="fw-bold text-green" style="font-size:16px">Rp 0</span>
            </div>
          </div>

          <button class="btn btn-primary" style="width:100%;margin-top:16px;padding:14px;font-size:15px" onclick="simpanTransaksi()">
            💾 Simpan & Cetak Struk
          </button>
        </div>
      </div>
    </div>

    <script>
    let hargaSatuan = 0, jenisLayanan = '';

    function checkPelangganBaru() {
      const v = document.getElementById('trx-pelanggan').value;
      document.getElementById('form-pelanggan-baru').style.display = v === 'baru' ? 'block' : 'none';
    }

    function updateHargaLayanan() {
      const sel = document.getElementById('trx-layanan');
      const opt = sel.options[sel.selectedIndex];
      hargaSatuan  = parseFloat(opt.dataset.harga || 0);
      jenisLayanan = opt.dataset.jenis || '';
      document.getElementById('field-berat').style.display = jenisLayanan==='Kiloan' ? 'block' : 'none';
      document.getElementById('field-pcs').style.display   = jenisLayanan==='Satuan' ? 'block' : 'none';
      hitungTotal();
    }

    function styleCheckboxLabel(cb) {
      const lbl = cb.closest('label');
      if (!lbl) return;
      lbl.style.borderColor  = cb.checked ? 'var(--blue)' : 'var(--gray-200)';
      lbl.style.background   = cb.checked ? 'var(--blue-light)' : 'white';
      lbl.style.color        = cb.checked ? 'var(--blue)' : '';
    }

    function hitungTotal() {
      let subtotal = 0;
      if (jenisLayanan === 'Kiloan') {
        subtotal = (parseFloat(document.getElementById('trx-berat').value)||0) * hargaSatuan;
      } else if (jenisLayanan === 'Satuan') {
        subtotal = (parseInt(document.getElementById('trx-pcs').value)||0) * hargaSatuan;
      }
      let tambahan = 0;
      document.querySelectorAll('.cb-tambahan:checked').forEach(cb => {
        tambahan += parseFloat(cb.dataset.harga||0);
      });
      const total = subtotal + tambahan;
      document.getElementById('lbl-subtotal').textContent      = 'Rp ' + subtotal.toLocaleString('id-ID');
      document.getElementById('lbl-tambahan-total').textContent = 'Rp ' + tambahan.toLocaleString('id-ID');
      document.getElementById('lbl-total').textContent          = 'Rp ' + total.toLocaleString('id-ID');
      hitungKembalian();
    }

    function pilihMetode(id) {
      document.querySelectorAll('#metode-list label').forEach(l => {
        l.style.borderColor = 'var(--gray-200)';
        l.style.background  = 'white';
        l.style.color       = 'var(--gray-600)';
      });
      const lbl = document.getElementById('mlbl-'+id);
      if (lbl) { lbl.style.borderColor='var(--blue)'; lbl.style.background='var(--blue-light)'; lbl.style.color='var(--blue)'; }
      document.getElementById('field-tunai').style.display = id === 'tunai' ? 'block' : 'none';
    }

    function hitungKembalian() {
      const total   = parseInt(document.getElementById('lbl-total').textContent.replace(/[^0-9]/g,''))||0;
      const dibayar = parseInt(document.getElementById('trx-dibayar')?.value)||0;
      document.getElementById('lbl-kembalian').textContent = 'Rp ' + Math.max(0, dibayar-total).toLocaleString('id-ID');
    }

    function getMetodeBayar() {
      const sel = document.querySelector('input[name="metode-bayar"]:checked');
      return sel ? sel.value : null;
    }

    async function simpanTransaksi() {
      const pelangganId = document.getElementById('trx-pelanggan').value;
      if (!pelangganId) { showToast('Pilih pelanggan!','error'); return; }
      const layananId = document.getElementById('trx-layanan').value;
      if (!layananId) { showToast('Pilih layanan!','error'); return; }
      const metode = getMetodeBayar();
      if (!metode) { showToast('Pilih metode pembayaran!','error'); return; }

      const berat  = document.getElementById('trx-berat').value || null;
      const pcs    = document.getElementById('trx-pcs').value || null;
      const dibayar= parseInt(document.getElementById('trx-dibayar')?.value)||0;
      const totalEl= document.getElementById('lbl-total').textContent;
      const total  = parseInt(totalEl.replace(/[^0-9]/g,''))||0;

      if (metode === 'tunai' && dibayar < total) {
        showToast('Uang tidak cukup! Kurang Rp '+(total-dibayar).toLocaleString('id-ID'),'error');
        return;
      }

      const tambahan = [];
      document.querySelectorAll('.cb-tambahan:checked').forEach(cb => {
        tambahan.push({ id: cb.value, nama: cb.dataset.nama, harga: cb.dataset.harga });
      });

      const payload = {
        pelanggan_id: pelangganId === 'baru' ? null : pelangganId,
        nama_baru: pelangganId === 'baru' ? document.getElementById('trx-nama-baru').value : null,
        telp_baru: pelangganId === 'baru' ? document.getElementById('trx-telp-baru').value : null,
        layanan_id: layananId,
        berat, jumlah: pcs || 1,
        tambahan,
        metode_bayar: metode,
        dibayar: dibayar,
        catatan: document.getElementById('trx-catatan').value,
      };

      const r = await apiPost('api/transaksi.php', payload);
      if (r.success) {
        cetakStruk(r.data, metode, dibayar, total);
        showToast('Transaksi ' + r.data.kode + ' berhasil! 🎉');
        navigateTo('monitoring');
      } else {
        showToast(r.message || 'Gagal menyimpan', 'error');
      }
    }

    function cetakStruk(data, metode, dibayar, total) {
      const kembalian = metode === 'tunai' ? Math.max(0, dibayar - total) : 0;
      const metodeLabel = { tunai:'💵 Tunai', transfer:'🏦 Transfer Bank', qris:'📱 QRIS' };
      const w = window.open('', '_blank', 'width=360,height=600');
      w.document.write(`<!DOCTYPE html><html><head><title>Struk — ${data.kode}</title>
      <style>
        *{box-sizing:border-box;margin:0;padding:0}
        body{font-family:'Courier New',monospace;font-size:13px;padding:20px 16px;max-width:320px;margin:0 auto;color:#111}
        .center{text-align:center}.bold{font-weight:700}
        .logo{font-size:18px;font-weight:900;margin-bottom:2px}
        .line{border:none;border-top:1px dashed #999;margin:10px 0}
        .row{display:flex;justify-content:space-between;padding:3px 0}
        .total-row{display:flex;justify-content:space-between;padding:6px 0;font-weight:700;font-size:15px;border-top:2px solid #111;margin-top:6px}
        .kembalian{display:flex;justify-content:space-between;padding:4px 0;font-weight:700;font-size:14px}
        @media print{button{display:none}}
      </style></head><body>
        <div class="center">
          <div class="logo">🧺 LAUNDRYPRO</div>
          <div style="font-size:11px;color:#555">Struk Pembayaran</div>
        </div>
        <hr class="line">
        <div class="row"><span>No. Transaksi</span><span class="bold">${data.kode}</span></div>
        <div class="row"><span>Tanggal</span><span>${new Date().toLocaleDateString('id-ID',{day:'2-digit',month:'short',year:'numeric'})}</span></div>
        <div class="row"><span>Jam</span><span>${new Date().toLocaleTimeString('id-ID',{hour:'2-digit',minute:'2-digit'})}</span></div>
        <div class="row"><span>Pelanggan</span><span>${data.nama_pelanggan || '-'}</span></div>
        <hr class="line">
        <div class="row"><span>${data.nama_layanan}</span><span>Rp ${parseInt(data.subtotal||0).toLocaleString('id-ID')}</span></div>
        ${(data.tambahan_list||[]).map(t=>`<div class="row"><span>+ ${t.nama}</span><span>Rp ${parseInt(t.harga).toLocaleString('id-ID')}</span></div>`).join('')}
        <div class="total-row"><span>TOTAL</span><span>Rp ${total.toLocaleString('id-ID')}</span></div>
        <div class="row" style="padding-top:8px"><span>Metode</span><span class="bold">${metodeLabel[metode]||metode}</span></div>
        ${metode==='tunai' ? `
        <div class="row"><span>Dibayar</span><span>Rp ${dibayar.toLocaleString('id-ID')}</span></div>
        <div class="kembalian"><span>Kembalian</span><span>Rp ${kembalian.toLocaleString('id-ID')}</span></div>` : ''}
        <hr class="line">
        <div class="center" style="font-size:11px;color:#666;margin-top:8px">
          Estimasi selesai: <strong>${data.tgl_selesai || '-'}</strong><br>
          Terima kasih sudah mempercayakan<br>cucian Anda kepada kami! 🙏
        </div>
        <div style="text-align:center;margin-top:16px">
          <button onclick="window.print()" style="padding:8px 20px;background:#1a73e8;color:white;border:none;border-radius:6px;cursor:pointer;font-weight:700">🖨️ Cetak Struk</button>
        </div>
      </body></html>`);
      w.document.close();
    }
    </script>
    <?php
    break;

// ============================================================
case 'monitoring':
    $status = $_GET['status'] ?? '';
    $sql = "SELECT t.*, p.nama as nama_pelanggan, l.nama as nama_layanan FROM transaksi t JOIN pelanggan p ON t.pelanggan_id=p.id JOIN layanan l ON t.layanan_id=l.id WHERE 1=1";
    $params = [];
    if ($status) { $sql .= " AND t.status=?"; $params[] = $status; }
    $sql .= " ORDER BY t.created_at DESC LIMIT 50";
    $stmt = $db->prepare($sql); $stmt->execute($params);
    $trxs = $stmt->fetchAll();
    ?>
    <div class="page-header">
      <div><div class="page-heading">Monitoring Transaksi</div></div>
    </div>
    <div class="toolbar">
      <div class="search-wrap"><span class="search-icon">🔍</span><input type="text" id="srch-trx" placeholder="Cari ID / nama pelanggan..." oninput="filterTrx()"></div>
      <select class="filter-select" id="filter-status" onchange="filterTrx()">
        <option value="">Semua Status</option>
        <option value="proses" <?= $status=='proses'?'selected':'' ?>>Menunggu</option>
        <option value="dicuci" <?= $status=='dicuci'?'selected':'' ?>>Dicuci</option>
        <option value="dikeringkan" <?= $status=='dikeringkan'?'selected':'' ?>>Dikeringkan</option>
        <option value="disetrika" <?= $status=='disetrika'?'selected':'' ?>>Disetrika</option>
        <option value="selesai" <?= $status=='selesai'?'selected':'' ?>>Selesai</option>
      </select>
    </div>
    <div class="card">
      <div class="table-wrap"><table>
        <thead><tr><th>ID</th><th>Pelanggan</th><th>Layanan</th><th>Berat/Jml</th><th>Total</th><th>Status</th><th>Tgl Masuk</th><th>Aksi</th></tr></thead>
        <tbody id="tb-trx">
          <?php foreach ($trxs as $t): ?>
          <tr>
            <td class="text-blue fw-bold"><?= htmlspecialchars($t['kode']) ?></td>
            <td class="fw-bold"><?= htmlspecialchars($t['nama_pelanggan']) ?></td>
            <td><?= htmlspecialchars($t['nama_layanan']) ?></td>
            <td class="text-gray"><?= $t['berat'] ? $t['berat'].' kg' : $t['jumlah'].' pcs' ?></td>
            <td class="fw-bold"><?= formatRupiah($t['total']) ?></td>
            <td><?= statusBadgeHtml($t['status']) ?></td>
            <td class="text-gray"><?= date('d M Y', strtotime($t['tgl_masuk'])) ?></td>
            <td><button class="btn btn-outline btn-sm" onclick="detailTrx(<?= $t['id'] ?>)">Detail</button></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table></div>
    </div>
    <script>
    function filterTrx() {
      const q = document.getElementById('srch-trx').value.toLowerCase();
      document.querySelectorAll('#tb-trx tr').forEach(tr => {
        tr.style.display = tr.textContent.toLowerCase().includes(q) ? '' : 'none';
      });
    }
    async function detailTrx(id) {
      const r = await apiGet(`api/transaksi.php?id=${id}`);
      if (!r.success) return;
      const t = r.data;
      const steps = ['proses','dicuci','dikeringkan','disetrika','selesai'];
      const stepLabels = ['Proses','Dicuci','Dikeringkan','Disetrika','Selesai'];
      const curIdx = steps.indexOf(t.status);
      let stepHtml = '<div class="status-stepper">';
      steps.forEach((s,i) => {
        const cls = i < curIdx ? 'done' : i === curIdx ? 'current' : '';
        stepHtml += `<div class="step ${cls}"><div class="step-dot">${i < curIdx ? '✓' : i+1}</div><div class="step-label">${stepLabels[i]}</div></div>`;
        if (i < steps.length-1) stepHtml += `<div class="step-line ${i < curIdx ? 'done' : ''}"></div>`;
      });
      stepHtml += '</div>';
      openModal('Detail ' + t.kode, `
        <div class="form-row" style="margin-bottom:12px">
          <div><div class="text-gray text-sm">Pelanggan</div><div class="fw-bold">${t.nama_pelanggan}</div></div>
          <div><div class="text-gray text-sm">Layanan</div><div class="fw-bold">${t.nama_layanan}</div></div>
        </div>
        <div class="form-row" style="margin-bottom:16px">
          <div><div class="text-gray text-sm">Berat/Jml</div><div class="fw-bold">${t.berat ? t.berat+' kg' : t.jumlah+' pcs'}</div></div>
          <div><div class="text-gray text-sm">Total</div><div class="fw-bold text-green">Rp ${parseInt(t.total).toLocaleString('id-ID')}</div></div>
        </div>
        <div class="card-title mb-16">Status Pengerjaan</div>
        ${stepHtml}
      `, `<button class="btn btn-outline" onclick="closeModalDirect()">Tutup</button>`);
    }
    </script>
    <?php
    break;

// ============================================================
case 'pelanggan':
    $pelangganList = $db->query("SELECT p.*, COUNT(t.id) as jml_trx, COALESCE(SUM(t.total),0) as total_belanja, MAX(t.tgl_masuk) as tgl_terakhir FROM pelanggan p LEFT JOIN transaksi t ON p.id=t.pelanggan_id GROUP BY p.id ORDER BY jml_trx DESC")->fetchAll();
    ?>
    <div class="page-header">
      <div><div class="page-heading">Data Pelanggan</div></div>
      <button class="btn btn-primary" onclick="tambahPelangganModal()">+ Tambah Pelanggan</button>
    </div>
    <div class="toolbar">
      <div class="search-wrap"><span class="search-icon">🔍</span><input type="text" placeholder="Cari nama pelanggan..." oninput="filterTable(this,'tb-pel')"></div>
    </div>
    <div class="card">
      <div class="table-wrap"><table>
        <thead><tr><th>Nama</th><th>Telepon</th><th>Jml Transaksi</th><th>Total Belanja</th><th>Transaksi Terakhir</th><th>Aksi</th></tr></thead>
        <tbody id="tb-pel">
          <?php foreach ($pelangganList as $p): ?>
          <tr>
            <td class="fw-bold"><?= htmlspecialchars($p['nama']) ?></td>
            <td class="text-gray"><?= htmlspecialchars($p['telepon'] ?? '-') ?></td>
            <td style="text-align:center"><span class="badge info"><?= $p['jml_trx'] ?>x</span></td>
            <td class="text-green fw-bold"><?= formatRupiah($p['total_belanja']) ?></td>
            <td class="text-gray"><?= $p['tgl_terakhir'] ? date('d M Y', strtotime($p['tgl_terakhir'])) : '-' ?></td>
            <td><button class="btn btn-outline btn-sm" onclick="detailPelanggan(<?= $p['id'] ?>)">Detail</button></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table></div>
    </div>
    <script>
    function filterTable(el, tbId) {
      const q = el.value.toLowerCase();
      document.querySelectorAll('#'+tbId+' tr').forEach(tr => {
        tr.style.display = tr.textContent.toLowerCase().includes(q) ? '' : 'none';
      });
    }
    function tambahPelangganModal() {
      openModal('Tambah Pelanggan', `
        <div class="form-row">
          <div class="field"><label>Nama Lengkap</label><input type="text" id="pel-nama"></div>
          <div class="field"><label>Telepon</label><input type="text" id="pel-telp"></div>
        </div>
        <div class="field"><label>Alamat</label><textarea id="pel-alamat"></textarea></div>
      `, `<button class="btn btn-outline" onclick="closeModalDirect()">Batal</button>
          <button class="btn btn-primary" onclick="simpanPelanggan()">Simpan</button>`);
    }
    async function simpanPelanggan() {
      const r = await apiPost('api/pelanggan.php', {
        nama: document.getElementById('pel-nama').value,
        telepon: document.getElementById('pel-telp').value,
        alamat: document.getElementById('pel-alamat').value,
      });
      if (r.success) { closeModalDirect(); showToast(r.message); navigateTo('pelanggan'); }
      else showToast(r.message,'error');
    }
    async function detailPelanggan(id) {
      const r = await apiGet(`api/pelanggan.php?id=${id}`);
      if (!r.success) return;
      const p = r.data;
      const trxHtml = (p.transaksi||[]).map(t=>`<tr>
        <td class="text-blue fw-bold">${t.kode}</td>
        <td>${t.nama_layanan}</td>
        <td class="fw-bold">Rp ${parseInt(t.total).toLocaleString('id-ID')}</td>
      </tr>`).join('');
      openModal('Detail: ' + p.nama, `
        <div class="stats-grid" style="grid-template-columns:1fr 1fr;margin-bottom:16px">
          <div class="stat-card blue" style="padding:14px"><div class="label">Total Transaksi</div><div class="value" style="font-size:20px">${p.jml_trx}x</div></div>
          <div class="stat-card green" style="padding:14px"><div class="label">Total Belanja</div><div class="value" style="font-size:20px">Rp ${parseInt(p.total_belanja||0).toLocaleString('id-ID')}</div></div>
        </div>
        <div class="card-title mb-16">Riwayat Transaksi</div>
        <div class="table-wrap"><table><thead><tr><th>ID</th><th>Layanan</th><th>Total</th></tr></thead>
        <tbody>${trxHtml}</tbody></table></div>
      `, `<button class="btn btn-outline" onclick="closeModalDirect()">Tutup</button>`);
    }
    </script>
    <?php
    break;

// ============================================================
case 'laporan':
    $bulan = $_GET['bulan'] ?? date('n');
    $tahun = $_GET['tahun'] ?? date('Y');
    $summary = $db->prepare("SELECT COUNT(*) as jml_trx, COALESCE(SUM(total),0) as total_pemasukan FROM transaksi WHERE MONTH(tgl_masuk)=? AND YEAR(tgl_masuk)=?");
    $summary->execute([$bulan, $tahun]);
    $sm = $summary->fetch();
    $pengeluaran = $db->prepare("SELECT COALESCE(SUM(jumlah),0) as total FROM pengeluaran WHERE MONTH(tgl)=? AND YEAR(tgl)=?");
    $pengeluaran->execute([$bulan, $tahun]);
    $peng = $pengeluaran->fetch();
    $laba = $sm['total_pemasukan'] - $peng['total'];
    $detailPeng = $db->prepare("SELECT * FROM pengeluaran WHERE MONTH(tgl)=? AND YEAR(tgl)=? ORDER BY tgl");
    $detailPeng->execute([$bulan, $tahun]);
    $pengList = $detailPeng->fetchAll();
    $trxList = $db->prepare("SELECT t.*, p.nama as nama_pelanggan, l.nama as nama_layanan FROM transaksi t JOIN pelanggan p ON t.pelanggan_id=p.id JOIN layanan l ON t.layanan_id=l.id WHERE MONTH(t.tgl_masuk)=? AND YEAR(t.tgl_masuk)=? ORDER BY t.tgl_masuk DESC");
    $trxList->execute([$bulan, $tahun]);
    $trxs = $trxList->fetchAll();
    $bulanNama = ['','Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
    ?>
    <div class="page-header">
      <div><div class="page-heading">Laporan Keuangan</div></div>
      <div style="display:flex;gap:8px;align-items:center">
        <select class="filter-select" id="sel-bulan" onchange="loadLaporan()">
          <?php for ($m=1;$m<=12;$m++): ?>
          <option value="<?= $m ?>" <?= $m==$bulan?'selected':'' ?>><?= $bulanNama[$m] ?></option>
          <?php endfor; ?>
        </select>
        <select class="filter-select" id="sel-tahun" onchange="loadLaporan()">
          <?php for ($y=date('Y');$y>=date('Y')-3;$y--): ?>
          <option value="<?= $y ?>" <?= $y==$tahun?'selected':'' ?>><?= $y ?></option>
          <?php endfor; ?>
        </select>
      </div>
    </div>
    <div class="stats-grid">
      <div class="stat-card green"><div class="icon-wrap">💰</div><div class="label">Total Pemasukan</div><div class="value"><?= formatRupiah($sm['total_pemasukan']) ?></div><div class="sub"><?= $sm['jml_trx'] ?> transaksi</div></div>
      <div class="stat-card blue"><div class="icon-wrap">📦</div><div class="label">Jumlah Transaksi</div><div class="value"><?= $sm['jml_trx'] ?></div></div>
      <div class="stat-card red"><div class="icon-wrap">💸</div><div class="label">Total Pengeluaran</div><div class="value"><?= formatRupiah($peng['total']) ?></div></div>
      <div class="stat-card amber"><div class="icon-wrap">📊</div><div class="label">Laba Bersih</div><div class="value"><?= formatRupiah($laba) ?></div><div class="sub">Margin <?= $sm['total_pemasukan'] > 0 ? round(($laba/$sm['total_pemasukan'])*100, 1).'%' : '0%' ?></div></div>
    </div>

    <!-- Analisis AI -->
    <div class="ai-section">
      <div class="ai-header">
        <div class="ai-badge">🤖 ANALISIS AI PYTHON</div>
        <div style="font-size:14px;font-weight:600;color:#0369a1">Insight Laporan Keuangan</div>
      </div>
      <div class="ai-result loading" id="ai-laporan">
        <span class="spinner"></span> Menjalankan analisis Python...
      </div>
    </div>

    <div class="dash-row mt-16">
      <div class="card">
        <div class="card-header"><div class="card-title">Detail Pengeluaran</div><button class="btn btn-primary btn-sm" onclick="tambahPengeluaranModal()">+ Tambah</button></div>
        <div class="card-body">
          <?php foreach ($pengList as $pg): ?>
          <div style="display:flex;justify-content:space-between;padding:10px 0;border-bottom:1px solid var(--gray-100)">
            <div><div class="fw-bold" style="font-size:13px"><?= htmlspecialchars($pg['nama']) ?></div>
            <div class="text-gray text-sm"><?= htmlspecialchars($pg['kategori'] ?? '') ?> · <?= date('d M', strtotime($pg['tgl'])) ?></div></div>
            <span class="fw-bold text-red"><?= formatRupiah($pg['jumlah']) ?></span>
          </div>
          <?php endforeach; ?>
          <?php if (empty($pengList)): ?><div class="text-gray" style="padding:16px 0;text-align:center">Belum ada pengeluaran</div><?php endif; ?>
        </div>
      </div>
      <div class="card">
        <div class="card-header"><div class="card-title">Ringkasan Transaksi</div></div>
        <div class="card-body">
          <?php foreach (array_slice($trxs, 0, 8) as $t): ?>
          <div style="display:flex;justify-content:space-between;align-items:center;padding:9px 0;border-bottom:1px solid var(--gray-100)">
            <div><div class="fw-bold" style="font-size:13px"><?= htmlspecialchars($t['nama_pelanggan']) ?></div>
            <div class="text-gray text-sm"><?= htmlspecialchars($t['nama_layanan']) ?></div></div>
            <div style="text-align:right"><div class="fw-bold text-green" style="font-size:13px"><?= formatRupiah($t['total']) ?></div>
            <div><?= statusBadgeHtml($t['status']) ?></div></div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
    <script>
    function loadLaporan() {
      const b = document.getElementById('sel-bulan').value;
      const y = document.getElementById('sel-tahun').value;
      fetch(`api/page.php?page=laporan&bulan=${b}&tahun=${y}`)
        .then(r=>r.text()).then(html=>{ document.getElementById('content').innerHTML = html; });
    }
    // AI analysis
    fetch('api/python_analysis.php?type=laporan&bulan=<?= $bulan ?>&tahun=<?= $tahun ?>')
      .then(r=>r.json())
      .then(d => {
        document.getElementById('ai-laporan').classList.remove('loading');
        document.getElementById('ai-laporan').innerHTML = d.html || d.text || 'Tidak ada data.';
      })
      .catch(() => {
        document.getElementById('ai-laporan').classList.remove('loading');
        document.getElementById('ai-laporan').textContent = 'Analisis tidak tersedia.';
      });
    function tambahPengeluaranModal() {
      openModal('Tambah Pengeluaran', `
        <div class="field"><label>Nama Pengeluaran</label><input type="text" id="peng-nama" placeholder="cth: Deterjen 10kg"></div>
        <div class="form-row">
          <div class="field"><label>Jumlah (Rp)</label><input type="number" id="peng-jumlah" placeholder="280000"></div>
          <div class="field"><label>Kategori</label><select id="peng-kat">
            <option>Deterjen</option><option>Pewangi</option><option>Listrik</option><option>Air</option><option>Lainnya</option>
          </select></div>
        </div>
        <div class="field"><label>Tanggal</label><input type="date" id="peng-tgl" value="${new Date().toISOString().split('T')[0]}"></div>
      `, `<button class="btn btn-outline" onclick="closeModalDirect()">Batal</button>
          <button class="btn btn-primary" onclick="simpanPengeluaran()">Simpan</button>`);
    }
    async function simpanPengeluaran() {
      const r = await apiPost('api/pengeluaran.php', {
        nama: document.getElementById('peng-nama').value,
        jumlah: document.getElementById('peng-jumlah').value,
        kategori: document.getElementById('peng-kat').value,
        tgl: document.getElementById('peng-tgl').value,
      });
      if (r.success) { closeModalDirect(); showToast(r.message); loadLaporan(); }
      else showToast(r.message,'error');
    }
    </script>
    <?php
    break;

// ============================================================
case 'penggajian':
    $bulan = (int)($_GET['bulan'] ?? date('n'));
    $tahun = (int)($_GET['tahun'] ?? date('Y'));
    $bulanNama = ['','Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];

    // Data karyawan + penggajian bulan ini
    $stmt = $db->prepare("
        SELECT u.id, u.nama, u.divisi, u.telepon, u.gaji_pokok as gaji_pokok_default,
               pg.id as gaji_id,
               COALESCE(pg.gaji_pokok, u.gaji_pokok) as gaji_pokok,
               COALESCE(pg.lembur, 0)    as lembur,
               COALESCE(pg.bonus, 0)     as bonus,
               COALESCE(pg.potongan, 0)  as potongan,
               COALESCE(pg.total, u.gaji_pokok) as total,
               COALESCE(pg.status, 'draft') as status_gaji,
               pg.keterangan,
               pg.tgl_bayar
        FROM users u
        LEFT JOIN penggajian pg ON u.id = pg.user_id
            AND pg.periode_bulan = ? AND pg.periode_tahun = ?
        WHERE u.role = 'karyawan' AND u.status = 'aktif'
        ORDER BY u.divisi, u.nama
    ");
    $stmt->execute([$bulan, $tahun]);
    $karyawans = $stmt->fetchAll();

    // Hitung ringkasan
    $totalGaji     = array_sum(array_column($karyawans, 'total'));
    $totalLembur   = array_sum(array_column($karyawans, 'lembur'));
    $totalBonus    = array_sum(array_column($karyawans, 'bonus'));
    $totalPotongan = array_sum(array_column($karyawans, 'potongan'));
    $sudahDibayar  = count(array_filter($karyawans, fn($k) => $k['status_gaji'] === 'dibayar'));
    $belumDibayar  = count($karyawans) - $sudahDibayar;

    // Data JSON untuk JS
    $karyawansJson = json_encode($karyawans);
    $tglAkhir = date('t', mktime(0,0,0,$bulan,1,$tahun));
    ?>

    <!-- PAGE HEADER -->
    <div class="page-header">
      <div>
        <div class="page-heading">Penggajian Karyawan</div>
        <div class="page-sub">Kelola gaji pokok, lembur, bonus, dan potongan</div>
      </div>
      <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
        <select class="filter-select" id="pg-bulan" onchange="loadPenggajian()">
          <?php for ($m=1;$m<=12;$m++): ?>
          <option value="<?= $m ?>" <?= $m===$bulan?'selected':'' ?>><?= $bulanNama[$m] ?></option>
          <?php endfor; ?>
        </select>
        <select class="filter-select" id="pg-tahun" onchange="loadPenggajian()">
          <?php for ($y=date('Y');$y>=date('Y')-3;$y--): ?>
          <option value="<?= $y ?>" <?= $y===$tahun?'selected':'' ?>><?= $y ?></option>
          <?php endfor; ?>
        </select>
        <button class="btn btn-outline" onclick="cetakSemuaSlip()">🖨️ Cetak Semua</button>
        <button class="btn btn-success" onclick="bayarSemuaModal()" <?= $belumDibayar===0?'disabled':'' ?>>
          ✅ Bayar Semua (<?= $belumDibayar ?>)
        </button>
      </div>
    </div>

    <!-- NOTICE PERIODE -->
    <div class="notice info">
      💡 Periode gaji: <strong>1 – <?= $tglAkhir ?> <?= $bulanNama[$bulan] ?> <?= $tahun ?></strong>
      &nbsp;|&nbsp; <?= count($karyawans) ?> karyawan aktif
      &nbsp;|&nbsp; <span style="color:#065f46;font-weight:700"><?= $sudahDibayar ?> sudah dibayar</span>
      <?php if ($belumDibayar > 0): ?>
      &nbsp;|&nbsp; <span style="color:#92400e;font-weight:700"><?= $belumDibayar ?> belum dibayar</span>
      <?php endif; ?>
    </div>

    <!-- SUMMARY CARDS -->
    <div class="stats-grid" style="grid-template-columns:repeat(auto-fill,minmax(180px,1fr));margin-bottom:20px">
      <div class="stat-card green">
        <div class="icon-wrap">💰</div>
        <div class="label">Total Penggajian</div>
        <div class="value" style="font-size:20px"><?= formatRupiah($totalGaji) ?></div>
        <div class="sub"><?= count($karyawans) ?> karyawan</div>
      </div>
      <div class="stat-card blue">
        <div class="icon-wrap">⏰</div>
        <div class="label">Total Lembur</div>
        <div class="value" style="font-size:20px"><?= formatRupiah($totalLembur) ?></div>
        <div class="sub">Jam tambahan</div>
      </div>
      <div class="stat-card amber">
        <div class="icon-wrap">🎁</div>
        <div class="label">Total Bonus</div>
        <div class="value" style="font-size:20px"><?= formatRupiah($totalBonus) ?></div>
        <div class="sub">Insentif kinerja</div>
      </div>
      <div class="stat-card red">
        <div class="icon-wrap">✂️</div>
        <div class="label">Total Potongan</div>
        <div class="value" style="font-size:20px"><?= formatRupiah($totalPotongan) ?></div>
        <div class="sub">Absen / denda</div>
      </div>
      <div class="stat-card <?= $belumDibayar > 0 ? 'amber' : 'teal' ?>">
        <div class="icon-wrap"><?= $belumDibayar > 0 ? '⏳' : '✅' ?></div>
        <div class="label">Status Bayar</div>
        <div class="value" style="font-size:20px"><?= $sudahDibayar ?>/<?= count($karyawans) ?></div>
        <div class="sub"><?= $belumDibayar > 0 ? "$belumDibayar belum dibayar" : "Semua lunas" ?></div>
      </div>
    </div>

    <!-- TOOLBAR FILTER -->
    <div class="toolbar">
      <div class="search-wrap">
        <span class="search-icon">🔍</span>
        <input type="text" id="srch-gaji" placeholder="Cari nama karyawan..." oninput="filterGaji()">
      </div>
      <select class="filter-select" id="filter-divisi" onchange="filterGaji()">
        <option value="">Semua Divisi</option>
        <option value="Cuci & Pengeringan">Cuci & Pengeringan</option>
        <option value="Setrika & Packing">Setrika & Packing</option>
      </select>
      <select class="filter-select" id="filter-status-gaji" onchange="filterGaji()">
        <option value="">Semua Status</option>
        <option value="draft">Belum Dibayar</option>
        <option value="dibayar">Sudah Dibayar</option>
      </select>
    </div>

    <!-- TABEL KARYAWAN -->
    <div class="card">
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th style="width:32px"><input type="checkbox" id="cb-all" onchange="toggleAllCb(this)"></th>
              <th>Karyawan</th>
              <th>Divisi</th>
              <th>Gaji Pokok</th>
              <th>Lembur</th>
              <th>Bonus</th>
              <th>Potongan</th>
              <th>Total Gaji</th>
              <th>Status</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody id="tb-gaji">
            <?php foreach ($karyawans as $k):
              $isDibayar = $k['status_gaji'] === 'dibayar';
              $totalRow  = (float)$k['total'];
            ?>
            <tr data-nama="<?= strtolower(htmlspecialchars($k['nama'])) ?>"
                data-divisi="<?= htmlspecialchars($k['divisi'] ?? '') ?>"
                data-status="<?= $k['status_gaji'] ?>">
              <td>
                <?php if (!$isDibayar): ?>
                <input type="checkbox" class="cb-karyawan" value="<?= $k['id'] ?>">
                <?php else: ?>
                <span style="color:var(--green)">✓</span>
                <?php endif; ?>
              </td>
              <td>
                <div class="fw-bold"><?= htmlspecialchars($k['nama']) ?></div>
                <?php if ($k['telepon']): ?>
                <div class="text-gray text-sm"><?= htmlspecialchars($k['telepon']) ?></div>
                <?php endif; ?>
              </td>
              <td>
                <span class="badge <?= str_contains($k['divisi']??'','Cuci')?'info':'warning' ?>">
                  <?= htmlspecialchars($k['divisi'] ?? '-') ?>
                </span>
              </td>
              <td><?= formatRupiah($k['gaji_pokok']) ?></td>
              <td class="text-blue fw-bold"><?= $k['lembur'] > 0 ? formatRupiah($k['lembur']) : '<span class="text-gray">-</span>' ?></td>
              <td class="text-green fw-bold"><?= $k['bonus'] > 0 ? formatRupiah($k['bonus']) : '<span class="text-gray">-</span>' ?></td>
              <td class="text-red"><?= $k['potongan'] > 0 ? formatRupiah($k['potongan']) : '<span class="text-gray">-</span>' ?></td>
              <td class="fw-bold" style="font-size:14px;color:#065f46"><?= formatRupiah($totalRow) ?></td>
              <td>
                <?php if ($isDibayar): ?>
                  <div><span class="badge success">✅ Dibayar</span></div>
                  <?php if ($k['tgl_bayar']): ?>
                  <div class="text-gray text-sm" style="margin-top:3px"><?= date('d M Y', strtotime($k['tgl_bayar'])) ?></div>
                  <?php endif; ?>
                <?php else: ?>
                  <span class="badge warning">⏳ Draft</span>
                <?php endif; ?>
              </td>
              <td>
                <div class="action-btns" style="flex-wrap:wrap;gap:4px">
                  <button class="btn btn-outline btn-sm"
                    data-uid="<?= $k['id'] ?>"
                    data-gid="<?= $k['gaji_id'] ?? '' ?>"
                    data-nama="<?= htmlspecialchars($k['nama'], ENT_QUOTES) ?>"
                    data-pokok="<?= (float)$k['gaji_pokok'] ?>"
                    data-lembur="<?= (float)$k['lembur'] ?>"
                    data-bonus="<?= (float)$k['bonus'] ?>"
                    data-potongan="<?= (float)$k['potongan'] ?>"
                    data-status="<?= $k['status_gaji'] ?>"
                    onclick="editGajiFromBtn(this)">✏️ Edit</button>

                  <?php if (!$isDibayar): ?>
                  <button class="btn btn-success btn-sm"
                    data-uid="<?= $k['id'] ?>"
                    data-gid="<?= $k['gaji_id'] ?? '' ?>"
                    data-nama="<?= htmlspecialchars($k['nama'], ENT_QUOTES) ?>"
                    data-pokok="<?= (float)$k['gaji_pokok'] ?>"
                    data-lembur="<?= (float)$k['lembur'] ?>"
                    data-bonus="<?= (float)$k['bonus'] ?>"
                    data-potongan="<?= (float)$k['potongan'] ?>"
                    onclick="bayarSatuFromBtn(this)">💳 Bayar</button>
                  <?php else: ?>
                  <button class="btn btn-outline btn-sm" style="color:var(--red);border-color:var(--red)"
                    onclick="batalBayar(<?= $k['gaji_id'] ?>)">↩️ Batal</button>
                  <?php endif; ?>

                  <!-- Tombol Slip Gaji -->
                  <button class="btn btn-outline btn-sm"
                    onclick="cetakSlip(<?= $k['id'] ?>, '<?= htmlspecialchars($k['nama'], ENT_QUOTES) ?>', '<?= htmlspecialchars($k['divisi'] ?? '', ENT_QUOTES) ?>', <?= $k['gaji_pokok'] ?>, <?= $k['lembur'] ?>, <?= $k['bonus'] ?>, <?= $k['potongan'] ?>, <?= $totalRow ?>, '<?= $bulanNama[$bulan] ?> <?= $tahun ?>', '<?= $k['status_gaji'] ?>')">
                    🖨️ Slip
                  </button>
                </div>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <!-- FOOTER TABEL: Aksi massal -->
      <div style="padding:12px 16px;border-top:1px solid var(--gray-100);display:flex;align-items:center;gap:10px;background:var(--gray-50);border-radius:0 0 10px 10px">
        <span class="text-gray text-sm" id="lbl-selected">Pilih karyawan untuk aksi massal</span>
        <div style="margin-left:auto;display:flex;gap:8px">
          <button class="btn btn-primary btn-sm" onclick="bonusMassalModal()" id="btn-bonus-massal" disabled>🎁 Bonus Massal</button>
          <button class="btn btn-amber btn-sm" onclick="lemburMassalModal()" id="btn-lembur-massal" disabled>⏰ Lembur Massal</button>
          <button class="btn btn-success btn-sm" onclick="bayarTerpilihModal()" id="btn-bayar-massal" disabled>✅ Bayar Terpilih</button>
        </div>
      </div>
    </div>

    <!-- RIWAYAT SECTION -->
    <div class="card mt-16">
      <div class="card-header">
        <div class="card-title">📊 Perbandingan Gaji 3 Bulan Terakhir</div>
      </div>
      <div class="card-body">
        <div id="chart-gaji-wrap" style="display:flex;gap:4px;align-items:flex-end;height:100px;padding:0 8px">
          <div class="text-gray text-sm" style="line-height:100px">Memuat...</div>
        </div>
      </div>
    </div>

    <script>
    const KARYAWANS_DATA = <?= $karyawansJson ?>;
    const PG_BULAN = <?= $bulan ?>;
    const PG_TAHUN = <?= $tahun ?>;

    // ── Filter tabel ──────────────────────────────────────────
    function filterGaji() {
      const q = document.getElementById('srch-gaji').value.toLowerCase();
      const div = document.getElementById('filter-divisi').value.toLowerCase();
      const st  = document.getElementById('filter-status-gaji').value;
      document.querySelectorAll('#tb-gaji tr').forEach(tr => {
        const nm  = tr.dataset.nama   || '';
        const dv  = tr.dataset.divisi || '';
        const s   = tr.dataset.status || '';
        const ok  = nm.includes(q) && dv.toLowerCase().includes(div) && (st==='' || s===st);
        tr.style.display = ok ? '' : 'none';
      });
    }

    // ── Checkbox massal ───────────────────────────────────────
    function toggleAllCb(master) {
      document.querySelectorAll('.cb-karyawan').forEach(cb => { cb.checked = master.checked; });
      updateMassalButtons();
    }
    document.querySelectorAll('.cb-karyawan').forEach(cb => cb.addEventListener('change', updateMassalButtons));
    function getCheckedIds() {
      return [...document.querySelectorAll('.cb-karyawan:checked')].map(cb => parseInt(cb.value));
    }
    function updateMassalButtons() {
      const ids = getCheckedIds();
      const has = ids.length > 0;
      document.getElementById('btn-bonus-massal').disabled  = !has;
      document.getElementById('btn-lembur-massal').disabled = !has;
      document.getElementById('btn-bayar-massal').disabled  = !has;
      document.getElementById('lbl-selected').textContent   = has ? `${ids.length} karyawan dipilih` : 'Pilih karyawan untuk aksi massal';
    }

    // ── Helper: baca data dari tombol (data-attributes) ──────
    function editGajiFromBtn(btn) {
      editGaji(
        btn.dataset.uid, btn.dataset.gid || null,
        btn.dataset.nama,
        parseFloat(btn.dataset.pokok),
        parseFloat(btn.dataset.lembur),
        parseFloat(btn.dataset.bonus),
        parseFloat(btn.dataset.potongan),
        btn.dataset.status
      );
    }
    function bayarSatuFromBtn(btn) {
      bayarSatuGaji(
        btn.dataset.uid, btn.dataset.gid || null,
        btn.dataset.nama,
        parseFloat(btn.dataset.pokok),
        parseFloat(btn.dataset.lembur),
        parseFloat(btn.dataset.bonus),
        parseFloat(btn.dataset.potongan)
      );
    }
    function cetakSlipFromBtn(btn, periode) {
      cetakSlip(
        btn.dataset.id || '', btn.dataset.nama, btn.dataset.divisi,
        parseFloat(btn.dataset.pokok), parseFloat(btn.dataset.lembur),
        parseFloat(btn.dataset.bonus), parseFloat(btn.dataset.potongan),
        parseFloat(btn.dataset.total), periode, btn.dataset.status
      );
    }

    // ── Edit gaji individual ──────────────────────────────────
    function editGaji(userId, gajiId, nama, gajiPokok, lembur, bonus, potongan, status, keterangan) {
      openModal(`✏️ Edit Gaji — ${nama}`, `
        <input type="hidden" id="gj-uid" value="${userId}">
        <input type="hidden" id="gj-id" value="${gajiId||''}">
        <div class="form-row">
          <div class="field">
            <label>Gaji Pokok (Rp)</label>
            <input type="number" id="gj-pokok" value="${gajiPokok}" oninput="calcTotal()" min="0">
          </div>
          <div class="field">
            <label>Lembur (Rp)</label>
            <input type="number" id="gj-lembur" value="${lembur}" oninput="calcTotal()" min="0">
          </div>
        </div>
        <div class="form-row">
          <div class="field">
            <label>Bonus (Rp)</label>
            <input type="number" id="gj-bonus" value="${bonus}" oninput="calcTotal()" min="0">
          </div>
          <div class="field">
            <label>Potongan (Rp)</label>
            <input type="number" id="gj-potongan" value="${potongan}" oninput="calcTotal()" min="0">
          </div>
        </div>
        <div style="background:var(--green-light);padding:14px;border-radius:8px;margin:4px 0 16px">
          <div style="display:flex;justify-content:space-between;font-weight:700;font-size:15px">
            <span>Total Gaji</span>
            <span id="gj-total" class="text-green">Rp 0</span>
          </div>
          <div style="font-size:11px;color:var(--gray-500);margin-top:4px">= Gaji Pokok + Lembur + Bonus − Potongan</div>
        </div>
        <div class="form-row">
          <div class="field">
            <label>Status</label>
            <select id="gj-status">
              <option value="draft" ${status==='draft'?'selected':''}>⏳ Draft (Belum Dibayar)</option>
              <option value="dibayar" ${status==='dibayar'?'selected':''}>✅ Dibayar</option>
            </select>
          </div>
          <div class="field">
            <label>Tgl Bayar</label>
            <input type="date" id="gj-tglbayar" value="${status==='dibayar' ? new Date().toISOString().split('T')[0] : ''}">
          </div>
        </div>
        <div class="field">
          <label>Keterangan (opsional)</label>
          <textarea id="gj-ket" placeholder="Misal: bonus lebaran, potongan absen...">${keterangan||''}</textarea>
        </div>
      `, `
        <button class="btn btn-outline" onclick="closeModalDirect()">Batal</button>
        <button class="btn btn-primary" onclick="simpanGaji()">💾 Simpan</button>
      `);
      calcTotal();
    }

    function calcTotal() {
      const p = +document.getElementById('gj-pokok').value   || 0;
      const l = +document.getElementById('gj-lembur').value  || 0;
      const b = +document.getElementById('gj-bonus').value   || 0;
      const k = +document.getElementById('gj-potongan').value|| 0;
      document.getElementById('gj-total').textContent = 'Rp ' + (p+l+b-k).toLocaleString('id-ID');
    }

    async function simpanGaji() {
      const r = await apiPost('api/penggajian.php', {
        user_id:    document.getElementById('gj-uid').value,
        gaji_id:    document.getElementById('gj-id').value,
        bulan:      PG_BULAN,
        tahun:      PG_TAHUN,
        gaji_pokok: document.getElementById('gj-pokok').value,
        lembur:     document.getElementById('gj-lembur').value,
        bonus:      document.getElementById('gj-bonus').value,
        potongan:   document.getElementById('gj-potongan').value,
        status:     document.getElementById('gj-status').value,
        keterangan: document.getElementById('gj-ket').value,
        tgl_bayar:  document.getElementById('gj-tglbayar').value,
      });
      if (r.success) { closeModalDirect(); showToast(r.message); loadPenggajian(); }
      else showToast(r.message, 'error');
    }

    // ── Bayar satu gaji langsung ──────────────────────────────
    function bayarSatuGaji(userId, gajiId, nama, gajiPokok, lembur, bonus, potongan) {
      const total = gajiPokok + lembur + bonus - potongan;
      openModal(`💳 Konfirmasi Pembayaran`, `
        <div style="text-align:center;padding:16px 0">
          <div style="font-size:32px;margin-bottom:8px">💳</div>
          <div style="font-size:16px;font-weight:700;margin-bottom:4px">${nama}</div>
          <div class="text-gray text-sm">Pembayaran gaji akan dicatat sebagai LUNAS</div>
        </div>
        <div style="background:var(--green-light);border-radius:10px;padding:16px;margin:12px 0">
          <div style="display:flex;justify-content:space-between;padding:6px 0;font-size:13px">
            <span>Gaji Pokok</span><span class="fw-bold">Rp ${gajiPokok.toLocaleString('id-ID')}</span>
          </div>
          ${lembur > 0 ? `<div style="display:flex;justify-content:space-between;padding:6px 0;font-size:13px"><span>Lembur</span><span class="fw-bold text-blue">+ Rp ${lembur.toLocaleString('id-ID')}</span></div>` : ''}
          ${bonus > 0 ? `<div style="display:flex;justify-content:space-between;padding:6px 0;font-size:13px"><span>Bonus</span><span class="fw-bold text-green">+ Rp ${bonus.toLocaleString('id-ID')}</span></div>` : ''}
          ${potongan > 0 ? `<div style="display:flex;justify-content:space-between;padding:6px 0;font-size:13px"><span>Potongan</span><span class="fw-bold text-red">- Rp ${potongan.toLocaleString('id-ID')}</span></div>` : ''}
          <div style="border-top:1px solid #bbf7d0;margin-top:8px;padding-top:10px;display:flex;justify-content:space-between;font-size:16px;font-weight:700">
            <span>TOTAL DIBAYAR</span><span class="text-green">Rp ${total.toLocaleString('id-ID')}</span>
          </div>
        </div>
        <div class="field"><label>Tanggal Bayar</label>
          <input type="date" id="tgl-bayar-input" value="${new Date().toISOString().split('T')[0]}">
        </div>
        <input type="hidden" id="bayar-uid" value="${userId}">
        <input type="hidden" id="bayar-gid" value="${gajiId||''}">
        <input type="hidden" id="bayar-pokok" value="${gajiPokok}">
        <input type="hidden" id="bayar-lembur" value="${lembur}">
        <input type="hidden" id="bayar-bonus" value="${bonus}">
        <input type="hidden" id="bayar-potongan" value="${potongan}">
      `, `
        <button class="btn btn-outline" onclick="closeModalDirect()">Batal</button>
        <button class="btn btn-success" onclick="konfirmasiBayar()">✅ Konfirmasi Bayar</button>
      `);
    }

    async function konfirmasiBayar() {
      const r = await apiPost('api/penggajian.php', {
        user_id:    document.getElementById('bayar-uid').value,
        gaji_id:    document.getElementById('bayar-gid').value,
        bulan:      PG_BULAN,
        tahun:      PG_TAHUN,
        gaji_pokok: document.getElementById('bayar-pokok').value,
        lembur:     document.getElementById('bayar-lembur').value,
        bonus:      document.getElementById('bayar-bonus').value,
        potongan:   document.getElementById('bayar-potongan').value,
        status:     'dibayar',
        tgl_bayar:  document.getElementById('tgl-bayar-input').value,
      });
      if (r.success) { closeModalDirect(); showToast('Gaji berhasil dibayar! ✅'); loadPenggajian(); }
      else showToast(r.message, 'error');
    }

    // ── Batalkan pembayaran ───────────────────────────────────
    async function batalBayar(gajiId) {
      if (!confirm('Batalkan status pembayaran ini? Status akan kembali ke Draft.')) return;
      const r = await apiPost('api/penggajian.php', { action: 'batal_bayar', gaji_id: gajiId });
      if (r.success) { showToast('Status dibatalkan, kembali ke Draft'); loadPenggajian(); }
      else showToast(r.message, 'error');
    }

    // ── Bayar semua modal ─────────────────────────────────────
    function bayarSemuaModal() {
      const belum = KARYAWANS_DATA.filter(k => k.status_gaji !== 'dibayar');
      const total = belum.reduce((s, k) => s + parseFloat(k.total), 0);
      openModal('✅ Bayar Semua Karyawan', `
        <div class="notice warning" style="margin-bottom:16px">
          ⚠️ Akan membayar gaji <strong>${belum.length} karyawan</strong> yang belum dibayar bulan ini.
        </div>
        <div style="background:var(--green-light);border-radius:10px;padding:16px;margin-bottom:16px">
          <div style="text-align:center">
            <div class="text-gray text-sm">Total Pembayaran</div>
            <div style="font-size:26px;font-weight:700;color:#065f46">Rp ${total.toLocaleString('id-ID')}</div>
            <div class="text-gray text-sm">${belum.length} karyawan</div>
          </div>
        </div>
        <div class="field"><label>Tanggal Bayar</label>
          <input type="date" id="tgl-bayar-semua" value="${new Date().toISOString().split('T')[0]}">
        </div>
      `, `
        <button class="btn btn-outline" onclick="closeModalDirect()">Batal</button>
        <button class="btn btn-success" onclick="eksekusiBayarSemua()">✅ Bayar Semua Sekarang</button>
      `);
    }

    async function eksekusiBayarSemua() {
      const tgl = document.getElementById('tgl-bayar-semua').value;
      const belum = KARYAWANS_DATA.filter(k => k.status_gaji !== 'dibayar');
      let ok = 0;
      for (const k of belum) {
        const r = await apiPost('api/penggajian.php', {
          user_id: k.id, gaji_id: k.gaji_id || null,
          bulan: PG_BULAN, tahun: PG_TAHUN,
          gaji_pokok: k.gaji_pokok, lembur: k.lembur,
          bonus: k.bonus, potongan: k.potongan,
          status: 'dibayar', tgl_bayar: tgl,
        });
        if (r.success) ok++;
      }
      closeModalDirect();
      showToast(`${ok} gaji berhasil dibayar! ✅`);
      loadPenggajian();
    }

    // ── Bayar terpilih ────────────────────────────────────────
    function bayarTerpilihModal() {
      const ids = getCheckedIds();
      const terpilih = KARYAWANS_DATA.filter(k => ids.includes(k.id) && k.status_gaji !== 'dibayar');
      if (terpilih.length === 0) { showToast('Semua yang dipilih sudah dibayar', 'error'); return; }
      const total = terpilih.reduce((s, k) => s + parseFloat(k.total), 0);
      openModal('✅ Bayar Karyawan Terpilih', `
        <div class="notice info" style="margin-bottom:16px">Membayar ${terpilih.length} karyawan terpilih</div>
        <div style="background:var(--green-light);border-radius:10px;padding:14px;margin-bottom:16px;text-align:center">
          <div class="text-gray text-sm">Total</div>
          <div style="font-size:22px;font-weight:700;color:#065f46">Rp ${total.toLocaleString('id-ID')}</div>
        </div>
        <div class="field"><label>Tanggal Bayar</label>
          <input type="date" id="tgl-bayar-terpilih" value="${new Date().toISOString().split('T')[0]}">
        </div>
        <input type="hidden" id="ids-terpilih" value="${terpilih.map(k=>k.id).join(',')}">
      `, `
        <button class="btn btn-outline" onclick="closeModalDirect()">Batal</button>
        <button class="btn btn-success" onclick="eksekusiBayarTerpilih()">✅ Bayar</button>
      `);
    }

    async function eksekusiBayarTerpilih() {
      const tgl = document.getElementById('tgl-bayar-terpilih').value;
      const ids = document.getElementById('ids-terpilih').value.split(',').map(Number);
      const terpilih = KARYAWANS_DATA.filter(k => ids.includes(k.id));
      let ok = 0;
      for (const k of terpilih) {
        const r = await apiPost('api/penggajian.php', {
          user_id: k.id, gaji_id: k.gaji_id || null,
          bulan: PG_BULAN, tahun: PG_TAHUN,
          gaji_pokok: k.gaji_pokok, lembur: k.lembur,
          bonus: k.bonus, potongan: k.potongan,
          status: 'dibayar', tgl_bayar: tgl,
        });
        if (r.success) ok++;
      }
      closeModalDirect();
      showToast(`${ok} gaji berhasil dibayar!`);
      loadPenggajian();
    }

    // ── Bonus massal ──────────────────────────────────────────
    function bonusMassalModal() {
      const ids = getCheckedIds();
      const namaList = KARYAWANS_DATA.filter(k=>ids.includes(k.id)).map(k=>`<li>${k.nama}</li>`).join('');
      openModal('🎁 Tambah Bonus Massal', `
        <div class="notice info" style="margin-bottom:12px">${ids.length} karyawan dipilih:<ul style="margin-top:6px;padding-left:20px">${namaList}</ul></div>
        <div class="field">
          <label>Jumlah Bonus Tambahan (Rp)</label>
          <input type="number" id="bonus-massal-val" placeholder="cth: 300000" min="0">
        </div>
        <div class="field">
          <label>Keterangan</label>
          <input type="text" id="bonus-massal-ket" placeholder="cth: Bonus Lebaran">
        </div>
        <input type="hidden" id="bonus-massal-ids" value="${ids.join(',')}">
      `, `
        <button class="btn btn-outline" onclick="closeModalDirect()">Batal</button>
        <button class="btn btn-primary" onclick="eksekusiBonusMassal()">🎁 Tambah Bonus</button>
      `);
    }

    async function eksekusiBonusMassal() {
      const ids  = document.getElementById('bonus-massal-ids').value.split(',').map(Number);
      const val  = parseFloat(document.getElementById('bonus-massal-val').value) || 0;
      const ket  = document.getElementById('bonus-massal-ket').value;
      if (val <= 0) { alert('Masukkan jumlah bonus!'); return; }
      const terpilih = KARYAWANS_DATA.filter(k => ids.includes(k.id));
      let ok = 0;
      for (const k of terpilih) {
        const r = await apiPost('api/penggajian.php', {
          user_id: k.id, gaji_id: k.gaji_id || null,
          bulan: PG_BULAN, tahun: PG_TAHUN,
          gaji_pokok: k.gaji_pokok, lembur: k.lembur,
          bonus: parseFloat(k.bonus) + val,
          potongan: k.potongan, status: k.status_gaji,
          keterangan: ket,
        });
        if (r.success) ok++;
      }
      closeModalDirect();
      showToast(`Bonus Rp ${val.toLocaleString('id-ID')} ditambahkan ke ${ok} karyawan!`);
      loadPenggajian();
    }

    // ── Lembur massal ─────────────────────────────────────────
    function lemburMassalModal() {
      const ids = getCheckedIds();
      const namaList = KARYAWANS_DATA.filter(k=>ids.includes(k.id)).map(k=>`<li>${k.nama}</li>`).join('');
      openModal('⏰ Tambah Lembur Massal', `
        <div class="notice info" style="margin-bottom:12px">${ids.length} karyawan dipilih:<ul style="margin-top:6px;padding-left:20px">${namaList}</ul></div>
        <div class="field">
          <label>Tambahan Lembur (Rp)</label>
          <input type="number" id="lembur-massal-val" placeholder="cth: 150000" min="0">
        </div>
        <input type="hidden" id="lembur-massal-ids" value="${ids.join(',')}">
      `, `
        <button class="btn btn-outline" onclick="closeModalDirect()">Batal</button>
        <button class="btn btn-amber" onclick="eksekusiLemburMassal()">⏰ Tambah Lembur</button>
      `);
    }

    async function eksekusiLemburMassal() {
      const ids = document.getElementById('lembur-massal-ids').value.split(',').map(Number);
      const val = parseFloat(document.getElementById('lembur-massal-val').value) || 0;
      if (val <= 0) { alert('Masukkan jumlah lembur!'); return; }
      const terpilih = KARYAWANS_DATA.filter(k => ids.includes(k.id));
      let ok = 0;
      for (const k of terpilih) {
        const r = await apiPost('api/penggajian.php', {
          user_id: k.id, gaji_id: k.gaji_id || null,
          bulan: PG_BULAN, tahun: PG_TAHUN,
          gaji_pokok: k.gaji_pokok,
          lembur: parseFloat(k.lembur) + val,
          bonus: k.bonus, potongan: k.potongan, status: k.status_gaji,
        });
        if (r.success) ok++;
      }
      closeModalDirect();
      showToast(`Lembur Rp ${val.toLocaleString('id-ID')} ditambahkan ke ${ok} karyawan!`);
      loadPenggajian();
    }

    // ── Cetak Slip Gaji (print window) ────────────────────────
    function cetakSlip(id, nama, divisi, gajiPokok, lembur, bonus, potongan, total, periode, status) {
      const html = `<!DOCTYPE html><html><head><title>Slip Gaji — ${nama}</title>
      <style>
        body{font-family:Arial,sans-serif;max-width:420px;margin:40px auto;padding:20px;color:#1f2937}
        .logo{text-align:center;font-size:20px;font-weight:700;margin-bottom:4px}
        .sub{text-align:center;font-size:13px;color:#6b7280;margin-bottom:20px}
        hr{border:none;border-top:2px dashed #d1d5db;margin:16px 0}
        table{width:100%;border-collapse:collapse}
        td{padding:7px 0;font-size:14px}
        td:last-child{text-align:right;font-weight:600}
        .total-row td{font-size:15px;font-weight:700;color:#065f46;border-top:2px solid #d1d5db;padding-top:12px}
        .badge{display:inline-block;padding:3px 10px;border-radius:20px;font-size:12px;font-weight:700;background:${status==='dibayar'?'#d1fae5':'#fef3c7'};color:${status==='dibayar'?'#065f46':'#92400e'}}
        @media print{button{display:none}}
      </style></head>
      <body>
        <div class="logo">🧺 LaundryPro</div>
        <div class="sub">Slip Gaji Karyawan</div>
        <hr>
        <table>
          <tr><td>Nama</td><td>${nama}</td></tr>
          <tr><td>Divisi</td><td>${divisi}</td></tr>
          <tr><td>Periode</td><td>${periode}</td></tr>
          <tr><td>Status</td><td><span class="badge">${status==='dibayar'?'✅ Dibayar':'⏳ Draft'}</span></td></tr>
        </table>
        <hr>
        <table>
          <tr><td>Gaji Pokok</td><td>Rp ${gajiPokok.toLocaleString('id-ID')}</td></tr>
          ${lembur>0?`<tr><td>Lembur</td><td>+ Rp ${lembur.toLocaleString('id-ID')}</td></tr>`:''}
          ${bonus>0?`<tr><td>Bonus</td><td>+ Rp ${bonus.toLocaleString('id-ID')}</td></tr>`:''}
          ${potongan>0?`<tr><td>Potongan</td><td>- Rp ${potongan.toLocaleString('id-ID')}</td></tr>`:''}
          <tr class="total-row"><td>TOTAL DITERIMA</td><td>Rp ${total.toLocaleString('id-ID')}</td></tr>
        </table>
        <hr>
        <div style="font-size:11px;color:#9ca3af;text-align:center;margin-top:12px">
          Dicetak: ${new Date().toLocaleDateString('id-ID',{day:'numeric',month:'long',year:'numeric'})}
        </div>
        <div style="text-align:center;margin-top:16px">
          <button onclick="window.print()" style="padding:8px 20px;background:#1a73e8;color:white;border:none;border-radius:6px;cursor:pointer;font-weight:700">🖨️ Cetak</button>
        </div>
      </body></html>`;
      const w = window.open('','_blank','width=500,height=600');
      w.document.write(html);
      w.document.close();
    }

    function cetakSemuaSlip() {
      KARYAWANS_DATA.forEach(k => {
        cetakSlip(k.id, k.nama, k.divisi||'-', parseFloat(k.gaji_pokok), parseFloat(k.lembur),
          parseFloat(k.bonus), parseFloat(k.potongan), parseFloat(k.total),
          '<?= $bulanNama[$bulan].' '.$tahun ?>', k.status_gaji);
      });
    }

    // ── Reload halaman ────────────────────────────────────────
    function loadPenggajian() {
      const b = document.getElementById('pg-bulan').value;
      const y = document.getElementById('pg-tahun').value;
      fetch(`api/page.php?page=penggajian&bulan=${b}&tahun=${y}`)
        .then(r => r.text())
        .then(html => { document.getElementById('content').innerHTML = html; });
    }

    // ── Mini chart perbandingan 3 bulan ──────────────────────
    (async () => {
      const months = [];
      for (let i = 2; i >= 0; i--) {
        let m = PG_BULAN - i, y = PG_TAHUN;
        if (m <= 0) { m += 12; y--; }
        months.push({ m, y });
      }
      const bulanNama = ['','Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
      const results = await Promise.all(months.map(({m,y}) =>
        fetch(`api/penggajian.php?summary=1&bulan=${m}&tahun=${y}`).then(r=>r.json()).catch(()=>({total:0}))
      ));
      // Fallback: compute from KARYAWANS_DATA for current month
      const totals = results.map((r,i) => {
        if (months[i].m === PG_BULAN && months[i].y === PG_TAHUN) {
          return KARYAWANS_DATA.reduce((s,k) => s + parseFloat(k.total), 0);
        }
        return parseFloat(r.total || 0);
      });
      const maxT = Math.max(...totals) || 1;
      const wrap = document.getElementById('chart-gaji-wrap');
      wrap.innerHTML = totals.map((t, i) => {
        const h = Math.max(Math.round((t/maxT)*80), 4);
        const isCurrent = months[i].m === PG_BULAN && months[i].y === PG_TAHUN;
        return `<div style="flex:1;display:flex;flex-direction:column;align-items:center;gap:4px">
          <div style="font-size:11px;font-weight:700;color:${isCurrent?'#1a73e8':'#6b7280'}">Rp ${(t/1000000).toFixed(1)}jt</div>
          <div style="width:100%;background:${isCurrent?'#1a73e8':'#bfdbfe'};height:${h}px;border-radius:4px 4px 0 0;min-height:4px"></div>
          <div style="font-size:11px;color:#6b7280">${bulanNama[months[i].m]} ${months[i].y}</div>
        </div>`;
      }).join('');
    })();
    </script>
    <?php
    break;

// ============================================================
case 'kelola-laundry':
    $cols = [
        ['key'=>'proses',      'label'=>'Menunggu',   'color'=>'#f59e0b'],
        ['key'=>'dicuci',      'label'=>'Dicuci',     'color'=>'#1a73e8'],
        ['key'=>'dikeringkan', 'label'=>'Dikeringkan','color'=>'#7c3aed'],
        ['key'=>'disetrika',   'label'=>'Disetrika',  'color'=>'#ec4899'],
        ['key'=>'selesai',     'label'=>'Selesai ✅', 'color'=>'#22c55e'],
    ];

    // Ambil semua transaksi aktif beserta info layanan tambahan
    $allItems = $db->query("
        SELECT t.*, p.nama as nama_pelanggan, l.nama as nama_layanan, l.jenis as jenis_layanan,
               t.tambahan
        FROM transaksi t
        JOIN pelanggan p ON t.pelanggan_id = p.id
        JOIN layanan l ON t.layanan_id = l.id
        ORDER BY t.tgl_masuk ASC
    ")->fetchAll();

    // Kelompokkan per status
    $byStatus = [];
    foreach ($allItems as $item) {
        $byStatus[$item['status']][] = $item;
    }

    // Deteksi apakah order punya layanan "setrika only" (di layanan utama atau tambahan)
    function hasSetrikaOnly(array $item): bool {
        $namaLayanan = strtolower($item['nama_layanan']);
        if (str_contains($namaLayanan, 'setrika only') || str_contains($namaLayanan, 'setrika saja')) return true;
        // cek tambahan JSON
        $tambahan = json_decode($item['tambahan'] ?? '[]', true) ?: [];
        foreach ($tambahan as $t) {
            if (str_contains(strtolower($t['nama'] ?? ''), 'setrika only') ||
                str_contains(strtolower($t['nama'] ?? ''), 'setrika saja')) return true;
        }
        return false;
    }

    // Tentukan next status cerdas
    function getNextStatus(string $current, bool $isSetrikaOnly): string {
        if ($isSetrikaOnly) {
            // Setrika only: proses → disetrika → selesai (skip cuci & keringkan)
            $flow = ['proses'=>'disetrika','disetrika'=>'selesai'];
        } else {
            $flow = ['proses'=>'dicuci','dicuci'=>'dikeringkan','dikeringkan'=>'disetrika','disetrika'=>'selesai'];
        }
        return $flow[$current] ?? 'selesai';
    }
    ?>
    <div class="page-header">
      <div><div class="page-heading">Kelola Laundry</div><div class="page-sub">Update status pengerjaan laundry</div></div>
      <button class="btn btn-outline btn-sm" onclick="navigateTo('kelola-laundry')">🔄 Refresh</button>
    </div>
    <div class="notice info">
      👷 Divisi: <strong><?= htmlspecialchars($user['divisi'] ?? '-') ?></strong>
      &nbsp;|&nbsp; 💡 <em>Layanan "Setrika Only" akan skip tahap cuci & keringkan secara otomatis</em>
    </div>

    <div class="kanban" id="kanban-board">
      <?php foreach ($cols as $col):
        $itemList = $byStatus[$col['key']] ?? [];
      ?>
      <div class="kanban-col">
        <div class="kanban-col-head" style="color:<?= $col['color'] ?>">
          <?= $col['label'] ?><span class="count"><?= count($itemList) ?></span>
        </div>
        <?php foreach ($itemList as $item):
          $isSetrika = hasSetrikaOnly($item);
          $nextSt    = getNextStatus($col['key'], $isSetrika);
          $nextLabels = ['dicuci'=>'Tandai Dicuci','dikeringkan'=>'Tandai Dikeringkan','disetrika'=>'Tandai Disetrika','selesai'=>'Tandai Selesai'];
          $nextLabel  = $nextLabels[$nextSt] ?? 'Update';
        ?>
        <div class="kanban-item" style="<?= $isSetrika ? 'border-left:3px solid #ec4899' : '' ?>">
          <div class="ki-id"><?= htmlspecialchars($item['kode']) ?></div>
          <div class="ki-name"><?= htmlspecialchars($item['nama_pelanggan']) ?></div>
          <div class="ki-sub"><?= htmlspecialchars($item['nama_layanan']) ?>
            <?php if ($isSetrika): ?><span style="color:#ec4899;font-weight:700;font-size:10px"> ✂️SETRIKA</span><?php endif; ?>
          </div>
          <div class="ki-sub"><?= $item['berat'] ? $item['berat'].' kg' : $item['jumlah'].' pcs' ?> · <?= date('d M', strtotime($item['tgl_masuk'])) ?></div>
          <?php if ($col['key'] !== 'selesai'): ?>
          <button class="btn btn-primary btn-sm"
            style="margin-top:8px;width:100%;font-size:11px;background:<?= $col['key']==='proses'&&$isSetrika?'#ec4899':'var(--blue)' ?>"
            onclick="nextStatus('<?= $col['key'] ?>','<?= $item['id'] ?>','<?= $nextSt ?>')">
            ▶ <?= $nextLabel ?>
          </button>
          <?php endif; ?>
        </div>
        <?php endforeach; ?>
      </div>
      <?php endforeach; ?>
    </div>

    <script>
    async function nextStatus(fromStatus, id, nextStatus) {
      const r = await apiPost('api/transaksi.php', {
        action: 'update_status',
        id,
        from_status: fromStatus,
        next_status: nextStatus   // kirim next status eksplisit
      });
      if (r.success) { showToast('Status diperbarui! ✅'); navigateTo('kelola-laundry'); }
      else showToast(r.message || 'Gagal update', 'error');
    }
    </script>
    <?php
    break;

// ============================================================
case 'users':
    $admins  = $db->query("SELECT * FROM users WHERE role='admin'")->fetchAll();
    $kasirs  = $db->query("SELECT * FROM users WHERE role='kasir'")->fetchAll();
    $karys   = $db->query("SELECT * FROM users WHERE role='karyawan'")->fetchAll();
    ?>
    <div class="page-header">
      <div><div class="page-heading">Kelola User</div></div>
    </div>
    <?php foreach ([
      ['admins', $admins, 'admin', '👑 Admin'],
      ['kasirs', $kasirs, 'kasir', '💳 Kasir'],
      ['karys',  $karys,  'karyawan', '👷 Karyawan'],
    ] as [$varName, $list, $roleVal, $label]): ?>
    <div class="card mb-16">
      <div class="card-header"><div class="card-title"><?= $label ?></div>
        <button class="btn btn-primary btn-sm" onclick="openAddUserModal('<?= $roleVal ?>')">+ Tambah</button>
      </div>
      <div class="table-wrap"><table>
        <thead><tr><th>Nama</th><th>Username</th><?= $roleVal=='karyawan'?'<th>Divisi</th>':'' ?><th>Status</th><th>Aksi</th></tr></thead>
        <tbody>
          <?php foreach ($list as $u): ?>
          <tr>
            <td class="fw-bold"><?= htmlspecialchars($u['nama']) ?></td>
            <td class="text-gray"><?= htmlspecialchars($u['username']) ?></td>
            <?php if ($roleVal === 'karyawan'): ?><td><?= htmlspecialchars($u['divisi'] ?? '-') ?></td><?php endif; ?>
            <td><span class="badge <?= $u['status']=='aktif'?'success':'warning' ?>"><?= ucfirst($u['status']) ?></span></td>
            <td><div class="action-btns">
              <button class="btn btn-outline btn-sm" onclick="editUser(<?= $u['id'] ?>)">✏️</button>
              <?php if ($u['id'] != $_SESSION['user_id']): ?>
              <button class="btn btn-danger btn-sm" onclick="deleteUser(<?= $u['id'] ?>)">🗑️</button>
              <?php endif; ?>
            </div></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table></div>
    </div>
    <?php endforeach; ?>
    <script>
    function openAddUserModal(role) {
      openModal('Tambah User ' + role.charAt(0).toUpperCase()+role.slice(1), `
        <input type="hidden" id="u-role" value="${role}">
        <div class="form-row">
          <div class="field"><label>Nama Lengkap</label><input type="text" id="u-nama"></div>
          <div class="field"><label>Username</label><input type="text" id="u-uname"></div>
        </div>
        <div class="form-row">
          <div class="field"><label>Password</label><input type="password" id="u-pass"></div>
          <div class="field"><label>Telepon</label><input type="text" id="u-telp"></div>
        </div>
        ${role==='karyawan' ? `
        <div class="form-row">
          <div class="field"><label>Divisi</label><select id="u-divisi">
            <option>Cuci & Pengeringan</option><option>Setrika & Packing</option>
          </select></div>
          <div class="field"><label>Gaji Pokok</label><input type="number" id="u-gaji" placeholder="2500000"></div>
        </div>` : '<input type="hidden" id="u-divisi" value=""><input type="hidden" id="u-gaji" value="0">'}
      `, `<button class="btn btn-outline" onclick="closeModalDirect()">Batal</button>
          <button class="btn btn-primary" onclick="simpanUser()">Tambah</button>`);
    }
    async function simpanUser() {
      const r = await apiPost('api/users.php', {
        nama: document.getElementById('u-nama').value,
        username: document.getElementById('u-uname').value,
        password: document.getElementById('u-pass').value,
        role: document.getElementById('u-role').value,
        telepon: document.getElementById('u-telp').value,
        divisi: document.getElementById('u-divisi')?.value,
        gaji_pokok: document.getElementById('u-gaji')?.value || 0,
      });
      if (r.success) { closeModalDirect(); showToast(r.message); navigateTo('users'); }
      else showToast(r.message,'error');
    }
    async function editUser(id) {
      const r = await apiGet(`api/users.php?id=${id}`);
      if (!r.success) return;
      const u = r.data;
      openModal('Edit User', `
        <input type="hidden" id="eu-id" value="${u.id}">
        <div class="form-row">
          <div class="field"><label>Nama Lengkap</label><input type="text" id="eu-nama" value="${u.nama}"></div>
          <div class="field"><label>Telepon</label><input type="text" id="eu-telp" value="${u.telepon||''}"></div>
        </div>
        <div class="field"><label>Password Baru (kosongkan jika tidak diubah)</label><input type="password" id="eu-pass"></div>
        <div class="field"><label>Status</label><select id="eu-status">
          <option value="aktif" ${u.status=='aktif'?'selected':''}>Aktif</option>
          <option value="nonaktif" ${u.status=='nonaktif'?'selected':''}>Nonaktif</option>
        </select></div>
      `, `<button class="btn btn-outline" onclick="closeModalDirect()">Batal</button>
          <button class="btn btn-primary" onclick="updateUser()">Simpan</button>`);
    }
    async function updateUser() {
      const r = await apiPost('api/users.php', {
        action: 'update',
        id: document.getElementById('eu-id').value,
        nama: document.getElementById('eu-nama').value,
        telepon: document.getElementById('eu-telp').value,
        password: document.getElementById('eu-pass').value,
        status: document.getElementById('eu-status').value,
      });
      if (r.success) { closeModalDirect(); showToast(r.message); navigateTo('users'); }
      else showToast(r.message,'error');
    }
    async function deleteUser(id) {
      if (!confirm('Hapus user ini?')) return;
      const r = await apiPost('api/users.php', { action: 'delete', id });
      if (r.success) { showToast(r.message); navigateTo('users'); }
      else showToast(r.message,'error');
    }
    </script>
    <?php
    break;

// ============================================================
case 'akun':
    $u = $db->prepare("SELECT * FROM users WHERE id=?");
    $u->execute([$user['id']]);
    $uData = $u->fetch();
    ?>
    <div class="page-header"><div><div class="page-heading">Informasi Akun</div></div></div>
    <div style="max-width:500px">
      <div class="card mb-16">
        <div class="card-body" style="display:flex;align-items:center;gap:16px;padding:24px">
          <div style="width:64px;height:64px;border-radius:50%;background:linear-gradient(135deg,#1a73e8,#00897b);display:flex;align-items:center;justify-content:center;color:white;font-size:24px;font-weight:700"><?= strtoupper(substr($uData['nama'],0,2)) ?></div>
          <div>
            <div style="font-size:18px;font-weight:700"><?= htmlspecialchars($uData['nama']) ?></div>
            <div class="text-gray">Karyawan · <?= htmlspecialchars($uData['divisi'] ?? '-') ?></div>
            <span class="badge karyawan" style="margin-top:6px">Aktif</span>
          </div>
        </div>
      </div>
      <div class="card mb-16">
        <div class="card-header"><div class="card-title">Data Akun</div></div>
        <div class="card-body">
          <?php foreach ([
            ['Nama Lengkap', $uData['nama']],
            ['Username', $uData['username']],
            ['Divisi', $uData['divisi'] ?? '-'],
            ['Telepon', $uData['telepon'] ?? '-'],
            ['Bergabung', date('d F Y', strtotime($uData['created_at']))],
          ] as [$l,$v]): ?>
          <div style="display:flex;justify-content:space-between;padding:10px 0;border-bottom:1px solid var(--gray-100)">
            <span class="text-gray"><?= $l ?></span><span class="fw-bold"><?= htmlspecialchars($v) ?></span>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
      <button class="btn btn-outline" onclick="openUbahAkunModal()">✏️ Ubah Data</button>
    </div>
    <script>
    function openUbahAkunModal() {
      openModal('Ubah Data Akun', `
        <div class="field"><label>Nama Lengkap</label><input type="text" id="ak-nama" value="<?= htmlspecialchars($uData['nama'], ENT_QUOTES) ?>"></div>
        <div class="field"><label>Telepon</label><input type="text" id="ak-telp" value="<?= htmlspecialchars($uData['telepon'] ?? '', ENT_QUOTES) ?>"></div>
        <hr class="divider">
        <div class="field"><label>Password Baru (opsional)</label><input type="password" id="ak-pass" placeholder="Kosongkan jika tidak ingin ubah"></div>
        <div class="field"><label>Konfirmasi Password</label><input type="password" id="ak-pass2" placeholder="Ulangi password baru"></div>
      `, `<button class="btn btn-outline" onclick="closeModalDirect()">Batal</button>
          <button class="btn btn-primary" onclick="simpanAkun()">Simpan</button>`);
    }
    async function simpanAkun() {
      const pass = document.getElementById('ak-pass').value;
      const pass2 = document.getElementById('ak-pass2').value;
      if (pass && pass !== pass2) { alert('Password tidak cocok!'); return; }
      const r = await apiPost('api/users.php', {
        action: 'update_self',
        nama: document.getElementById('ak-nama').value,
        telepon: document.getElementById('ak-telp').value,
        password: pass,
      });
      if (r.success) { closeModalDirect(); showToast(r.message); navigateTo('akun'); }
      else showToast(r.message,'error');
    }
    </script>
    <?php
    break;

// ============================================================
case 'gaji':
    $bulan = date('n');
    $tahun = date('Y');
    $gajiList = $db->prepare("SELECT * FROM penggajian WHERE user_id=? ORDER BY periode_tahun DESC, periode_bulan DESC LIMIT 12");
    $gajiList->execute([$user['id']]);
    $gajis = $gajiList->fetchAll();
    $gajiSekarang = $gajis[0] ?? null;
    $bulanNama = ['','Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
    ?>
    <div class="page-header">
      <div><div class="page-heading">Gaji & Lembur</div></div>
    </div>
    <?php if ($gajiSekarang): ?>
    <div class="gaji-card">
      <div class="month">Total Gaji <?= $bulanNama[$gajiSekarang['periode_bulan']] ?> <?= $gajiSekarang['periode_tahun'] ?></div>
      <div class="amount"><?= formatRupiah($gajiSekarang['total']) ?></div>
      <div class="gaji-breakdown">
        <div class="item"><div class="l">Gaji Pokok</div><div class="v"><?= formatRupiah($gajiSekarang['gaji_pokok']) ?></div></div>
        <div class="item"><div class="l">Lembur</div><div class="v"><?= formatRupiah($gajiSekarang['lembur']) ?></div></div>
        <div class="item"><div class="l">Bonus</div><div class="v"><?= formatRupiah($gajiSekarang['bonus']) ?></div></div>
      </div>
    </div>
    <?php else: ?>
    <div class="notice warning">⚠️ Data gaji belum tersedia bulan ini.</div>
    <?php endif; ?>
    <div class="card">
      <div class="card-header"><div class="card-title">Riwayat Gaji</div></div>
      <div class="table-wrap"><table>
        <thead><tr><th>Periode</th><th>Gaji Pokok</th><th>Lembur</th><th>Bonus</th><th>Total</th><th>Status</th></tr></thead>
        <tbody>
          <?php foreach ($gajis as $g): ?>
          <tr>
            <td class="fw-bold"><?= $bulanNama[$g['periode_bulan']] ?> <?= $g['periode_tahun'] ?></td>
            <td><?= formatRupiah($g['gaji_pokok']) ?></td>
            <td class="text-blue"><?= $g['lembur']>0 ? formatRupiah($g['lembur']) : '-' ?></td>
            <td class="text-green"><?= $g['bonus']>0 ? formatRupiah($g['bonus']) : '-' ?></td>
            <td class="fw-bold text-green"><?= formatRupiah($g['total']) ?></td>
            <td><span class="badge <?= $g['status']=='dibayar'?'success':'warning' ?>"><?= $g['status'] === 'dibayar' ? '✅ Dibayar' : 'Draft' ?></span></td>
          </tr>
          <?php endforeach; ?>
          <?php if (empty($gajis)): ?>
          <tr><td colspan="6" style="text-align:center;color:var(--gray-400);padding:24px">Belum ada riwayat gaji</td></tr>
          <?php endif; ?>
        </tbody>
      </table></div>
    </div>
    <?php
    break;

case 'pengeluaran':
    $peng = $db->query("SELECT * FROM pengeluaran ORDER BY tgl DESC LIMIT 50")->fetchAll();
    ?>
    <div class="page-header">
      <div><div class="page-heading">Pengeluaran Operasional</div></div>
      <button class="btn btn-primary" onclick="tambahPengeluaranModal2()">+ Tambah</button>
    </div>
    <div class="card">
      <div class="table-wrap"><table>
        <thead><tr><th>Nama</th><th>Kategori</th><th>Jumlah</th><th>Tanggal</th><th>Aksi</th></tr></thead>
        <tbody>
          <?php foreach ($peng as $p): ?>
          <tr>
            <td class="fw-bold"><?= htmlspecialchars($p['nama']) ?></td>
            <td><span class="badge info"><?= htmlspecialchars($p['kategori'] ?? '-') ?></span></td>
            <td class="fw-bold text-red"><?= formatRupiah($p['jumlah']) ?></td>
            <td class="text-gray"><?= date('d M Y', strtotime($p['tgl'])) ?></td>
            <td><button class="btn btn-danger btn-sm" onclick="hapusPengeluaran(<?= $p['id'] ?>)">🗑️</button></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table></div>
    </div>
    <script>
    function tambahPengeluaranModal2() {
      openModal('Tambah Pengeluaran', `
        <div class="field"><label>Nama</label><input type="text" id="p2-nama"></div>
        <div class="form-row">
          <div class="field"><label>Jumlah (Rp)</label><input type="number" id="p2-jml"></div>
          <div class="field"><label>Kategori</label><select id="p2-kat">
            <option>Deterjen</option><option>Pewangi</option><option>Listrik</option><option>Air</option><option>Lainnya</option>
          </select></div>
        </div>
        <div class="field"><label>Tanggal</label><input type="date" id="p2-tgl" value="${new Date().toISOString().split('T')[0]}"></div>
      `, `<button class="btn btn-outline" onclick="closeModalDirect()">Batal</button>
          <button class="btn btn-primary" onclick="savePeng2()">Simpan</button>`);
    }
    async function savePeng2() {
      const r = await apiPost('api/pengeluaran.php', {
        nama: document.getElementById('p2-nama').value,
        jumlah: document.getElementById('p2-jml').value,
        kategori: document.getElementById('p2-kat').value,
        tgl: document.getElementById('p2-tgl').value,
      });
      if (r.success) { closeModalDirect(); showToast(r.message); navigateTo('pengeluaran'); }
      else showToast(r.message,'error');
    }
    async function hapusPengeluaran(id) {
      if (!confirm('Hapus pengeluaran ini?')) return;
      const r = await apiPost('api/pengeluaran.php', { action:'delete', id });
      if (r.success) { showToast(r.message); navigateTo('pengeluaran'); }
      else showToast(r.message,'error');
    }
    </script>
    <?php
    break;

default:
    echo '<div class="notice warning">⚠️ Halaman tidak ditemukan.</div>';
}

// ============================================================
// Helper functions (local)
function statusBadgeHtml(string $status): string {
    $labels = ['proses'=>'Menunggu','dicuci'=>'Dicuci','dikeringkan'=>'Dikeringkan','disetrika'=>'Disetrika','selesai'=>'Selesai'];
    return '<span class="badge '.htmlspecialchars($status).'">'.htmlspecialchars($labels[$status] ?? $status).'</span>';
}
