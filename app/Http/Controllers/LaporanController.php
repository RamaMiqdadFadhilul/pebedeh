<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class LaporanController extends Controller
{
    public function index()
    {
        $pengadaans = DB::select("SELECT * FROM v_pengadaan ORDER BY idpengadaan DESC");
        $detailPengadaans = DB::select("SELECT * FROM v_detail_pengadaan ORDER BY iddetail_pengadaan ASC");

        $penerimaans = DB::select("SELECT * FROM v_penerimaan ORDER BY idpenerimaan DESC");
        $detailPenerimaans = DB::select("SELECT * FROM v_detail_penerimaan ORDER BY iddetail_penerimaan ASC");

        $penjualans = DB::select("SELECT * FROM v_penjualan ORDER BY idpenjualan DESC");
        $detailPenjualans = DB::select("SELECT * FROM v_detail_penjualan ORDER BY iddetail_penjualan ASC");

        $returs = DB::select("SELECT * FROM v_retur ORDER BY idretur DESC");
        $detailReturs = DB::select("SELECT * FROM v_detail_retur ORDER BY iddetail_retur ASC");

        return Inertia::render('laporan/Index', [
            'pengadaans' => $pengadaans,
            'detailPengadaans' => $detailPengadaans,
            'penerimaans' => $penerimaans,
            'detailPenerimaans' => $detailPenerimaans,
            'penjualans' => $penjualans,
            'detailPenjualans' => $detailPenjualans,
            'returs' => $returs,
            'detailReturs' => $detailReturs,
        ]);
    }
}