<?php
/**
 * LaundryPro - Python Analysis Bridge
 * Memanggil script Python untuk analisis data
 */
require_once '../includes/config.php';
requireLogin();
header('Content-Type: application/json');

$type  = $_GET['type'] ?? 'dashboard';
$bulan = $_GET['bulan'] ?? date('n');
$tahun = $_GET['tahun'] ?? date('Y');

// Konfigurasi DB untuk dikirim ke Python
$dbConfig = json_encode([
    'host'     => DB_HOST,
    'user'     => DB_USER,
    'password' => DB_PASS,
    'db'       => DB_NAME,
]);

// Path ke script Python
$scriptPath = escapeshellarg(realpath(__DIR__ . '/../python/analyze.py'));

// Build command
$cmd = sprintf(
    'python3 %s --type %s --db-config %s --bulan %d --tahun %d --format json 2>&1',
    $scriptPath,
    escapeshellarg($type),
    escapeshellarg($dbConfig),
    (int)$bulan,
    (int)$tahun
);

// Jalankan Python
$output = shell_exec($cmd);

if ($output === null) {
    // Python tidak tersedia atau error
    $fallback = generateFallbackAnalysis($type, (int)$bulan, (int)$tahun);
    echo json_encode($fallback);
    exit;
}

$result = json_decode($output, true);
if (!$result) {
    // Fallback jika output bukan JSON valid
    $fallback = generateFallbackAnalysis($type, (int)$bulan, (int)$tahun);
    echo json_encode($fallback);
    exit;
}

echo json_encode($result);

// ============================================================
// Fallback: Analisis dari PHP jika Python tidak tersedia
// ============================================================
function generateFallbackAnalysis(string $type, int $bulan, int $tahun): array {
    try {
        $db = getDB();
        $insights = [];
        $recs = [];

        if ($type === 'dashboard') {
            $rev = $db->query("SELECT COALESCE(SUM(total),0) as total, COUNT(*) as jml FROM transaksi WHERE MONTH(tgl_masuk)=MONTH(CURDATE()) AND YEAR(tgl_masuk)=YEAR(CURDATE())")->fetch();
            $late = $db->query("SELECT COUNT(*) as c FROM transaksi WHERE status!='selesai' AND DATEDIFF(CURDATE(),tgl_masuk)>3")->fetch();
            $top  = $db->query("SELECT l.nama, COUNT(*) as c FROM transaksi t JOIN layanan l ON t.layanan_id=l.id GROUP BY t.layanan_id ORDER BY c DESC LIMIT 1")->fetch();

            $insights[] = "💰 Pendapatan bulan ini: <strong>Rp " . number_format($rev['total'],0,',','.') . "</strong> dari {$rev['jml']} transaksi.";
            if ($top) $insights[] = "🏆 Layanan terlaris: <strong>{$top['nama']}</strong>.";
            if ((int)$late['c'] > 0) {
                $insights[] = "⚠️ <strong>{$late['c']} transaksi</strong> sudah >3 hari belum selesai.";
                $recs[] = "🔧 Segera proses laundry yang tertunda.";
            }
        } else {
            $rev  = $db->prepare("SELECT COALESCE(SUM(total),0) as total, COUNT(*) as jml FROM transaksi WHERE MONTH(tgl_masuk)=? AND YEAR(tgl_masuk)=?");
            $rev->execute([$bulan, $tahun]);
            $r    = $rev->fetch();
            $peng = $db->prepare("SELECT COALESCE(SUM(jumlah),0) as total FROM pengeluaran WHERE MONTH(tgl)=? AND YEAR(tgl)=?");
            $peng->execute([$bulan, $tahun]);
            $p    = $peng->fetch();
            $laba = (float)$r['total'] - (float)$p['total'];
            $margin = $r['total'] > 0 ? round(($laba/$r['total'])*100, 1) : 0;

            $insights[] = "💰 Pendapatan: <strong>Rp " . number_format($r['total'],0,',','.') . "</strong> dari {$r['jml']} transaksi.";
            $insights[] = "📊 Laba bersih: <strong>Rp " . number_format($laba,0,',','.') . "</strong> (margin {$margin}%).";
            if ($margin < 40) $recs[] = "⚠️ Margin masih rendah. Review pengeluaran untuk efisiensi.";
        }

        $html = '<div>';
        foreach ($insights as $i) $html .= "<div style='padding:6px 0;border-bottom:1px solid #e0f2fe;font-size:13.5px'>$i</div>";
        $html .= '</div>';
        if ($recs) {
            $html .= '<div style="margin-top:12px;padding:12px;background:#fffbeb;border-radius:8px;border-left:3px solid #f59e0b">';
            $html .= '<div style="font-size:12px;font-weight:700;color:#92400e;margin-bottom:8px">REKOMENDASI</div>';
            foreach ($recs as $r) $html .= "<div style='font-size:13px;padding:4px 0;color:#78350f'>$r</div>";
            $html .= '</div>';
        }

        return ['success' => true, 'html' => $html, 'insights' => $insights];
    } catch (Exception $e) {
        return ['success' => false, 'html' => '<div style="color:#6b7280">📊 Analisis PHP tersedia. Python tidak aktif.</div>'];
    }
}
