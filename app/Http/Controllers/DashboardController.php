<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function index()
    {
        // =========================================
        // 1. STATISTIK DASHBOARD
        // =========================================

        // Total jenis barang
        $totalBarang = DB::selectOne("
            SELECT COUNT(*) AS total
            FROM v_barang
        ");

        // Mengambil saldo stok terakhir setiap barang.
        // Tidak menjumlahkan seluruh riwayat kartu stok.
        $totalStok = DB::selectOne("
            SELECT COALESCE(SUM(COALESCE(ks.stock, 0)), 0) AS total
            FROM v_barang b
            LEFT JOIN (
                SELECT k1.idbarang, k1.stock
                FROM v_kartu_stok k1
                INNER JOIN (
                    SELECT idbarang, MAX(idkartu_stok) AS id_terakhir
                    FROM v_kartu_stok
                    GROUP BY idbarang
                ) k2 ON k1.idkartu_stok = k2.id_terakhir
            ) ks ON b.idbarang = ks.idbarang
        ");

        // Total transaksi penjualan
        $totalPenjualan = DB::selectOne("
            SELECT COUNT(*) AS total
            FROM v_penjualan
        ");

        // Total transaksi pengadaan
        $totalPengadaan = DB::selectOne("
            SELECT COUNT(*) AS total
            FROM v_pengadaan
        ");

        // =========================================
        // 2. GRAFIK TREN PENJUALAN
        // =========================================

        $salesTrend = DB::select("
            SELECT
                DATE_FORMAT(created_at, '%b %Y') AS label,
                SUM(total_nilai) AS total
            FROM v_penjualan
            WHERE created_at >= DATE_FORMAT(
                DATE_SUB(CURDATE(), INTERVAL 5 MONTH),
                '%Y-%m-01'
            )
            GROUP BY
                DATE_FORMAT(created_at, '%Y-%m-01'),
                DATE_FORMAT(created_at, '%b %Y')
            ORDER BY
                DATE_FORMAT(created_at, '%Y-%m-01') ASC
        ");

        // =========================================
        // 3. AKTIVITAS TRANSAKSI TERBARU
        // =========================================

        $recentActivities = DB::select("
            SELECT *
            FROM (
                SELECT
                    'Pengadaan' AS nama_transaksi,
                    CAST(idpengadaan AS CHAR) AS nomor,
                    `timestamp` AS tanggal,
                    total_nilai AS total,
                    'Pengadaan' AS jenis
                FROM v_pengadaan

                UNION ALL

                SELECT
                    'Penerimaan' AS nama_transaksi,
                    CAST(idpenerimaan AS CHAR) AS nomor,
                    created_at AS tanggal,
                    NULL AS total,
                    'Penerimaan' AS jenis
                FROM v_penerimaan

                UNION ALL

                SELECT
                    'Penjualan' AS nama_transaksi,
                    CAST(idpenjualan AS CHAR) AS nomor,
                    created_at AS tanggal,
                    total_nilai AS total,
                    'Penjualan' AS jenis
                FROM v_penjualan

                UNION ALL

                SELECT
                    'Retur Vendor' AS nama_transaksi,
                    CAST(idretur AS CHAR) AS nomor,
                    created_at AS tanggal,
                    NULL AS total,
                    'Retur' AS jenis
                FROM v_retur
            ) AS aktivitas
            ORDER BY tanggal DESC
            LIMIT 8
        ");

        // =========================================
        // 4. PERINGATAN STOK RENDAH
        // =========================================

        // Batas stok rendah sementara: 5 unit.
        $lowStockItems = DB::select("
            SELECT
                b.idbarang AS kode_barang,
                b.nama AS nama_barang,
                COALESCE(ks.stock, 0) AS stock
            FROM v_barang b
            LEFT JOIN (
                SELECT k1.idbarang, k1.stock
                FROM v_kartu_stok k1
                INNER JOIN (
                    SELECT idbarang, MAX(idkartu_stok) AS id_terakhir
                    FROM v_kartu_stok
                    GROUP BY idbarang
                ) k2 ON k1.idkartu_stok = k2.id_terakhir
            ) ks ON b.idbarang = ks.idbarang
            WHERE COALESCE(ks.stock, 0) <= 5
            ORDER BY stock ASC
            LIMIT 5
        ");

        // =========================================
        // 5. KIRIM DATA KE HALAMAN SVELTE
        // =========================================

        return Inertia::render('Dashboard', [
            'stats' => [
                'totalBarang' => (int) $totalBarang->total,
                'totalStok' => (int) $totalStok->total,
                'totalPenjualan' => (int) $totalPenjualan->total,
                'totalPengadaan' => (int) $totalPengadaan->total,
            ],

            'salesTrend' => $salesTrend,

            'recentActivities' => $recentActivities,

            'lowStockItems' => $lowStockItems,
        ]);
    }
}