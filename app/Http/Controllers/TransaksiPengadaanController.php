<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class TransaksiPengadaanController extends Controller
{
    public function index()
    {
        $pengadaans = DB::select("SELECT * FROM v_pengadaan ORDER BY idpengadaan DESC");
        $detailPengadaans = DB::select("SELECT * FROM v_detail_pengadaan ORDER BY iddetail_pengadaan ASC");
        $vendors = DB::select("SELECT * FROM v_vendor WHERE status = 1 ORDER BY nama_vendor ASC");
        $users = DB::select("SELECT iduser, username, idrole, nama_role FROM v_user ORDER BY username ASC");
        $barangs = DB::select("SELECT * FROM v_barang WHERE status = 1 ORDER BY nama ASC");

        return Inertia::render('transaksi/Pengadaan', [
            'pengadaans' => $pengadaans,
            'detailPengadaans' => $detailPengadaans,
            'vendors' => $vendors,
            'users' => $users,
            'barangs' => $barangs,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'idvendor' => ['required', 'integer'],
            'iduser' => ['required', 'integer'],
            'status' => ['nullable', 'string', 'max:1'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.idbarang' => ['required', 'integer'],
            'items.*.qty' => ['required', 'integer', 'min:1'],
            'items.*.harga_satuan' => ['required', 'numeric', 'min:0'],
        ]);

        $status = $data['status'] ?? '1';

        DB::transaction(function () use ($data, $status) {
            // Urutan parameter SP: (p_user_iduser, p_vendor_idvendor, p_status, @p_idpengadaan)
            DB::statement("CALL sp_tambah_pengadaan(?, ?, ?, @p_idpengadaan)", [
                (int) $data['iduser'],
                (int) $data['idvendor'],
                (string) $status,
            ]);

            $inserted = DB::selectOne("SELECT @p_idpengadaan AS idpengadaan");
            $idpengadaan = (int) ($inserted->idpengadaan ?? 0);

            if ($idpengadaan <= 0) {
                throw new \RuntimeException('Gagal mendapatkan ID pengadaan baru dari stored procedure.');
            }

            foreach ($data['items'] as $item) {
                // Urutan parameter SP: (p_idpengadaan, p_idbarang, p_jumlah, p_harga_satuan)
                DB::statement("CALL sp_tambah_detail_pengadaan(?, ?, ?, ?)", [
                    $idpengadaan,
                    (int) $item['idbarang'],
                    (int) $item['qty'],
                    (int) round((float) $item['harga_satuan']),
                ]);
            }
        });

        return redirect()->back();
    }
}