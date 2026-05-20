<?php
require_once 'includes/config.php';
requireLogin();

$user = currentUser();
$role = $user['role'];

// Navigasi per role
$navs = [
    'admin' => [
        ['section' => 'OVERVIEW'],
        ['id' => 'dashboard',   'icon' => '📊', 'label' => 'Dashboard'],
        ['section' => 'MANAJEMEN'],
        ['id' => 'layanan',     'icon' => '🏷️', 'label' => 'Kelola Layanan'],
        ['id' => 'users',       'icon' => '👥', 'label' => 'Kelola User'],
        ['id' => 'pelanggan',   'icon' => '🙍', 'label' => 'Data Pelanggan'],
        ['section' => 'KEUANGAN'],
        ['id' => 'laporan',     'icon' => '📈', 'label' => 'Laporan Keuangan'],
        ['id' => 'pengeluaran', 'icon' => '💸', 'label' => 'Pengeluaran'],
        ['id' => 'penggajian',  'icon' => '💰', 'label' => 'Penggajian'],
    ],
    'kasir' => [
        ['section' => 'KASIR'],
        ['id' => 'dashboard',       'icon' => '📊', 'label' => 'Dashboard'],
        ['id' => 'transaksi-baru',  'icon' => '➕', 'label' => 'Transaksi Baru'],
        ['id' => 'monitoring',      'icon' => '🔍', 'label' => 'Monitoring'],
        ['id' => 'pelanggan',       'icon' => '🙍', 'label' => 'Data Pelanggan'],
    ],
    'karyawan' => [
        ['section' => 'KARYAWAN'],
        ['id' => 'dashboard',       'icon' => '📊', 'label' => 'Dashboard'],
        ['id' => 'kelola-laundry',  'icon' => '🧺', 'label' => 'Kelola Laundry'],
        ['id' => 'akun',            'icon' => '👤', 'label' => 'Informasi Akun'],
        ['id' => 'gaji',            'icon' => '💵', 'label' => 'Gaji & Lembur'],
    ],
];

$roleLabel = ['admin' => 'Administrator', 'kasir' => 'Kasir / Operator', 'karyawan' => 'Karyawan'];
$avatarLetter = strtoupper(substr($user['nama'], 0, 2));
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= APP_NAME ?> — Dashboard</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&family=Space+Grotesk:wght@400;500;700&display=swap" rel="stylesheet">
<style>
<?php include 'assets/css/app.css'; ?>
</style>
</head>
<body>
<div id="app">
  <!-- SIDEBAR -->
  <aside class="sidebar">
    <div class="sidebar-logo">
      <div class="icon">🧺</div>
      <div>
        <div class="name"><?= APP_NAME ?></div>
        <div class="role-badge"><?= strtoupper($role) ?></div>
      </div>
    </div>
    <nav id="sidebar-nav">
      <?php foreach ($navs[$role] as $item): ?>
        <?php if (isset($item['section'])): ?>
          <div class="sidebar-section"><?= $item['section'] ?></div>
        <?php else: ?>
          <a class="nav-item" href="#" id="nav-<?= $item['id'] ?>" 
             onclick="navigateTo('<?= $item['id'] ?>'); return false;">
            <span class="nav-icon"><?= $item['icon'] ?></span>
            <?= $item['label'] ?>
          </a>
        <?php endif; ?>
      <?php endforeach; ?>
    </nav>
    <div class="sidebar-bottom">
      <div class="user-info">
        <div class="user-avatar"><?= $avatarLetter ?></div>
        <div class="meta">
          <div class="uname"><?= htmlspecialchars($user['nama']) ?></div>
          <div class="urole"><?= $roleLabel[$role] ?? $role ?></div>
        </div>
        <form method="POST" action="logout.php" style="display:inline">
          <button type="submit" class="btn-logout" title="Keluar">⏻</button>
        </form>
      </div>
    </div>
  </aside>

  <!-- MAIN -->
  <main class="main">
    <div class="topbar">
      <div class="topbar-title" id="topbar-title">Dashboard</div>
      <div class="topbar-right">
        <div class="badge-notif">🔔</div>
        <div class="topbar-user"><?= htmlspecialchars($user['nama']) ?></div>
      </div>
    </div>
    <div class="content" id="content">
      <div style="display:flex;align-items:center;justify-content:center;height:200px;color:#9ca3af">
        <span style="font-size:24px">⏳ Memuat...</span>
      </div>
    </div>
  </main>
</div>

<!-- MODAL -->
<div class="modal-overlay" id="modal-overlay" onclick="closeModal(event)">
  <div class="modal">
    <div class="modal-header">
      <span class="modal-title" id="modal-title">Modal</span>
      <button class="modal-close" onclick="closeModalDirect()">✕</button>
    </div>
    <div class="modal-body" id="modal-body"></div>
    <div class="modal-footer" id="modal-footer"></div>
  </div>
</div>

<script>
const ROLE = '<?= $role ?>';
const USER_ID = <?= $user['id'] ?>;
const USER_NAMA = '<?= htmlspecialchars($user['nama'], ENT_QUOTES) ?>';
</script>
<script src="assets/js/app.js"></script>
<script>
// Init
navigateTo('dashboard');
</script>
</body>
</html>
