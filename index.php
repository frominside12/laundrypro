<?php
require_once 'includes/config.php';
if (isLoggedIn()) { header('Location: dashboard.php'); exit; }
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>LaundryPro — Pilih Role</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Space+Grotesk:wght@600;700;800&display=swap" rel="stylesheet">
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
body{
  font-family:'Plus Jakarta Sans',sans-serif;
  min-height:100vh;
  background:linear-gradient(135deg,#0f172a 0%,#1e3a5f 50%,#0f172a 100%);
  display:flex;align-items:center;justify-content:center;
  padding:24px;
  overflow:hidden;
  position:relative;
}

/* Background orbs */
body::before{
  content:'';position:absolute;top:-200px;left:-200px;
  width:600px;height:600px;border-radius:50%;
  background:radial-gradient(circle,rgba(26,115,232,.15) 0%,transparent 70%);
  animation:float1 8s ease-in-out infinite;
}
body::after{
  content:'';position:absolute;bottom:-200px;right:-200px;
  width:500px;height:500px;border-radius:50%;
  background:radial-gradient(circle,rgba(0,137,123,.12) 0%,transparent 70%);
  animation:float2 10s ease-in-out infinite;
}
@keyframes float1{0%,100%{transform:translateY(0)}50%{transform:translateY(30px)}}
@keyframes float2{0%,100%{transform:translateY(0)}50%{transform:translateY(-30px)}}

.wrap{position:relative;z-index:1;width:100%;max-width:900px}

/* Header */
.header{text-align:center;margin-bottom:52px}
.logo-wrap{display:inline-flex;align-items:center;gap:14px;margin-bottom:24px}
.logo-icon{
  width:60px;height:60px;border-radius:16px;
  background:linear-gradient(135deg,#1a73e8,#00897b);
  display:flex;align-items:center;justify-content:center;
  font-size:28px;box-shadow:0 8px 24px rgba(26,115,232,.4);
}
.logo-name{font-family:'Space Grotesk',sans-serif;font-size:28px;font-weight:800;color:white}
.header h1{font-size:38px;font-weight:800;color:white;line-height:1.2;margin-bottom:12px}
.header h1 span{
  background:linear-gradient(90deg,#60a5fa,#34d399);
  -webkit-background-clip:text;-webkit-text-fill-color:transparent;
}
.header p{font-size:16px;color:rgba(255,255,255,.55);max-width:480px;margin:0 auto}

/* Cards grid */
.cards{display:grid;grid-template-columns:repeat(3,1fr);gap:20px}

.role-card{
  position:relative;overflow:hidden;
  background:rgba(255,255,255,.05);
  border:1.5px solid rgba(255,255,255,.1);
  border-radius:20px;padding:36px 28px;
  text-decoration:none;color:white;
  transition:all .3s ease;
  backdrop-filter:blur(10px);
  cursor:pointer;display:block;
}
.role-card::before{
  content:'';position:absolute;inset:0;opacity:0;
  transition:opacity .3s;border-radius:20px;
}
.role-card.admin::before  { background:linear-gradient(135deg,rgba(26,115,232,.2),rgba(21,87,176,.2)); }
.role-card.kasir::before  { background:linear-gradient(135deg,rgba(0,137,123,.2),rgba(0,105,92,.2)); }
.role-card.karyawan::before{ background:linear-gradient(135deg,rgba(124,58,237,.2),rgba(91,33,182,.2)); }

.role-card:hover{ transform:translateY(-6px); border-color:rgba(255,255,255,.3); }
.role-card:hover::before{ opacity:1; }
.role-card.admin:hover  { box-shadow:0 20px 60px rgba(26,115,232,.3); }
.role-card.kasir:hover  { box-shadow:0 20px 60px rgba(0,137,123,.3); }
.role-card.karyawan:hover{ box-shadow:0 20px 60px rgba(124,58,237,.3); }

.card-icon{
  width:64px;height:64px;border-radius:16px;
  display:flex;align-items:center;justify-content:center;
  font-size:28px;margin-bottom:20px;
}
.admin    .card-icon{background:linear-gradient(135deg,#1a73e8,#1557b0)}
.kasir    .card-icon{background:linear-gradient(135deg,#00897b,#00695c)}
.karyawan .card-icon{background:linear-gradient(135deg,#7c3aed,#5b21b6)}

.card-title{font-family:'Space Grotesk',sans-serif;font-size:20px;font-weight:700;margin-bottom:8px}
.card-desc{font-size:13.5px;color:rgba(255,255,255,.55);line-height:1.65;margin-bottom:24px}

.card-features{display:flex;flex-direction:column;gap:7px;margin-bottom:28px}
.feature-item{display:flex;align-items:center;gap:8px;font-size:12.5px;color:rgba(255,255,255,.65)}
.feature-item::before{content:'✓';width:18px;height:18px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:10px;font-weight:700;flex-shrink:0}
.admin .feature-item::before    {background:rgba(26,115,232,.4);color:#60a5fa}
.kasir .feature-item::before    {background:rgba(0,137,123,.4);color:#34d399}
.karyawan .feature-item::before {background:rgba(124,58,237,.4);color:#a78bfa}

.card-btn{
  width:100%;padding:13px;border:none;border-radius:12px;
  font-size:14px;font-weight:700;font-family:inherit;cursor:pointer;
  color:white;transition:all .2s;
  display:flex;align-items:center;justify-content:center;gap:8px;
}
.admin    .card-btn{background:linear-gradient(135deg,#1a73e8,#1557b0)}
.kasir    .card-btn{background:linear-gradient(135deg,#00897b,#00695c)}
.karyawan .card-btn{background:linear-gradient(135deg,#7c3aed,#5b21b6)}
.card-btn:hover{opacity:.85;transform:translateY(-1px)}

.footer{text-align:center;margin-top:40px;font-size:13px;color:rgba(255,255,255,.3)}

@media(max-width:720px){
  .cards{grid-template-columns:1fr}
  .header h1{font-size:28px}
}
@media(max-width:900px) and (min-width:721px){
  .cards{grid-template-columns:1fr 1fr}
  .role-card:last-child{grid-column:1/-1;max-width:380px;margin:0 auto;width:100%}
}
</style>
</head>
<body>
<div class="wrap">
  <div class="header">
    <div class="logo-wrap">
      <div class="logo-icon">🧺</div>
      <span class="logo-name">LaundryPro</span>
    </div>
    <h1>Masuk sebagai <span>siapa?</span></h1>
    <p>Pilih role Anda untuk melanjutkan ke halaman login yang sesuai.</p>
  </div>

  <div class="cards">

    <!-- ADMIN -->
    <a href="login-admin.php" class="role-card admin">
      <div class="card-icon">👑</div>
      <div class="card-title">Administrator</div>
      <div class="card-desc">Akses penuh ke seluruh fitur manajemen sistem laundry.</div>
      <div class="card-features">
        <div class="feature-item">Dashboard & laporan keuangan</div>
        <div class="feature-item">Kelola user & karyawan</div>
        <div class="feature-item">Manajemen penggajian</div>
        <div class="feature-item">Kelola layanan & harga</div>
      </div>
      <button class="card-btn">Masuk sebagai Admin →</button>
    </a>

    <!-- KASIR -->
    <a href="login-kasir.php" class="role-card kasir">
      <div class="card-icon">💳</div>
      <div class="card-title">Kasir / Operator</div>
      <div class="card-desc">Kelola transaksi harian, pembayaran, dan monitoring laundry.</div>
      <div class="card-features">
        <div class="feature-item">Input transaksi baru</div>
        <div class="feature-item">Pilih metode pembayaran</div>
        <div class="feature-item">Cetak struk transaksi</div>
        <div class="feature-item">Monitoring status laundry</div>
      </div>
      <button class="card-btn">Masuk sebagai Kasir →</button>
    </a>

    <!-- KARYAWAN -->
    <a href="login-karyawan.php" class="role-card karyawan">
      <div class="card-icon">👷</div>
      <div class="card-title">Karyawan</div>
      <div class="card-desc">Update status pengerjaan laundry dan lihat informasi gaji.</div>
      <div class="card-features">
        <div class="feature-item">Kelola antrian laundry</div>
        <div class="feature-item">Update status via kanban</div>
        <div class="feature-item">Lihat slip gaji</div>
        <div class="feature-item">Informasi akun pribadi</div>
      </div>
      <button class="card-btn">Masuk sebagai Karyawan →</button>
    </a>

  </div>

  <div class="footer">© <?= date('Y') ?> LaundryPro · Sistem Manajemen Laundry Modern</div>
</div>
</body>
</html>
