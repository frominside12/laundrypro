<?php
require_once '../includes/config.php';
requireLogin();
header('Content-Type: application/json');

$db = getDB();
$user = currentUser();

// GET: detail transaksi
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $id = $_GET['id'] ?? null;
    if (!$id) { jsonResponse(false, 'ID tidak valid'); }
    $stmt = $db->prepare("SELECT t.*, p.nama as nama_pelanggan, l.nama as nama_layanan FROM transaksi t JOIN pelanggan p ON t.pelanggan_id=p.id JOIN layanan l ON t.layanan_id=l.id WHERE t.id=?");
    $stmt->execute([$id]);
    $trx = $stmt->fetch();
    if (!$trx) jsonResponse(false, 'Transaksi tidak ditemukan');
    jsonResponse(true, '', $trx);
}

// POST
$input = json_decode(file_get_contents('php://input'), true);
$action = $input['action'] ?? 'create';

if ($action === 'update_status') {
    $id = $input['id'] ?? null;
    $fromStatus = $input['from_status'] ?? '';
    $nextStatus = $input['next_status'] ?? null; // eksplisit dari kelola-laundry

    if (!$nextStatus) {
        // Fallback: hitung otomatis
        $order = ['proses','dicuci','dikeringkan','disetrika','selesai'];
        $idx = array_search($fromStatus, $order);
        if ($idx === false || $idx >= count($order)-1) jsonResponse(false, 'Status tidak valid');
        $nextStatus = $order[$idx+1];
    }

    $validStatus = ['proses','dicuci','dikeringkan','disetrika','selesai'];
    if (!in_array($nextStatus, $validStatus)) jsonResponse(false, 'Next status tidak valid');

    $stmt = $db->prepare("UPDATE transaksi SET status=?, updated_at=NOW() WHERE id=? AND status=?");
    $stmt->execute([$nextStatus, $id, $fromStatus]);
    if ($stmt->rowCount() === 0) jsonResponse(false, 'Transaksi tidak ditemukan atau status sudah berubah');
    logActivity('update_status', "Transaksi #$id: $fromStatus → $nextStatus");
    jsonResponse(true, 'Status diperbarui');
}

// CREATE transaksi baru
requireRole(['kasir', 'admin']);

$pelangganId = $input['pelanggan_id'] ?? null;

// Buat pelanggan baru jika diperlukan
if (!$pelangganId && !empty($input['nama_baru'])) {
    $stmt = $db->prepare("INSERT INTO pelanggan (nama, telepon) VALUES (?,?)");
    $stmt->execute([trim($input['nama_baru']), trim($input['telp_baru'] ?? '')]);
    $pelangganId = $db->lastInsertId();
}

if (!$pelangganId) jsonResponse(false, 'Pelanggan tidak valid');

$layananId = $input['layanan_id'] ?? null;
if (!$layananId) jsonResponse(false, 'Layanan tidak dipilih');

// Ambil data layanan
$layanan = $db->prepare("SELECT * FROM layanan WHERE id=?");
$layanan->execute([$layananId]);
$lay = $layanan->fetch();
if (!$lay) jsonResponse(false, 'Layanan tidak ditemukan');

$berat  = !empty($input['berat']) ? (float)$input['berat'] : null;
$jumlah = (int)($input['jumlah'] ?? 1);
$hargaSatuan = (float)$lay['harga'];

$subtotal = $lay['jenis'] === 'Kiloan' ? $berat * $hargaSatuan : $jumlah * $hargaSatuan;

// Tambahan
$tambahan = $input['tambahan'] ?? [];
$tambahanTotal = 0;
foreach ($tambahan as $t) {
    $tambahanTotal += (float)($t['harga'] ?? 0);
}
$total = $subtotal + $tambahanTotal;

$kode = generateKodeTrx();
$tglMasuk = date('Y-m-d');
$tglSelesai = null;
if ($lay['estimasi'] && preg_match('/(\d+)/', $lay['estimasi'], $m)) {
    $tglSelesai = date('Y-m-d', strtotime("+{$m[1]} days"));
}

try {
    $stmt = $db->prepare("INSERT INTO transaksi (kode, pelanggan_id, kasir_id, layanan_id, berat, jumlah, harga_satuan, subtotal, tambahan, total, catatan, tgl_masuk, tgl_selesai) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)");
    $stmt->execute([
        $kode, $pelangganId, $user['id'], $layananId,
        $berat, $jumlah, $hargaSatuan, $subtotal,
        json_encode($tambahan), $total,
        trim($input['catatan'] ?? ''), $tglMasuk, $tglSelesai
    ]);
    $newId = $db->lastInsertId();
    logActivity('create_transaksi', "Transaksi baru: $kode");

    // Ambil nama pelanggan untuk struk
    $pelStmt = $db->prepare("SELECT nama FROM pelanggan WHERE id=?");
    $pelStmt->execute([$pelangganId]);
    $pelData = $pelStmt->fetch();

    jsonResponse(true, 'Transaksi berhasil disimpan', [
        'kode'           => $kode,
        'id'             => $newId,
        'nama_pelanggan' => $pelData['nama'] ?? '',
        'nama_layanan'   => $lay['nama'],
        'subtotal'       => $subtotal,
        'total'          => $total,
        'tgl_selesai'    => $tglSelesai ? date('d M Y', strtotime($tglSelesai)) : '-',
        'tambahan_list'  => $tambahan,
        'metode_bayar'   => $input['metode_bayar'] ?? 'tunai',
    ]);
} catch (PDOException $e) {
    jsonResponse(false, 'Gagal menyimpan: ' . $e->getMessage());
}
