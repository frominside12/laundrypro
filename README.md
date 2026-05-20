# LaundryPro — Panduan Instalasi & Hosting

Sistem Manajemen Laundry berbasis PHP + Python Analytics + MySQL

---

## 📁 Struktur Folder

```
laundrypro/
├── index.php              ← Halaman login
├── dashboard.php          ← Halaman utama (SPA)
├── logout.php             ← Proses logout
├── database.sql           ← Schema + data awal database
├── includes/
│   └── config.php         ← Konfigurasi DB & helper functions
├── assets/
│   ├── css/app.css        ← Stylesheet utama
│   └── js/app.js          ← JavaScript utama (navigasi SPA)
├── api/
│   ├── page.php           ← Router halaman (AJAX)
│   ├── transaksi.php      ← API CRUD transaksi
│   ├── layanan.php        ← API CRUD layanan
│   ├── users.php          ← API CRUD user
│   ├── pelanggan.php      ← API CRUD pelanggan
│   ├── penggajian.php     ← API penggajian
│   ├── pengeluaran.php    ← API pengeluaran
│   └── python_analysis.php← Bridge PHP → Python
└── python/
    ├── analyze.py         ← Script analisis Python
    └── requirements.txt   ← Dependensi Python
```

---

## 🚀 Cara Instalasi di Hosting / Server Lokal

### 1. Persiapan Database

1. Buka **phpMyAdmin** di hosting Anda
2. Buat database baru bernama `laundrypro` (atau nama lain)
3. Import file `database.sql` ke database tersebut
4. Database akan otomatis terisi tabel dan data demo

### 2. Upload File

1. Upload seluruh folder `laundrypro/` ke **public_html** (atau `htdocs` di XAMPP)
2. Pastikan semua file terupload dengan benar

### 3. Konfigurasi Database

Edit file `includes/config.php`:

```php
define('DB_HOST', 'localhost');       // biasanya localhost
define('DB_NAME', 'laundrypro');      // nama database yang dibuat
define('DB_USER', 'user_db_anda');    // username database
define('DB_PASS', 'password_anda');   // password database
define('APP_URL', 'https://domainanda.com/laundrypro'); // sesuaikan URL
```

### 4. Instalasi Python (Opsional - untuk Analisis AI)

Python dibutuhkan untuk fitur **Analisis AI** di Dashboard dan Laporan.
Jika tidak diinstal, sistem tetap berjalan normal dengan analisis PHP sebagai fallback.

**Di server/VPS:**
```bash
pip install pymysql
# atau
pip3 install -r python/requirements.txt
```

**Pastikan Python3 tersedia:**
```bash
python3 --version
```

Jika hosting shared tidak mendukung Python, fitur analisis akan menggunakan **fallback PHP** secara otomatis.

### 5. Permission File

```bash
chmod 755 python/analyze.py
chmod -R 755 api/
chmod -R 644 includes/
```

---

## 👤 Akun Demo (Login)

| Role      | Username | Password  |
|-----------|----------|-----------|
| Admin     | admin    | admin123  |
| Admin 2   | admin2   | admin123  |
| Kasir 1   | kasir1   | admin123  |
| Kasir 2   | kasir2   | admin123  |
| Karyawan  | joko     | admin123  |
| Karyawan  | rina     | admin123  |

> ⚠️ **Segera ganti password** setelah instalasi pertama!

---

## 🏷️ Fitur Per Role

### 👑 Admin
- Dashboard dengan grafik pendapatan & analisis AI
- Kelola Layanan (CRUD)
- Kelola User (Admin / Kasir / Karyawan)
- Data Pelanggan
- Laporan Keuangan (dengan analisis AI Python)
- Pengeluaran Operasional
- Penggajian Karyawan

### 💳 Kasir
- Dashboard transaksi harian
- Input Transaksi Baru
- Monitoring status laundry
- Data Pelanggan

### 👷 Karyawan
- Dashboard antrian kerja
- Kelola Laundry (Kanban board — update status)
- Informasi Akun
- Gaji & Lembur

---

## 🔧 Teknologi yang Digunakan

| Komponen   | Teknologi                    |
|------------|------------------------------|
| Backend    | PHP 7.4+ (PDO, bcrypt)       |
| Database   | MySQL 5.7+ / MariaDB 10.3+   |
| Analisis   | Python 3.8+ (PyMySQL)        |
| Frontend   | HTML5, CSS3, Vanilla JS (SPA)|
| Font       | Plus Jakarta Sans, Space Grotesk |

---

## 🛡️ Keamanan

- Password di-hash dengan **bcrypt** (bukan MD5/SHA1)
- Semua query menggunakan **PDO Prepared Statements** (anti SQL Injection)
- Session-based authentication
- Role-based access control (RBAC)
- Input sanitasi dengan `htmlspecialchars()`

---

## 📊 Fitur Analisis Python

Script `python/analyze.py` melakukan:

1. **Dashboard Analysis**
   - Trend pendapatan 6 bulan terakhir
   - Layanan terpopuler
   - Deteksi transaksi terlambat (>3 hari)
   - Pelanggan aktif bulanan

2. **Laporan Keuangan Analysis**
   - Perbandingan pendapatan bulan ini vs bulan lalu
   - Margin keuntungan
   - Distribusi status transaksi
   - Top pelanggan bulan ini
   - Rekomendasi bisnis otomatis

---

## ❓ Troubleshooting

**Error koneksi database:**
→ Cek kembali DB_HOST, DB_USER, DB_PASS, DB_NAME di `includes/config.php`

**Analisis AI tidak muncul:**
→ Normal jika Python tidak tersedia — sistem otomatis pakai PHP fallback
→ Pastikan `python3` tersedia: `which python3`
→ Install PyMySQL: `pip3 install pymysql`

**Halaman blank:**
→ Aktifkan error reporting PHP atau cek error log hosting
→ Pastikan PHP versi 7.4 ke atas

**Session expired terus:**
→ Cek setting session di `php.ini` hosting Anda

---

## 📞 Struktur Database (Ringkasan)

- `users` — Admin, Kasir, Karyawan
- `layanan` — Daftar layanan & harga
- `pelanggan` — Data pelanggan
- `transaksi` — Semua transaksi laundry
- `penggajian` — Data gaji karyawan per periode
- `pengeluaran` — Biaya operasional
- `activity_log` — Log aktivitas user

---

*LaundryPro v1.0 — Sistem Manajemen Laundry*
