<?php
require_once '../includes/config.php';
requireLogin();
header('Content-Type: application/json');
$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $id = $_GET['id'] ?? null;
    if ($id) {
        $stmt = $db->prepare("SELECT p.*, COUNT(t.id) as jml_trx, COALESCE(SUM(t.total),0) as total_belanja FROM pelanggan p LEFT JOIN transaksi t ON p.id=t.pelanggan_id WHERE p.id=? GROUP BY p.id");
        $stmt->execute([$id]);
        $data = $stmt->fetch();
        if ($data) {
            $trxStmt = $db->prepare("SELECT t.kode, l.nama as nama_layanan, t.total, t.status FROM transaksi t JOIN layanan l ON t.layanan_id=l.id WHERE t.pelanggan_id=? ORDER BY t.created_at DESC LIMIT 10");
            $trxStmt->execute([$id]);
            $data['transaksi'] = $trxStmt->fetchAll();
        }
        jsonResponse(true, '', $data);
    }
    jsonResponse(false, 'ID diperlukan');
}

$input = json_decode(file_get_contents('php://input'), true);
$action = $input['action'] ?? 'create';

if ($action === 'delete') {
    $stmt = $db->prepare("DELETE FROM pelanggan WHERE id=?");
    $stmt->execute([$input['id']]);
    jsonResponse(true, 'Pelanggan dihapus');
}

$nama = trim($input['nama'] ?? '');
if (empty($nama)) jsonResponse(false, 'Nama pelanggan wajib diisi');

if (!empty($input['id'])) {
    $stmt = $db->prepare("UPDATE pelanggan SET nama=?,telepon=?,alamat=? WHERE id=?");
    $stmt->execute([$nama, trim($input['telepon']??''), trim($input['alamat']??''), $input['id']]);
    jsonResponse(true, 'Pelanggan diperbarui');
} else {
    $stmt = $db->prepare("INSERT INTO pelanggan (nama,telepon,alamat) VALUES (?,?,?)");
    $stmt->execute([$nama, trim($input['telepon']??''), trim($input['alamat']??'')]);
    jsonResponse(true, 'Pelanggan ditambahkan', ['id' => $db->lastInsertId()]);
}
