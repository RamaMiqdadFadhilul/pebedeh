<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class KartuStokController extends Controller
{
    public function index()
    {
        $kartuStoks = DB::select("
            SELECT *
            FROM v_kartu_stok
            ORDER BY idkartu_stok DESC
        ");

        $barangs = DB::select("
            SELECT *
            FROM v_barang
            ORDER BY nama ASC
        ");

        $ringkasanStok = DB::select("
            SELECT
                b.idbarang,
                b.nama AS nama_barang,
                b.nama_satuan,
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
            ORDER BY b.nama ASC
        ");

        return Inertia::render('persediaan/KartuStok', [
            'kartuStoks' => $kartuStoks,
            'barangs' => $barangs,
            'ringkasanStok' => $ringkasanStok,
        ]);
    }
}