<?php
require_once '../includes/config.php';
requireLogin();
requireRole(['admin']);
header('Content-Type: application/json');
$db = getDB();

// GET: summary untuk chart
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $bulan = (int)($_GET['bulan'] ?? date('n'));
    $tahun = (int)($_GET['tahun'] ?? date('Y'));
    $stmt = $db->prepare("
        SELECT COALESCE(SUM(pg.total), SUM(u.gaji_pokok), 0) as total, COUNT(u.id) as jml
        FROM users u
        LEFT JOIN penggajian pg ON u.id=pg.user_id AND pg.periode_bulan=? AND pg.periode_tahun=?
        WHERE u.role='karyawan' AND u.status='aktif'
    ");
    $stmt->execute([$bulan, $tahun]);
    $row = $stmt->fetch();
    jsonResponse(true, '', ['total' => (float)($row['total'] ?? 0), 'jml' => (int)($row['jml'] ?? 0)]);
}

$input = json_decode(file_get_contents('php://input'), true);
$action = $input['action'] ?? 'save';

// Batalkan pembayaran
if ($action === 'batal_bayar') {
    $gajiId = (int)($input['gaji_id'] ?? 0);
    if (!$gajiId) jsonResponse(false, 'ID gaji tidak valid');
    $stmt = $db->prepare("UPDATE penggajian SET status='draft', tgl_bayar=NULL WHERE id=?");
    $stmt->execute([$gajiId]);
    logActivity('batal_bayar_gaji', "Gaji ID #$gajiId dibatalkan ke draft");
    jsonResponse(true, 'Status pembayaran dibatalkan');
}

// Simpan / Update gaji
$userId    = (int)($input['user_id']   ?? 0);
$gajiId    = !empty($input['gaji_id']) ? (int)$input['gaji_id'] : null;
$bulan     = (int)($input['bulan']     ?? date('n'));
$tahun     = (int)($input['tahun']     ?? date('Y'));
$gajiPokok = (float)($input['gaji_pokok'] ?? 0);
$lembur    = (float)($input['lembur']     ?? 0);
$bonus     = (float)($input['bonus']      ?? 0);
$potongan  = (float)($input['potongan']   ?? 0);
$status    = in_array($input['status'] ?? '', ['draft','dibayar']) ? $input['status'] : 'draft';
$keterangan= trim($input['keterangan'] ?? '');
$tglBayar  = !empty($input['tgl_bayar']) ? $input['tgl_bayar'] : ($status === 'dibayar' ? date('Y-m-d') : null);
$total     = $gajiPokok + $lembur + $bonus - $potongan;

if (!$userId) jsonResponse(false, 'User tidak valid');

if ($gajiId) {
    $stmt = $db->prepare("UPDATE penggajian SET gaji_pokok=?,lembur=?,bonus=?,potongan=?,total=?,status=?,keterangan=?,tgl_bayar=? WHERE id=?");
    $stmt->execute([$gajiPokok,$lembur,$bonus,$potongan,$total,$status,$keterangan,$tglBayar,$gajiId]);
    logActivity('update_gaji', "Gaji user #$userId periode $bulan/$tahun diperbarui");
    jsonResponse(true, 'Data gaji diperbarui');
} else {
    // Cek apakah sudah ada untuk periode ini
    $chk = $db->prepare("SELECT id FROM penggajian WHERE user_id=? AND periode_bulan=? AND periode_tahun=?");
    $chk->execute([$userId, $bulan, $tahun]);
    $existing = $chk->fetch();
    if ($existing) {
        $stmt = $db->prepare("UPDATE penggajian SET gaji_pokok=?,lembur=?,bonus=?,potongan=?,total=?,status=?,keterangan=?,tgl_bayar=? WHERE id=?");
        $stmt->execute([$gajiPokok,$lembur,$bonus,$potongan,$total,$status,$keterangan,$tglBayar,$existing['id']]);
        jsonResponse(true, 'Data gaji diperbarui', ['id' => $existing['id']]);
    } else {
        $stmt = $db->prepare("INSERT INTO penggajian (user_id,periode_bulan,periode_tahun,gaji_pokok,lembur,bonus,potongan,total,status,keterangan,tgl_bayar) VALUES (?,?,?,?,?,?,?,?,?,?,?)");
        $stmt->execute([$userId,$bulan,$tahun,$gajiPokok,$lembur,$bonus,$potongan,$total,$status,$keterangan,$tglBayar]);
        logActivity('create_gaji', "Gaji user #$userId periode $bulan/$tahun dibuat");
        jsonResponse(true, 'Data gaji disimpan', ['id' => $db->lastInsertId()]);
    }
}
