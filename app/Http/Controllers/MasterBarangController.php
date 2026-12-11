<?php

namespace App\Http\Controllers;

use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class MasterBarangController extends Controller
{
    public function index()
    {
        $barangs = DB::select("SELECT * FROM v_barang ORDER BY idbarang DESC");
        $satuans = DB::select("SELECT * FROM v_satuan WHERE status = 1 ORDER BY nama_satuan ASC");

        return Inertia::render('master/Barang', [
            'barangs' => $barangs,
            'satuans' => $satuans,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:45'],
            'jenis' => ['required', 'string', 'max:1'],
            'idsatuan' => ['required', 'integer'],
            'harga' => ['required', 'numeric', 'min:0'],
            'status' => ['required', 'integer', 'in:0,1'],
        ]);

        DB::insert(
            "INSERT INTO barang (nama, jenis, idsatuan, harga, status) VALUES (?, ?, ?, ?, ?)",
            [trim($data['nama']), $data['jenis'], (int) $data['idsatuan'], $data['harga'], (int) $data['status']]
        );

        return redirect()->back();
    }

    public function update(Request $request, int $id)
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:45'],
            'jenis' => ['required', 'string', 'max:1'],
            'idsatuan' => ['required', 'integer'],
            'harga' => ['required', 'numeric', 'min:0'],
            'status' => ['required', 'integer', 'in:0,1'],
        ]);

        DB::update(
            "UPDATE barang SET nama = ?, jenis = ?, idsatuan = ?, harga = ?, status = ? WHERE idbarang = ?",
            [trim($data['nama']), $data['jenis'], (int) $data['idsatuan'], $data['harga'], (int) $data['status'], $id]
        );

        return redirect()->back();
    }

    public function toggleStatus(Request $request, int $id)
    {
        $data = $request->validate([
            'status' => ['required', 'integer', 'in:0,1'],
        ]);

        DB::update(
            "UPDATE barang SET status = ? WHERE idbarang = ?",
            [(int) $data['status'], $id]
        );

        return redirect()->back();
    }

    public function destroy(int $id)
    {
        try {
            DB::delete("DELETE FROM barang WHERE idbarang = ?", [$id]);
        } catch (QueryException $e) {
            if ($e->errorInfo[0] === '23000') {
                return back()->withErrors(['delete' => 'Data tidak dapat dihapus karena masih dipakai oleh data lain.']);
            }
            throw $e;
        }


        return redirect()->back();
    }
}