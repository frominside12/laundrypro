#!/usr/bin/env python3
"""
LaundryPro - Python Analytics Engine
Dipanggil dari PHP via shell_exec atau API endpoint
Usage: python3 analyze.py --type dashboard --db-config '{"host":"...","db":"..."}'
"""

import sys
import json
import argparse
from datetime import datetime, timedelta
from collections import defaultdict

# ============================================================
# Koneksi Database
# ============================================================
def get_connection(config: dict):
    """Buat koneksi MySQL menggunakan PyMySQL atau mysql-connector"""
    try:
        import pymysql
        conn = pymysql.connect(
            host=config.get('host', 'localhost'),
            user=config.get('user', 'root'),
            password=config.get('password', ''),
            database=config.get('db', 'laundrypro'),
            charset='utf8mb4',
            cursorclass=pymysql.cursors.DictCursor,
        )
        return conn
    except ImportError:
        try:
            import mysql.connector
            conn = mysql.connector.connect(
                host=config.get('host', 'localhost'),
                user=config.get('user', 'root'),
                password=config.get('password', ''),
                database=config.get('db', 'laundrypro'),
            )
            return conn
        except ImportError:
            raise RuntimeError("Install PyMySQL: pip install pymysql")


# ============================================================
# Dashboard Analytics
# ============================================================
def analyze_dashboard(conn) -> dict:
    with conn.cursor() as cur:
        # Revenue trend 6 bulan terakhir
        cur.execute("""
            SELECT DATE_FORMAT(tgl_masuk, '%Y-%m') as bulan,
                   COUNT(*) as jml_trx,
                   COALESCE(SUM(total), 0) as pendapatan
            FROM transaksi
            WHERE tgl_masuk >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
            GROUP BY DATE_FORMAT(tgl_masuk, '%Y-%m')
            ORDER BY bulan
        """)
        trend = cur.fetchall()

        # Layanan terpopuler
        cur.execute("""
            SELECT l.nama, COUNT(*) as cnt, SUM(t.total) as revenue
            FROM transaksi t JOIN layanan l ON t.layanan_id = l.id
            GROUP BY t.layanan_id
            ORDER BY cnt DESC LIMIT 5
        """)
        popular = cur.fetchall()

        # Transaksi pending lama (> 3 hari)
        cur.execute("""
            SELECT COUNT(*) as cnt FROM transaksi
            WHERE status != 'selesai'
            AND DATEDIFF(CURDATE(), tgl_masuk) > 3
        """)
        late = cur.fetchone()

        # Pelanggan aktif bulan ini
        cur.execute("""
            SELECT COUNT(DISTINCT pelanggan_id) as cnt FROM transaksi
            WHERE MONTH(tgl_masuk) = MONTH(CURDATE())
            AND YEAR(tgl_masuk) = YEAR(CURDATE())
        """)
        active_cust = cur.fetchone()

    # Analisis trend
    insights = []
    recommendations = []

    if len(trend) >= 2:
        last = float(trend[-1]['pendapatan']) if trend else 0
        prev = float(trend[-2]['pendapatan']) if len(trend) > 1 else 0
        if prev > 0:
            growth = ((last - prev) / prev) * 100
            if growth > 0:
                insights.append(f"📈 Pendapatan bulan ini <strong>naik {growth:.1f}%</strong> dibanding bulan lalu.")
            else:
                insights.append(f"📉 Pendapatan bulan ini <strong>turun {abs(growth):.1f}%</strong> dibanding bulan lalu.")
                recommendations.append("💡 Pertimbangkan promosi atau diskon untuk meningkatkan transaksi.")

    if popular:
        top = popular[0]
        insights.append(f"🏆 Layanan terlaris: <strong>{top['nama']}</strong> dengan {top['cnt']} transaksi.")

    late_count = int(late['cnt']) if late else 0
    if late_count > 0:
        insights.append(f"⚠️ Terdapat <strong>{late_count} transaksi</strong> yang sudah >3 hari belum selesai.")
        recommendations.append("🔧 Segera proses laundry yang tertunda untuk menjaga kepuasan pelanggan.")

    cust_count = int(active_cust['cnt']) if active_cust else 0
    insights.append(f"👥 <strong>{cust_count} pelanggan aktif</strong> bertransaksi bulan ini.")

    if not insights:
        insights.append("📊 Belum cukup data untuk menghasilkan insight.")

    return {
        'insights': insights,
        'recommendations': recommendations,
        'trend': trend,
        'popular': popular,
    }


