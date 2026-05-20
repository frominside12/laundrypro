-- ============================================================
-- LaundryPro - Database Schema
-- Compatible: MySQL 5.7+ / MariaDB 10.3+
-- ============================================================

CREATE DATABASE IF NOT EXISTS laundrypro CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE laundrypro;

-- ============================================================
-- TABEL USERS (Admin, Kasir, Karyawan)
-- ============================================================
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,  -- bcrypt hash
    role ENUM('admin','kasir','karyawan') NOT NULL DEFAULT 'karyawan',
    divisi VARCHAR(100) DEFAULT NULL,   -- untuk karyawan
    telepon VARCHAR(20) DEFAULT NULL,
    gaji_pokok DECIMAL(15,2) DEFAULT 0,
    status ENUM('aktif','nonaktif') DEFAULT 'aktif',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================================
-- TABEL LAYANAN
-- ============================================================
CREATE TABLE layanan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    jenis ENUM('Kiloan','Satuan','Tambahan') NOT NULL,
    harga DECIMAL(15,2) NOT NULL,
    satuan VARCHAR(20) NOT NULL DEFAULT '/kg',  -- /kg, /pcs, flat
    estimasi VARCHAR(50) DEFAULT NULL,
    deskripsi TEXT DEFAULT NULL,
    status ENUM('Aktif','Nonaktif') DEFAULT 'Aktif',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================================
-- TABEL PELANGGAN
-- ============================================================
CREATE TABLE pelanggan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    telepon VARCHAR(20) DEFAULT NULL,
    alamat TEXT DEFAULT NULL,
    email VARCHAR(100) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================================
