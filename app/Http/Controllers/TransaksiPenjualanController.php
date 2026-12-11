<?php

namespace App\Http\Controllers;

use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class TransaksiPenjualanController extends Controller
{
    public function index()
    {
        $penjualans = DB::select("SELECT * FROM v_penjualan ORDER BY idpenjualan DESC");
        $detailPenjualans = DB::select("SELECT * FROM v_detail_penjualan ORDER BY iddetail_penjualan ASC");
        // Hanya margin aktif (status = 1) yang boleh dipakai untuk transaksi baru
        $margins = DB::select("SELECT * FROM v_margin_penjualan WHERE status = 1 ORDER BY idmargin_penjualan DESC");
        $users = DB::select("SELECT iduser, username, idrole, nama_role FROM v_user ORDER BY username ASC");

        $activeMargin = $margins[0] ?? null;
        $persenMargin = $activeMargin ? (float) $activeMargin->persen : 0.0;

        // Ambil stok terakhir per barang dari v_kartu_stok, filter stok > 0, dan hitung harga jual via fn_hitung_harga_jual
        $availableBarangs = DB::select("
            SELECT
                b.idbarang,
                b.nama,
                b.nama_satuan,
                b.harga,
                COALESCE(ks.stock, 0) AS stock,
                fn_hitung_harga_jual(b.harga, ?) AS harga_jual
            FROM v_barang b
            INNER JOIN (
                SELECT k1.idbarang, k1.stock
                FROM v_kartu_stok k1
                INNER JOIN (
                    SELECT idbarang, MAX(idkartu_stok) AS id_terakhir
                    FROM v_kartu_stok
                    GROUP BY idbarang
                ) k2 ON k1.idkartu_stok = k2.id_terakhir
            ) ks ON b.idbarang = ks.idbarang
            WHERE COALESCE(b.status, 1) = 1
              AND COALESCE(ks.stock, 0) > 0
            ORDER BY b.nama ASC
        ", [$persenMargin]);

        return Inertia::render('transaksi/Penjualan', [
            'penjualans' => $penjualans,
            'detailPenjualans' => $detailPenjualans,
            'availableBarangs' => $availableBarangs,
            'margins' => $margins,
            'users' => $users,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'iduser' => ['required', 'integer'],
            'idmargin_penjualan' => ['required', 'integer'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.idbarang' => ['required', 'integer'],
            'items.*.qty' => ['required', 'integer', 'min:1'],
        ]);

        // Margin harus ada dan aktif
        $margin = DB::selectOne(
            "SELECT idmargin_penjualan FROM margin_penjualan WHERE idmargin_penjualan = ? AND status = 1",
            [(int) $data['idmargin_penjualan']]
        );
        if (!$margin) {
            return back()->withErrors(['idmargin_penjualan' => 'Margin penjualan tidak ditemukan atau tidak aktif.']);
        }

        // Validasi stok di aplikasi (lapis pertama). Qty barang yang sama dijumlahkan dulu.
        // Lapis kedua ada di trigger trg_stok_penjualan (SIGNAL) jika ada yang lolos.
        $qtyPerBarang = [];
        foreach ($data['items'] as $item) {
            $id = (int) $item['idbarang'];
            $qtyPerBarang[$id] = ($qtyPerBarang[$id] ?? 0) + (int) $item['qty'];
        }

        foreach ($qtyPerBarang as $idbarang => $qty) {
            $row = DB::selectOne("
                SELECT
                    b.nama,
                    COALESCE((SELECT SUM(k.masuk) - SUM(k.keluar) FROM kartu_stok k WHERE k.idbarang = b.idbarang), 0) AS stok
                FROM barang b
                WHERE b.idbarang = ? AND b.status = 1
            ", [$idbarang]);

            if (!$row) {
                return back()->withErrors(['items' => 'Barang tidak ditemukan atau tidak aktif.']);
            }

            if ($qty > (int) $row->stok) {
                return back()->withErrors(['items' => "Stok {$row->nama} tidak cukup (tersedia {$row->stok})."]);
            }
        }

        try {
            DB::transaction(function () use ($data) {
                // SP header penjualan: (p_iduser, p_idmargin_penjualan, @p_idpenjualan)
                DB::statement("CALL sp_tambah_penjualan(?, ?, @p_idpenjualan)", [
                    (int) $data['iduser'],
                    (int) $data['idmargin_penjualan'],
                ]);

                $inserted = DB::selectOne("SELECT @p_idpenjualan AS idpenjualan");
                $idpenjualan = (int) ($inserted->idpenjualan ?? 0);

                if ($idpenjualan <= 0) {
                    throw new \RuntimeException('Gagal mendapatkan ID penjualan baru dari stored procedure.');
                }

                foreach ($data['items'] as $item) {
                    // SP detail penjualan: (p_idpenjualan, p_idbarang, p_jumlah)
                    // Harga jual dihitung di SP lewat fn_hitung_harga_jual; stok dicatat trigger.
                    DB::statement("CALL sp_tambah_detail_penjualan(?, ?, ?)", [
                        $idpenjualan,
                        (int) $item['idbarang'],
                        (int) $item['qty'],
                    ]);
                }
            });
        } catch (QueryException $e) {
            return back()->withErrors(['items' => $this->pesanErrorDb($e, 'Gagal memproses penjualan.')]);
        }

        return redirect()->back();
    }
}