# ============================================================
# Laporan Keuangan Analytics
# ============================================================
def analyze_laporan(conn, bulan: int, tahun: int) -> dict:
    with conn.cursor() as cur:
        cur.execute("""
            SELECT COALESCE(SUM(total), 0) as pendapatan, COUNT(*) as jml
            FROM transaksi
            WHERE MONTH(tgl_masuk) = %s AND YEAR(tgl_masuk) = %s
        """, (bulan, tahun))
        rev = cur.fetchone()

        cur.execute("""
            SELECT COALESCE(SUM(jumlah), 0) as total
            FROM pengeluaran
            WHERE MONTH(tgl) = %s AND YEAR(tgl) = %s
        """, (bulan, tahun))
        peng = cur.fetchone()

        # Bulan sebelumnya
        prev_bulan = bulan - 1 if bulan > 1 else 12
        prev_tahun = tahun if bulan > 1 else tahun - 1
        cur.execute("""
            SELECT COALESCE(SUM(total), 0) as pendapatan
            FROM transaksi
            WHERE MONTH(tgl_masuk) = %s AND YEAR(tgl_masuk) = %s
        """, (prev_bulan, prev_tahun))
        prev_rev = cur.fetchone()

        # Status transaksi bulan ini
        cur.execute("""
            SELECT status, COUNT(*) as cnt
            FROM transaksi
            WHERE MONTH(tgl_masuk) = %s AND YEAR(tgl_masuk) = %s
            GROUP BY status
        """, (bulan, tahun))
        status_dist = {r['status']: int(r['cnt']) for r in cur.fetchall()}

        # Top pelanggan
        cur.execute("""
            SELECT p.nama, COUNT(t.id) as cnt, SUM(t.total) as total
            FROM transaksi t JOIN pelanggan p ON t.pelanggan_id = p.id
            WHERE MONTH(t.tgl_masuk) = %s AND YEAR(t.tgl_masuk) = %s
            GROUP BY t.pelanggan_id ORDER BY total DESC LIMIT 3
        """, (bulan, tahun))
        top_cust = cur.fetchall()

    pendapatan = float(rev['pendapatan'])
    pengeluaran = float(peng['total'])
    laba = pendapatan - pengeluaran
    prev_pendapatan = float(prev_rev['pendapatan'])
    margin = (laba / pendapatan * 100) if pendapatan > 0 else 0
    growth = ((pendapatan - prev_pendapatan) / prev_pendapatan * 100) if prev_pendapatan > 0 else 0

    insights = []
    recommendations = []

    insights.append(f"💰 Pendapatan bulan ini: <strong>Rp {pendapatan:,.0f}</strong> dari {rev['jml']} transaksi.")

    if growth != 0:
        arrow = "📈" if growth > 0 else "📉"
        insights.append(f"{arrow} Pertumbuhan pendapatan: <strong>{'+'if growth>0 else ''}{growth:.1f}%</strong> vs bulan sebelumnya.")

    insights.append(f"📊 Margin keuntungan: <strong>{margin:.1f}%</strong> (Laba bersih: Rp {laba:,.0f}).")

    selesai = status_dist.get('selesai', 0)
    total_trx = sum(status_dist.values())
    if total_trx > 0:
        rate = selesai / total_trx * 100
        insights.append(f"✅ Tingkat penyelesaian: <strong>{rate:.0f}%</strong> ({selesai}/{total_trx} transaksi).")

    if top_cust:
        tc = top_cust[0]
        insights.append(f"⭐ Pelanggan terbaik: <strong>{tc['nama']}</strong> (Rp {float(tc['total']):,.0f}).")

    if margin < 40:
        recommendations.append("⚠️ Margin masih rendah. Review pengeluaran operasional untuk efisiensi.")
    elif margin > 70:
        recommendations.append("🎉 Margin sangat baik! Pertimbangkan investasi untuk ekspansi layanan.")

    if growth < -10:
        recommendations.append("📢 Pendapatan menurun signifikan. Aktifkan promo untuk menarik pelanggan.")

    return {
        'insights': insights,
        'recommendations': recommendations,
        'pendapatan': pendapatan,
        'pengeluaran': pengeluaran,
        'laba': laba,
        'margin': margin,
        'growth': growth,
    }


# ============================================================
# Format output ke HTML
# ============================================================
def to_html(data: dict) -> str:
    html_parts = []

    if data.get('insights'):
        html_parts.append('<div style="margin-bottom:12px">')
        for ins in data['insights']:
            html_parts.append(f'<div style="padding:6px 0;border-bottom:1px solid #e0f2fe;font-size:13.5px">{ins}</div>')
        html_parts.append('</div>')

    if data.get('recommendations'):
        html_parts.append('<div style="margin-top:12px;padding:12px;background:#fffbeb;border-radius:8px;border-left:3px solid #f59e0b">')
        html_parts.append('<div style="font-size:12px;font-weight:700;color:#92400e;margin-bottom:8px">REKOMENDASI</div>')
        for rec in data['recommendations']:
            html_parts.append(f'<div style="font-size:13px;padding:4px 0;color:#78350f">{rec}</div>')
        html_parts.append('</div>')

    if not html_parts:
        html_parts.append('<div style="color:#6b7280">Tidak ada data yang cukup untuk analisis.</div>')

    return ''.join(html_parts)


# ============================================================
# Main
# ============================================================
def main():
    parser = argparse.ArgumentParser(description='LaundryPro Analytics')
    parser.add_argument('--type', default='dashboard', choices=['dashboard','laporan'])
    parser.add_argument('--db-config', default='{}')
    parser.add_argument('--bulan', type=int, default=None)
    parser.add_argument('--tahun', type=int, default=None)
    parser.add_argument('--format', default='json', choices=['json','html'])
    args = parser.parse_args()

    try:
        config = json.loads(args.db_config)
        conn = get_connection(config)

        if args.type == 'dashboard':
            result = analyze_dashboard(conn)
        else:
            bulan = args.bulan or datetime.now().month
            tahun = args.tahun or datetime.now().year
            result = analyze_laporan(conn, bulan, tahun)

        conn.close()

        if args.format == 'html':
            print(to_html(result))
        else:
            result['html'] = to_html(result)
            print(json.dumps(result, ensure_ascii=False, default=str))

    except Exception as e:
        error = {'success': False, 'error': str(e), 'html': f'<div style="color:#ef4444">⚠️ Error analisis: {str(e)}</div>'}
        print(json.dumps(error))
        sys.exit(1)


if __name__ == '__main__':
    main()
