<?php
// api/layanan.php
require_once '../includes/config.php';
requireLogin();
requireRole(['admin']);
header('Content-Type: application/json');
$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $id = $_GET['id'] ?? null;
    if ($id) {
        $stmt = $db->prepare("SELECT * FROM layanan WHERE id=?");
        $stmt->execute([$id]);
        jsonResponse(true, '', $stmt->fetch());
    }
    jsonResponse(false, 'ID diperlukan');
}

$input = json_decode(file_get_contents('php://input'), true);
$action = $input['action'] ?? 'save';

if ($action === 'delete') {
    $stmt = $db->prepare("DELETE FROM layanan WHERE id=?");
    $stmt->execute([$input['id']]);
    jsonResponse(true, 'Layanan dihapus');
}

// Save (create or update)
$fields = ['nama','jenis','harga','satuan','estimasi','deskripsi','status'];
$data = [];
foreach ($fields as $f) $data[$f] = trim($input[$f] ?? '');

if (empty($data['nama'])) jsonResponse(false, 'Nama layanan wajib diisi');
if (!in_array($data['jenis'], ['Kiloan','Satuan','Tambahan'])) jsonResponse(false, 'Jenis tidak valid');
if (!is_numeric($data['harga']) || $data['harga'] <= 0) jsonResponse(false, 'Harga tidak valid');

if (!empty($input['id'])) {
    $stmt = $db->prepare("UPDATE layanan SET nama=?,jenis=?,harga=?,satuan=?,estimasi=?,deskripsi=?,status=? WHERE id=?");
    $stmt->execute([...$data, $input['id']]);
    jsonResponse(true, 'Layanan diperbarui');
} else {
    $stmt = $db->prepare("INSERT INTO layanan (nama,jenis,harga,satuan,estimasi,deskripsi,status) VALUES (?,?,?,?,?,?,?)");
    $stmt->execute(array_values($data));
    jsonResponse(true, 'Layanan ditambahkan', ['id' => $db->lastInsertId()]);
}
