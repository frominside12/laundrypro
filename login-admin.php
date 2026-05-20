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
        $stmt = $db->prepare("SELECT * FROM users WHERE username=? AND role='admin' AND status='aktif' LIMIT 1");
        $stmt->execute([$username]);
        $user = $stmt->fetch();
        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id']    = $user['id'];
            $_SESSION['user_nama']  = $user['nama'];
            $_SESSION['user_role']  = $user['role'];
            $_SESSION['user_divisi']= $user['divisi'];
            logActivity('login', 'Admin login: ' . $username);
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
<title>LaundryPro — Login Admin</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Space+Grotesk:wght@600;700;800&display=swap" rel="stylesheet">
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
body{font-family:'Plus Jakarta Sans',sans-serif;min-height:100vh;display:flex;background:#f0f4ff}

.left{
  width:480px;flex-shrink:0;
  background:linear-gradient(160deg,#0d47a1 0%,#1a73e8 50%,#1565c0 100%);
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

/* RIGHT */
.right{flex:1;display:flex;align-items:center;justify-content:center;padding:40px}
.form-box{width:100%;max-width:420px}

.form-header{margin-bottom:32px}
.form-header h3{font-size:26px;font-weight:800;color:#111827;margin-bottom:6px}
.form-header p{color:#6b7280;font-size:14px}

.field{margin-bottom:20px}
.field label{display:block;font-size:13px;font-weight:700;color:#374151;margin-bottom:8px;letter-spacing:.3px}
.input-wrap{position:relative}
.input-wrap .ico{position:absolute;left:14px;top:50%;transform:translateY(-50%);font-size:16px;color:#9ca3af}
.field input{
  width:100%;padding:13px 14px 13px 42px;
  border:2px solid #e5e7eb;border-radius:12px;
  font-size:14px;font-family:inherit;color:#111827;
  outline:none;transition:all .2s;background:white;
}
.field input:focus{border-color:#1a73e8;box-shadow:0 0 0 4px rgba(26,115,232,.1)}

.show-pass{position:absolute;right:14px;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;color:#9ca3af;font-size:13px;font-family:inherit;font-weight:600}

.remember-row{display:flex;align-items:center;justify-content:space-between;margin-bottom:24px}
.remember-row label{display:flex;align-items:center;gap:8px;font-size:13px;color:#6b7280;cursor:pointer}
.remember-row input[type=checkbox]{width:16px;height:16px;accent-color:#1a73e8}

.btn-login{
  width:100%;padding:15px;border:none;border-radius:12px;
  font-size:15px;font-weight:800;font-family:inherit;cursor:pointer;
  background:linear-gradient(135deg,#1a73e8,#1557b0);
  color:white;transition:all .2s;letter-spacing:.3px;
}
.btn-login:hover{transform:translateY(-2px);box-shadow:0 8px 24px rgba(26,115,232,.4)}
.btn-login:active{transform:translateY(0)}

.err{background:#fef2f2;border:1.5px solid #fca5a5;color:#991b1b;padding:13px 15px;border-radius:10px;font-size:13px;margin-bottom:20px;display:flex;align-items:center;gap:8px}
.hint-box{margin-top:20px;background:#eff6ff;border-radius:10px;padding:14px;font-size:12.5px;color:#1e40af}
.hint-box strong{display:block;margin-bottom:4px;font-size:13px}

@media(max-width:860px){.left{display:none}}
</style>
</head>
<body>

<div class="left">
  <div class="circle1"></div><div class="circle2"></div>
  <div class="lc">
    <a href="index.php" class="back-btn">← Kembali ke pilihan role</a>
    <div class="role-badge-left">
      <div class="icon">👑</div>
      <div><div class="role-name">Administrator</div><div class="role-sub">Akses Level Tertinggi</div></div>
    </div>
    <h2>Selamat Datang,<br>Admin!</h2>
    <p>Login untuk mengakses panel administrasi lengkap sistem LaundryPro.</p>
    <div class="access-list">
      <div class="access-item"><div class="dot"></div>Dashboard & laporan keuangan lengkap</div>
      <div class="access-item"><div class="dot"></div>Manajemen user, karyawan, kasir</div>
      <div class="access-item"><div class="dot"></div>Penggajian & pengeluaran operasional</div>
      <div class="access-item"><div class="dot"></div>Kelola layanan, harga & paket</div>
      <div class="access-item"><div class="dot"></div>Analisis data dengan Python AI</div>
    </div>
  </div>
  <div class="left-footer">
    <div style="font-size:12px;opacity:.6;margin-bottom:10px">Login sebagai role lain:</div>
    <div class="other-roles">
      <a href="login-kasir.php" class="other-role-btn">💳 Kasir</a>
      <a href="login-karyawan.php" class="other-role-btn">👷 Karyawan</a>
    </div>
    <div class="lfooter-text">© <?= date('Y') ?> LaundryPro</div>
  </div>
</div>

<div class="right">
  <div class="form-box">
    <div class="form-header">
      <h3>Login Administrator</h3>
      <p>Masukkan kredensial akun admin Anda</p>
    </div>

    <?php if ($error): ?>
    <div class="err">⚠️ <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" id="login-form">
      <div class="field">
        <label>Username Admin</label>
        <div class="input-wrap">
          <span class="ico">👤</span>
          <input type="text" name="username" placeholder="Masukkan username" value="admin" required autocomplete="username">
        </div>
      </div>
      <div class="field">
        <label>Password</label>
        <div class="input-wrap">
          <span class="ico">🔒</span>
          <input type="password" name="password" id="pass-input" placeholder="Masukkan password" value="admin123" required autocomplete="current-password">
          <button type="button" class="show-pass" onclick="togglePass()">Lihat</button>
        </div>
      </div>
      <div class="remember-row">
        <label><input type="checkbox"> Ingat saya</label>
      </div>
      <button type="submit" class="btn-login">👑 Masuk sebagai Admin</button>
    </form>

    <div class="hint-box">
      <strong>💡 Akun Demo Admin</strong>
      Username: <code>admin</code> atau <code>admin2</code> · Password: <code>admin123</code>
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
</script>
</body>
</html>
