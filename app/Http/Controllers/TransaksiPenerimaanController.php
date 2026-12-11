<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class TransaksiPenerimaanController extends Controller
{
    public function index()
    {
        $penerimaans = DB::select("SELECT * FROM v_penerimaan ORDER BY idpenerimaan DESC");
        $detailPenerimaans = DB::select("SELECT * FROM v_detail_penerimaan ORDER BY iddetail_penerimaan ASC");
        $pengadaans = DB::select("
            SELECT
                p.idpengadaan, p.timestamp, p.user_iduser, u.username, p.status,
                p.vendor_idvendor, v.nama_vendor, v.badan_hukum,
                p.subtotal_nilai, p.ppn, p.total_nilai,
                COALESCE(ordered.qty_dipesan, 0) AS qty_dipesan,
                COALESCE(received.qty_diterima, 0) AS qty_diterima,
                CASE
                    WHEN COALESCE(received.qty_diterima, 0) = 0 THEN 'Menunggu Penerimaan'
                    WHEN COALESCE(received.qty_diterima, 0) < COALESCE(ordered.qty_dipesan, 0) THEN 'Diterima Sebagian'
                    ELSE 'Selesai Diterima'
                END AS status_penerimaan
            FROM pengadaan p
            JOIN user u ON u.iduser = p.user_iduser
            JOIN vendor v ON v.idvendor = p.vendor_idvendor
            LEFT JOIN (
                SELECT idpengadaan, SUM(jumlah) AS qty_dipesan
                FROM detail_pengadaan GROUP BY idpengadaan
            ) ordered ON ordered.idpengadaan = p.idpengadaan
            LEFT JOIN (
                SELECT pr.idpengadaan, SUM(dpr.jumlah_terima) AS qty_diterima
                FROM penerimaan pr
                JOIN detail_penerimaan dpr ON dpr.idpenerimaan = pr.idpenerimaan
                GROUP BY pr.idpengadaan
            ) received ON received.idpengadaan = p.idpengadaan
            ORDER BY p.idpengadaan DESC
        ");
        $detailPengadaans = DB::select("
            SELECT
                dp.iddetail_pengadaan, dp.harga_satuan, dp.jumlah, dp.sub_total,
                dp.idbarang, b.nama AS nama_barang, b.idsatuan, s.nama_satuan,
                dp.idpengadaan, p.timestamp AS tanggal_pengadaan,
                p.status AS status_pengadaan, p.vendor_idvendor, v.nama_vendor,
                COALESCE(received.qty_diterima, 0) AS qty_diterima
            FROM detail_pengadaan dp
            JOIN barang b ON b.idbarang = dp.idbarang
            JOIN satuan s ON s.idsatuan = b.idsatuan
            JOIN pengadaan p ON p.idpengadaan = dp.idpengadaan
            JOIN vendor v ON v.idvendor = p.vendor_idvendor
            LEFT JOIN (
                SELECT pr.idpengadaan, dpr.barang_idbarang, SUM(dpr.jumlah_terima) AS qty_diterima
                FROM penerimaan pr
                JOIN detail_penerimaan dpr ON dpr.idpenerimaan = pr.idpenerimaan
                GROUP BY pr.idpengadaan, dpr.barang_idbarang
            ) received
                ON received.idpengadaan = dp.idpengadaan
                AND received.barang_idbarang = dp.idbarang
            ORDER BY dp.iddetail_pengadaan ASC
        ");
        $users = DB::select("SELECT iduser, username, idrole, nama_role FROM v_user ORDER BY username ASC");

        return Inertia::render('transaksi/Penerimaan', [
            'penerimaans' => $penerimaans,
            'detailPenerimaans' => $detailPenerimaans,
            'pengadaans' => $pengadaans,
            'detailPengadaans' => $detailPengadaans,
            'users' => $users,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'idpengadaan' => ['required', 'integer'],
            'iduser' => ['required', 'integer'],
            'status' => ['nullable', 'string', 'max:1'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.iddetail_pengadaan' => ['required', 'integer'],
            'items.*.idbarang' => ['required', 'integer'],
            'items.*.qty' => ['required', 'integer', 'min:1'],
            'items.*.harga_satuan' => ['required', 'numeric', 'min:0'],
        ]);

        // Validasi otoritatif di aplikasi: qty tidak boleh melebihi sisa pesanan
        foreach ($data['items'] as $item) {
            // Ambil jumlah diterima langsung dari tabel transaksi, bukan dari
            // v_detail_pengadaan, sehingga tetap aman pada database dengan view lama.
            $row = DB::selectOne("
                SELECT
                    dp.jumlah,
                    COALESCE(received.qty_diterima, 0) AS qty_diterima
                FROM detail_pengadaan dp
                LEFT JOIN (
                    SELECT
                        pr.idpengadaan,
                        dpr.barang_idbarang,
                        SUM(dpr.jumlah_terima) AS qty_diterima
                    FROM penerimaan pr
                    JOIN detail_penerimaan dpr ON dpr.idpenerimaan = pr.idpenerimaan
                    GROUP BY pr.idpengadaan, dpr.barang_idbarang
                ) received
                    ON received.idpengadaan = dp.idpengadaan
                    AND received.barang_idbarang = dp.idbarang
                WHERE dp.iddetail_pengadaan = ?
            ", [(int) $item['iddetail_pengadaan']]);

            if (!$row) {
                return back()->withErrors(['items' => 'Detail pengadaan tidak ditemukan.']);
            }

            $sisa = max(0, (int) $row->jumlah - (int) $row->qty_diterima);
            if ((int) $item['qty'] > $sisa) {
                return back()->withErrors(['items' => "Qty terima melebihi sisa pesanan ({$sisa})."]);
            }
        }

        $status = $data['status'] ?? '1';

        DB::transaction(function () use ($data, $status) {
            // Urutan parameter SP: (p_idpengadaan, p_iduser, p_status, @p_idpenerimaan)
            DB::statement("CALL sp_tambah_penerimaan(?, ?, ?, @p_idpenerimaan)", [
                (int) $data['idpengadaan'],
                (int) $data['iduser'],
                (string) $status,
            ]);

            $inserted = DB::selectOne("SELECT @p_idpenerimaan AS idpenerimaan");
            $idpenerimaan = (int) ($inserted->idpenerimaan ?? 0);

            if ($idpenerimaan <= 0) {
                throw new \RuntimeException('Gagal mendapatkan ID penerimaan baru dari stored procedure.');
            }

            foreach ($data['items'] as $item) {
                // Urutan parameter SP: (p_idpenerimaan, p_barang_idbarang, p_jumlah_terima, p_harga_satuan_terima)
                DB::statement("CALL sp_tambah_detail_penerimaan(?, ?, ?, ?)", [
                    $idpenerimaan,
                    (int) $item['idbarang'],
                    (int) $item['qty'],
                    (int) round((float) $item['harga_satuan']),
                ]);
            }
        });

        return redirect()->back();
    }
}