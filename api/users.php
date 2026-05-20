<?php
require_once '../includes/config.php';
requireLogin();
header('Content-Type: application/json');
$db = getDB();
$user = currentUser();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    requireRole(['admin']);
    $id = $_GET['id'] ?? null;
    if ($id) {
        $stmt = $db->prepare("SELECT id,nama,username,role,divisi,telepon,gaji_pokok,status,created_at FROM users WHERE id=?");
        $stmt->execute([$id]);
        jsonResponse(true, '', $stmt->fetch());
    }
    jsonResponse(false, 'ID diperlukan');
}

$input = json_decode(file_get_contents('php://input'), true);
$action = $input['action'] ?? 'create';

// Self update (karyawan update profil sendiri)
if ($action === 'update_self') {
    $data = [];
    if (!empty($input['nama'])) $data[] = "nama=".":nama";
    $params = ['id' => $user['id']];
    $setParts = [];
    if (!empty($input['nama'])) { $setParts[] = "nama=:nama"; $params['nama'] = trim($input['nama']); }
    if (!empty($input['telepon'])) { $setParts[] = "telepon=:telepon"; $params['telepon'] = trim($input['telepon']); }
    if (!empty($input['password'])) { $setParts[] = "password=:password"; $params['password'] = password_hash($input['password'], PASSWORD_BCRYPT); }
    if (empty($setParts)) jsonResponse(false, 'Tidak ada data yang diubah');
    $stmt = $db->prepare("UPDATE users SET ".implode(',',$setParts)." WHERE id=:id");
    $stmt->execute($params);
    jsonResponse(true, 'Data akun diperbarui');
}

requireRole(['admin']);

if ($action === 'delete') {
    if ($input['id'] == $user['id']) jsonResponse(false, 'Tidak bisa hapus akun sendiri');
    $stmt = $db->prepare("DELETE FROM users WHERE id=?");
    $stmt->execute([$input['id']]);
    jsonResponse(true, 'User dihapus');
}

if ($action === 'update') {
    $setParts = ["nama=:nama", "telepon=:telepon", "status=:status"];
    $params = ['nama'=>trim($input['nama']??''), 'telepon'=>trim($input['telepon']??''), 'status'=>$input['status']??'aktif', 'id'=>$input['id']];
    if (!empty($input['password'])) {
        $setParts[] = "password=:password";
        $params['password'] = password_hash($input['password'], PASSWORD_BCRYPT);
    }
    $stmt = $db->prepare("UPDATE users SET ".implode(',',$setParts)." WHERE id=:id");
    $stmt->execute($params);
    jsonResponse(true, 'User diperbarui');
}

// Create
$nama = trim($input['nama'] ?? '');
$username = trim($input['username'] ?? '');
$password = $input['password'] ?? '';
$role = $input['role'] ?? 'karyawan';
$telepon = trim($input['telepon'] ?? '');
$divisi = trim($input['divisi'] ?? '');
$gajiPokok = (float)($input['gaji_pokok'] ?? 0);

if (empty($nama) || empty($username) || empty($password)) jsonResponse(false, 'Nama, username, dan password wajib diisi');
if (!in_array($role, ['admin','kasir','karyawan'])) jsonResponse(false, 'Role tidak valid');
if (strlen($password) < 6) jsonResponse(false, 'Password minimal 6 karakter');

// Cek username duplikat
$chk = $db->prepare("SELECT id FROM users WHERE username=?");
$chk->execute([$username]);
if ($chk->fetch()) jsonResponse(false, 'Username sudah digunakan');

$hash = password_hash($password, PASSWORD_BCRYPT);
$stmt = $db->prepare("INSERT INTO users (nama,username,password,role,divisi,telepon,gaji_pokok) VALUES (?,?,?,?,?,?,?)");
$stmt->execute([$nama, $username, $hash, $role, $divisi, $telepon, $gajiPokok]);
logActivity('create_user', "User baru: $username ($role)");
jsonResponse(true, 'User berhasil ditambahkan', ['id' => $db->lastInsertId()]);
