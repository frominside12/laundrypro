<?php
require_once 'includes/config.php';
if (isLoggedIn()) { header('Location: dashboard.php'); exit; }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    if (empty($username) || empty($password)) {
        $error = 'Username dan password wajib diisi.';
    } else {
        $db = getDB();
        $stmt = $db->prepare("SELECT * FROM users WHERE username=? AND role='kasir' AND status='aktif' LIMIT 1");
        $stmt->execute([$username]);
        $user = $stmt->fetch();
        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id']    = $user['id'];
            $_SESSION['user_nama']  = $user['nama'];
            $_SESSION['user_role']  = $user['role'];
            $_SESSION['user_divisi']= $user['divisi'];
            logActivity('login', 'Kasir login: ' . $username);
            header('Location: dashboard.php'); exit;
        } else {
            $error = 'Username atau password salah.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>LaundryPro — Login Kasir</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Space+Grotesk:wght@600;700;800&display=swap" rel="stylesheet">
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
body{font-family:'Plus Jakarta Sans',sans-serif;min-height:100vh;display:flex;background:#f0faf8}

.left{
  width:480px;flex-shrink:0;
  background:linear-gradient(160deg,#004d40 0%,#00897b 50%,#00796b 100%);
  display:flex;flex-direction:column;justify-content:space-between;
  padding:52px 48px;color:white;position:relative;overflow:hidden;
}
.left .circle1{position:absolute;top:-100px;right:-100px;width:380px;height:380px;border-radius:50%;background:rgba(255,255,255,.06)}
.left .circle2{position:absolute;bottom:-80px;left:-80px;width:300px;height:300px;border-radius:50%;background:rgba(255,255,255,.04)}
.lc{position:relative;z-index:1}

.back-btn{display:inline-flex;align-items:center;gap:6px;color:rgba(255,255,255,.65);font-size:13px;text-decoration:none;margin-bottom:40px;transition:color .2s}
.back-btn:hover{color:white}

.role-badge-left{display:inline-flex;align-items:center;gap:10px;background:rgba(255,255,255,.15);border:1px solid rgba(255,255,255,.25);padding:10px 16px;border-radius:12px;margin-bottom:28px}
.role-badge-left .icon{width:36px;height:36px;background:rgba(255,255,255,.2);border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:18px}
.role-badge-left .role-name{font-weight:700;font-size:14px}
.role-badge-left .role-sub{font-size:11px;opacity:.7}

.left h2{font-family:'Space Grotesk',sans-serif;font-size:34px;font-weight:800;line-height:1.25;margin-bottom:14px}
.left p{font-size:14px;opacity:.7;line-height:1.75;margin-bottom:36px}

.access-list{display:flex;flex-direction:column;gap:12px}
.access-item{display:flex;align-items:center;gap:12px;font-size:13.5px}
.access-item .dot{width:8px;height:8px;border-radius:50%;background:rgba(255,255,255,.5);flex-shrink:0}

.left-footer{position:relative;z-index:1}
.other-roles{display:flex;gap:8px;flex-wrap:wrap}
.other-role-btn{display:flex;align-items:center;gap:6px;padding:8px 12px;background:rgba(255,255,255,.1);border:1px solid rgba(255,255,255,.2);border-radius:8px;color:white;text-decoration:none;font-size:12px;font-weight:600;transition:all .2s}
.other-role-btn:hover{background:rgba(255,255,255,.2)}
.lfooter-text{font-size:11px;opacity:.4;margin-top:14px}

.right{flex:1;display:flex;align-items:center;justify-content:center;padding:40px}
.form-box{width:100%;max-width:420px}
.form-header{margin-bottom:32px}
.form-header h3{font-size:26px;font-weight:800;color:#111827;margin-bottom:6px}
.form-header p{color:#6b7280;font-size:14px}

.field{margin-bottom:20px}
.field label{display:block;font-size:13px;font-weight:700;color:#374151;margin-bottom:8px}
.input-wrap{position:relative}
.input-wrap .ico{position:absolute;left:14px;top:50%;transform:translateY(-50%);font-size:16px;color:#9ca3af}
.field input{
  width:100%;padding:13px 14px 13px 42px;
  border:2px solid #e5e7eb;border-radius:12px;
  font-size:14px;font-family:inherit;color:#111827;
  outline:none;transition:all .2s;background:white;
}
.field input:focus{border-color:#00897b;box-shadow:0 0 0 4px rgba(0,137,123,.1)}
.show-pass{position:absolute;right:14px;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;color:#9ca3af;font-size:13px;font-family:inherit;font-weight:600}

.remember-row{display:flex;align-items:center;justify-content:space-between;margin-bottom:24px}
.remember-row label{display:flex;align-items:center;gap:8px;font-size:13px;color:#6b7280;cursor:pointer}
.remember-row input[type=checkbox]{width:16px;height:16px;accent-color:#00897b}

.btn-login{
  width:100%;padding:15px;border:none;border-radius:12px;
  font-size:15px;font-weight:800;font-family:inherit;cursor:pointer;
  background:linear-gradient(135deg,#00897b,#00695c);
  color:white;transition:all .2s;
}
.btn-login:hover{transform:translateY(-2px);box-shadow:0 8px 24px rgba(0,137,123,.4)}

.err{background:#fef2f2;border:1.5px solid #fca5a5;color:#991b1b;padding:13px 15px;border-radius:10px;font-size:13px;margin-bottom:20px}
.hint-box{margin-top:20px;background:#e0f2f1;border-radius:10px;padding:14px;font-size:12.5px;color:#004d40}
.hint-box strong{display:block;margin-bottom:4px;font-size:13px}

/* Shift info box */
.shift-box{background:#f0fdf4;border:1.5px solid #bbf7d0;border-radius:12px;padding:16px;margin-bottom:24px}
.shift-box .shift-title{font-size:12px;font-weight:700;color:#065f46;margin-bottom:8px;text-transform:uppercase;letter-spacing:.5px}
.shift-grid{display:grid;grid-template-columns:1fr 1fr;gap:8px}
.shift-item{font-size:12px;color:#374151}
.shift-item span{font-weight:700;color:#065f46}

@media(max-width:860px){.left{display:none}}
</style>
</head>
<body>

<div class="left">
  <div class="circle1"></div><div class="circle2"></div>
  <div class="lc">
    <a href="index.php" class="back-btn">← Kembali ke pilihan role</a>
    <div class="role-badge-left">
      <div class="icon">💳</div>
      <div><div class="role-name">Kasir / Operator</div><div class="role-sub">Transaksi & Pembayaran</div></div>
    </div>
    <h2>Selamat Datang,<br>Kasir!</h2>
    <p>Login untuk mulai melayani pelanggan dan mengelola transaksi laundry harian.</p>
    <div class="access-list">
      <div class="access-item"><div class="dot"></div>Input & cetak struk transaksi baru</div>
      <div class="access-item"><div class="dot"></div>Pilih metode: Tunai, Transfer, QRIS</div>
      <div class="access-item"><div class="dot"></div>Hitung kembalian otomatis</div>
      <div class="access-item"><div class="dot"></div>Monitor status pengerjaan laundry</div>
      <div class="access-item"><div class="dot"></div>Rekomendasi pelanggan & layanan</div>
    </div>
  </div>
  <div class="left-footer">
    <div style="font-size:12px;opacity:.6;margin-bottom:10px">Login sebagai role lain:</div>
    <div class="other-roles">
      <a href="login-admin.php" class="other-role-btn">👑 Admin</a>
      <a href="login-karyawan.php" class="other-role-btn">👷 Karyawan</a>
    </div>
    <div class="lfooter-text">© <?= date('Y') ?> LaundryPro</div>
  </div>
</div>

<div class="right">
  <div class="form-box">
    <div class="form-header">
      <h3>Login Kasir</h3>
      <p>Masukkan kredensial akun kasir Anda</p>
    </div>

    <!-- Info shift -->
    <div class="shift-box">
      <div class="shift-title">📅 Info Hari Ini</div>
      <div class="shift-grid">
        <div class="shift-item">Tanggal <span><?= date('d M Y') ?></span></div>
        <div class="shift-item">Hari <span><?= ['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'][date('w')] ?></span></div>
        <div class="shift-item">Jam <span id="jam-sekarang"><?= date('H:i') ?></span></div>
        <div class="shift-item">Status <span style="color:#16a34a">● Buka</span></div>
      </div>
    </div>

    <?php if ($error): ?>
    <div class="err">⚠️ <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST">
      <div class="field">
        <label>Username Kasir</label>
        <div class="input-wrap">
          <span class="ico">👤</span>
          <input type="text" name="username" placeholder="Masukkan username kasir" value="kasir1" required autocomplete="username">
        </div>
      </div>
      <div class="field">
        <label>Password</label>
        <div class="input-wrap">
          <span class="ico">🔒</span>
          <input type="password" name="password" id="pass-input" placeholder="Masukkan password" value="admin123" required>
          <button type="button" class="show-pass" onclick="togglePass()">Lihat</button>
        </div>
      </div>
      <div class="remember-row">
        <label><input type="checkbox"> Ingat saya</label>
      </div>
      <button type="submit" class="btn-login">💳 Masuk sebagai Kasir</button>
    </form>

    <div class="hint-box">
      <strong>💡 Akun Demo Kasir</strong>
      Username: <code>kasir1</code> atau <code>kasir2</code> · Password: <code>admin123</code>
    </div>
  </div>
</div>

<script>
function togglePass() {
  const inp = document.getElementById('pass-input');
  const btn = inp.nextElementSibling;
  inp.type = inp.type === 'password' ? 'text' : 'password';
  btn.textContent = inp.type === 'password' ? 'Lihat' : 'Sembunyikan';
}
// Update jam realtime
setInterval(() => {
  const now = new Date();
  const jam = now.getHours().toString().padStart(2,'0') + ':' + now.getMinutes().toString().padStart(2,'0');
  document.getElementById('jam-sekarang').textContent = jam;
}, 1000);
</script>
</body>
</html>
