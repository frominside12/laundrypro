<?php
require_once '../includes/config.php';
requireLogin();
requireRole(['admin']);
header('Content-Type: application/json');
$db = getDB();
$user = currentUser();
$input = json_decode(file_get_contents('php://input'), true);
$action = $input['action'] ?? 'create';

if ($action === 'delete') {
    $stmt = $db->prepare("DELETE FROM pengeluaran WHERE id=?");
    $stmt->execute([$input['id']]);
    jsonResponse(true, 'Pengeluaran dihapus');
}

$nama   = trim($input['nama'] ?? '');
$jumlah = (float)($input['jumlah'] ?? 0);
$tgl    = $input['tgl'] ?? date('Y-m-d');
if (empty($nama)) jsonResponse(false, 'Nama pengeluaran wajib diisi');
if ($jumlah <= 0) jsonResponse(false, 'Jumlah harus lebih dari 0');

$stmt = $db->prepare("INSERT INTO pengeluaran (nama,jumlah,kategori,tgl,created_by) VALUES (?,?,?,?,?)");
$stmt->execute([$nama, $jumlah, trim($input['kategori']??''), $tgl, $user['id']]);
jsonResponse(true, 'Pengeluaran ditambahkan');