-- TABEL TRANSAKSI
-- ============================================================
CREATE TABLE transaksi (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kode VARCHAR(20) NOT NULL UNIQUE,     -- TRX-001, TRX-002, ...
    pelanggan_id INT NOT NULL,
    kasir_id INT NOT NULL,                -- user yang input
    layanan_id INT NOT NULL,
    berat DECIMAL(8,2) DEFAULT NULL,      -- untuk layanan kiloan (kg)
    jumlah INT DEFAULT 1,                 -- untuk layanan satuan (pcs)
    harga_satuan DECIMAL(15,2) NOT NULL,
    subtotal DECIMAL(15,2) NOT NULL,
    tambahan JSON DEFAULT NULL,           -- layanan tambahan [{id, nama, harga}]
    total DECIMAL(15,2) NOT NULL,
    status ENUM('proses','dicuci','dikeringkan','disetrika','selesai') DEFAULT 'proses',
    karyawan_id INT DEFAULT NULL,         -- karyawan yang mengerjakan
    catatan TEXT DEFAULT NULL,
    tgl_masuk DATE NOT NULL,
    tgl_selesai DATE DEFAULT NULL,
    tgl_diambil DATETIME DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (pelanggan_id) REFERENCES pelanggan(id) ON DELETE RESTRICT,
    FOREIGN KEY (kasir_id) REFERENCES users(id) ON DELETE RESTRICT,
    FOREIGN KEY (layanan_id) REFERENCES layanan(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ============================================================
-- TABEL PENGGAJIAN
-- ============================================================
CREATE TABLE penggajian (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    periode_bulan TINYINT NOT NULL,       -- 1-12
    periode_tahun YEAR NOT NULL,
    gaji_pokok DECIMAL(15,2) NOT NULL,
    lembur DECIMAL(15,2) DEFAULT 0,
    bonus DECIMAL(15,2) DEFAULT 0,
    potongan DECIMAL(15,2) DEFAULT 0,
    total DECIMAL(15,2) NOT NULL,
    keterangan TEXT DEFAULT NULL,
    status ENUM('draft','dibayar') DEFAULT 'draft',
    tgl_bayar DATE DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ============================================================
-- TABEL PENGELUARAN OPERASIONAL
-- ============================================================
CREATE TABLE pengeluaran (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    jumlah DECIMAL(15,2) NOT NULL,
    kategori VARCHAR(50) DEFAULT NULL,    -- Deterjen, Listrik, Air, dll
    keterangan TEXT DEFAULT NULL,
    tgl DATE NOT NULL,
    created_by INT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ============================================================
-- TABEL LOG AKTIVITAS
-- ============================================================
CREATE TABLE activity_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT DEFAULT NULL,
    action VARCHAR(100) NOT NULL,
    detail TEXT DEFAULT NULL,
    ip_address VARCHAR(45) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ============================================================
-- INDEX UNTUK PERFORMA
-- ============================================================
CREATE INDEX idx_transaksi_status ON transaksi(status);
CREATE INDEX idx_transaksi_tgl ON transaksi(tgl_masuk);
CREATE INDEX idx_transaksi_pelanggan ON transaksi(pelanggan_id);
CREATE INDEX idx_penggajian_periode ON penggajian(periode_tahun, periode_bulan);

-- ============================================================
-- DATA AWAL (SEED)
-- ============================================================

-- Users (password: 'admin123' untuk semua akun demo)
-- Hash bcrypt dari 'admin123': $2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi
INSERT INTO users (nama, username, password, role, divisi, telepon, gaji_pokok) VALUES
('Admin Utama', 'admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', NULL, '08100000001', 0),
('Admin Dua', 'admin2', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', NULL, '08100000002', 0),
('Kasir Satu', 'kasir1', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'kasir', NULL, '08555555555', 2500000),
('Kasir Dua', 'kasir2', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'kasir', NULL, '08666666666', 2500000),
('Joko Susilo', 'joko', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'karyawan', 'Cuci & Pengeringan', '08111111111', 2500000),
('Rina Wati', 'rina', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'karyawan', 'Setrika & Packing', '08222222222', 2300000),
('Hendra Gunawan', 'hendra', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'karyawan', 'Cuci & Pengeringan', '08333333333', 2500000),
('Putri Ayu', 'putri', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'karyawan', 'Setrika & Packing', '08444444444', 2300000);

-- Layanan
INSERT INTO layanan (nama, jenis, harga, satuan, estimasi, deskripsi) VALUES
('Kiloan Reguler', 'Kiloan', 9000, '/kg', '2-3 hari', 'Cuci, keringkan, dan lipat rapi'),
('Kiloan Express', 'Kiloan', 15000, '/kg', '1 hari', 'Proses cepat selesai dalam 1 hari'),
('Satuan Jaket', 'Satuan', 20000, '/pcs', '2 hari', 'Cuci jaket berbagai jenis bahan'),
('Satuan Sepatu', 'Satuan', 25000, '/pcs', '3 hari', 'Cuci sepatu dengan sikat khusus'),
('Setrika Only', 'Tambahan', 5000, '/kg', '1 hari', 'Layanan setrika saja tanpa cuci'),
('Pewangi Premium', 'Tambahan', 3000, '/kg', '-', 'Tambahan pewangi premium pilihan');

-- Pelanggan
INSERT INTO pelanggan (nama, telepon, alamat) VALUES
('Budi Santoso', '08123456789', 'Jl. Merdeka No. 12, Cikarang'),
('Siti Rahayu', '08234567890', 'Jl. Pahlawan No. 5, Cikarang'),
('Ahmad Fauzi', '08345678901', 'Jl. Sudirman No. 8, Bekasi'),
('Dewi Lestari', '08456789012', 'Jl. Diponegoro No. 23, Cikarang'),
('Rizky Pratama', '08567890123', 'Jl. Ahmad Yani No. 41, Bekasi');

-- Transaksi sample
INSERT INTO transaksi (kode, pelanggan_id, kasir_id, layanan_id, berat, jumlah, harga_satuan, subtotal, total, status, tgl_masuk, tgl_selesai) VALUES
('TRX-001', 1, 3, 1, 3.0, 1, 9000, 27000, 27000, 'selesai', '2026-04-15', '2026-04-17'),
('TRX-002', 2, 3, 2, 5.0, 1, 15000, 75000, 75000, 'disetrika', '2026-04-15', '2026-04-17'),
('TRX-003', 3, 4, 3, NULL, 2, 20000, 40000, 40000, 'dicuci', '2026-04-16', '2026-04-18'),
('TRX-004', 4, 3, 1, 4.0, 1, 9000, 36000, 36000, 'dikeringkan', '2026-04-16', '2026-04-19'),
('TRX-005', 5, 4, 1, 2.0, 1, 9000, 18000, 18000, 'proses', '2026-04-15', '2026-04-18');

-- Pengeluaran sample
INSERT INTO pengeluaran (nama, jumlah, kategori, tgl, created_by) VALUES
('Deterjen Bubuk 10kg', 280000, 'Deterjen', '2026-04-01', 1),
('Pewangi Laundry 5L', 150000, 'Pewangi', '2026-04-01', 1),
('Listrik April', 450000, 'Listrik', '2026-04-05', 1),
('Air PDAM April', 220000, 'Air', '2026-04-05', 1);
