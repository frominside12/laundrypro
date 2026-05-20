<?php
/**
 * LaundryPro - Setup Password
 * Buka file ini di browser SEKALI untuk set password semua user demo
 * Contoh: http://localhost/laundrypro/setup.php
 * HAPUS file ini setelah dijalankan!
 */

// Konfigurasi database - sesuaikan jika perlu
$host = 'localhost';
$dbname = 'laundrypro';
$user = 'root';
$pass = ''; // kosong untuk XAMPP default

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);
} catch (PDOException $e) {
    die("<h2 style='color:red'>❌ Gagal koneksi database: " . $e->getMessage() . "</h2>
    <p>Edit variabel \$host, \$user, \$pass di file ini sesuai konfigurasi Anda.</p>");
}

$newPassword = 'admin123';
$hash = password_hash($newPassword, PASSWORD_BCRYPT);

// Update semua user dengan hash baru
$stmt = $pdo->prepare("UPDATE users SET password = ?");
$stmt->execute([$hash]);
$affected = $stmt->rowCount();

// Verifikasi hash
$verify = password_verify($newPassword, $hash);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>LaundryPro Setup</title>
<style>
body { font-family: sans-serif; max-width: 600px; margin: 60px auto; padding: 20px; }
.ok { background: #d1fae5; border: 1px solid #6ee7b7; padding: 20px; border-radius: 10px; }
.err { background: #fee2e2; border: 1px solid #fca5a5; padding: 20px; border-radius: 10px; }
code { background: #f3f4f6; padding: 3px 8px; border-radius: 4px; font-size: 14px; }
table { width: 100%; border-collapse: collapse; margin-top: 16px; }
th, td { padding: 10px 14px; border: 1px solid #e5e7eb; text-align: left; }
th { background: #f9fafb; font-size: 13px; }
.btn { display: inline-block; padding: 12px 24px; background: #1a73e8; color: white; text-decoration: none; border-radius: 8px; font-weight: bold; margin-top: 20px; }
</style>
</head>
<body>

<?php if ($verify && $affected > 0): ?>
<div class="ok">
  <h2>✅ Setup Berhasil!</h2>
  <p><strong><?= $affected ?> user</strong> berhasil diupdate passwordnya.</p>
  <p>Hash PHP yang dihasilkan:</p>
  <code style="font-size:11px;word-break:break-all"><?= htmlspecialchars($hash) ?></code>
</div>

<h3 style="margin-top:24px">Akun Login:</h3>
<table>
  <thead><tr><th>Role</th><th>Username</th><th>Password</th></tr></thead>
  <tbody>
    <tr><td>👑 Admin</td><td><code>admin</code></td><td><code>admin123</code></td></tr>
    <tr><td>👑 Admin</td><td><code>admin2</code></td><td><code>admin123</code></td></tr>
    <tr><td>💳 Kasir</td><td><code>kasir1</code></td><td><code>admin123</code></td></tr>
    <tr><td>💳 Kasir</td><td><code>kasir2</code></td><td><code>admin123</code></td></tr>
    <tr><td>👷 Karyawan</td><td><code>joko</code></td><td><code>admin123</code></td></tr>
    <tr><td>👷 Karyawan</td><td><code>rina</code></td><td><code>admin123</code></td></tr>
    <tr><td>👷 Karyawan</td><td><code>hendra</code></td><td><code>admin123</code></td></tr>
    <tr><td>👷 Karyawan</td><td><code>putri</code></td><td><code>admin123</code></td></tr>
  </tbody>
</table>

<a href="index.php" class="btn">🚀 Pergi ke Halaman Login</a>

<p style="margin-top:24px;color:#ef4444;font-weight:bold">
  ⚠️ PENTING: Hapus file <code>setup.php</code> ini setelah selesai!
</p>

<?php else: ?>
<div class="err">
  <h2>❌ Setup Gagal</h2>
  <p>Rows affected: <?= $affected ?></p>
  <p>Hash verify: <?= $verify ? 'true' : 'false' ?></p>
  <p>Pastikan tabel <code>users</code> sudah ada (sudah import <code>database.sql</code>).</p>
</div>
<?php endif; ?>

</body>
</html>
