<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class TransaksiPenjualanController extends Controller
{
    public function index()
    {
        $penjualans = DB::select("SELECT * FROM v_penjualan ORDER BY idpenjualan DESC");
        $detailPenjualans = DB::select("SELECT * FROM v_detail_penjualan ORDER BY iddetail_penjualan ASC");
        $margins = DB::select("SELECT * FROM v_margin_penjualan ORDER BY idmargin_penjualan DESC");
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
            'idpenerimaan' => ['required', 'integer'],
            'iduser' => ['required', 'integer'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.iddetail_penerimaan' => ['required', 'integer'],
            'items.*.qty' => ['required', 'integer', 'min:1'],
            'items.*.alasan' => ['required', 'string', 'max:200'],
        ]);

        DB::transaction(function () use ($data) {
            // SP header retur: (p_idpenerimaan, p_iduser, @p_idretur)
            DB::statement("CALL sp_tambah_retur(?, ?, @p_idretur)", [
                (int) $data['idpenerimaan'],
                (int) $data['iduser'],
            ]);

            $inserted = DB::selectOne("SELECT @p_idretur AS idretur");
            $idretur = (int) ($inserted->idretur ?? 0);

            if ($idretur <= 0) {
                throw new \RuntimeException('Gagal mendapatkan ID retur baru dari stored procedure.');
            }

            foreach ($data['items'] as $item) {
                // SP detail retur: (p_idretur, p_iddetail_penerimaan, p_jumlah, p_alasan)
                DB::statement("CALL sp_tambah_detail_retur(?, ?, ?, ?)", [
                    $idretur,
                    (int) $item['iddetail_penerimaan'],
                    (int) $item['qty'],
                    trim((string) $item['alasan']),
                ]);
            }
        });

        return redirect()->back();
    }
}