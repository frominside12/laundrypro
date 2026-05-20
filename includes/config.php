<?php
// ============================================================
// LaundryPro - Konfigurasi Database & Aplikasi
// Sesuaikan dengan hosting Anda
// ============================================================

define('DB_HOST', 'localhost');
define('DB_NAME', 'laundrypro');
define('DB_USER', 'root');       // ganti sesuai hosting
define('DB_PASS', '');           // ganti sesuai hosting
define('DB_CHARSET', 'utf8mb4');

define('APP_NAME', 'LaundryPro');
define('APP_URL', 'http://localhost/laundrypro'); // ganti ke URL hosting Anda
define('APP_VERSION', '1.0.0');

// Timezone
date_default_timezone_set('Asia/Jakarta');

// Session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ============================================================
// Koneksi PDO
// ============================================================
function getDB(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            http_response_code(500);
            die(json_encode(['success' => false, 'message' => 'Koneksi database gagal: ' . $e->getMessage()]));
        }
    }
    return $pdo;
}

// ============================================================
// Auth Helpers
// ============================================================
function isLoggedIn(): bool {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function requireLogin(): void {
    if (!isLoggedIn()) {
        header('Location: ' . APP_URL . '/index.php');
        exit;
    }
}

function requireRole(array $roles): void {
    requireLogin();
    if (!in_array($_SESSION['user_role'], $roles)) {
        http_response_code(403);
        die(json_encode(['success' => false, 'message' => 'Akses ditolak']));
    }
}

function currentUser(): array {
    return [
        'id'    => $_SESSION['user_id'] ?? null,
        'nama'  => $_SESSION['user_nama'] ?? '',
        'role'  => $_SESSION['user_role'] ?? '',
        'divisi'=> $_SESSION['user_divisi'] ?? '',
    ];
}

// ============================================================
// Response Helpers
// ============================================================
function jsonResponse(bool $success, string $message = '', $data = null): void {
    header('Content-Type: application/json');
    echo json_encode([
        'success' => $success,
        'message' => $message,
        'data'    => $data,
    ]);
    exit;
}

function formatRupiah(float $amount): string {
    return 'Rp ' . number_format($amount, 0, ',', '.');
}

function generateKodeTrx(): string {
    $db = getDB();
    $stmt = $db->query("SELECT MAX(CAST(SUBSTRING(kode, 5) AS UNSIGNED)) as last_num FROM transaksi");
    $row = $stmt->fetch();
    $nextNum = ($row['last_num'] ?? 0) + 1;
    return 'TRX-' . str_pad($nextNum, 3, '0', STR_PAD_LEFT);
}

function logActivity(string $action, string $detail = ''): void {
    try {
        $db = getDB();
        $userId = $_SESSION['user_id'] ?? null;
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        $stmt = $db->prepare("INSERT INTO activity_log (user_id, action, detail, ip_address) VALUES (?, ?, ?, ?)");
        $stmt->execute([$userId, $action, $detail, $ip]);
    } catch (Exception $e) {
        // silent fail untuk log
    }
}
