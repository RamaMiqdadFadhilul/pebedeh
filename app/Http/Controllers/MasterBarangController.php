<?php

namespace App\Http\Controllers;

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
            'nama' => ['required', 'string', 'max:100'],
            'jenis' => ['required', 'string', 'max:20'],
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
            'nama' => ['required', 'string', 'max:100'],
            'jenis' => ['required', 'string', 'max:20'],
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
        DB::delete("DELETE FROM barang WHERE idbarang = ?", [$id]);

        return redirect()->back();
    }
}