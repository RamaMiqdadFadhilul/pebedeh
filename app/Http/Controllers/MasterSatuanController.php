<?php

namespace App\Http\Controllers;

use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class MasterSatuanController extends Controller
{
    public function index()
    {
        $satuans = DB::select("SELECT * FROM v_satuan ORDER BY idsatuan DESC");

        return Inertia::render('master/Satuan', [
            'satuans' => $satuans,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nama_satuan' => ['required', 'string', 'max:45'],
            'status' => ['required', 'integer', 'in:0,1'],
        ]);

        DB::insert(
            "INSERT INTO satuan (nama_satuan, status) VALUES (?, ?)",
            [trim($data['nama_satuan']), (int) $data['status']]
        );

        return redirect()->back();
    }

    public function update(Request $request, int $id)
    {
        $data = $request->validate([
            'nama_satuan' => ['required', 'string', 'max:45'],
            'status' => ['required', 'integer', 'in:0,1'],
        ]);

        DB::update(
            "UPDATE satuan SET nama_satuan = ?, status = ? WHERE idsatuan = ?",
            [trim($data['nama_satuan']), (int) $data['status'], $id]
        );

        return redirect()->back();
    }

    public function toggleStatus(Request $request, int $id)
    {
        $data = $request->validate([
            'status' => ['required', 'integer', 'in:0,1'],
        ]);

        DB::update(
            "UPDATE satuan SET status = ? WHERE idsatuan = ?",
            [(int) $data['status'], $id]
        );

        return redirect()->back();
    }

    public function destroy(int $id)
    {
        try {
            DB::delete("DELETE FROM satuan WHERE idsatuan = ?", [$id]);
        } catch (QueryException $e) {
            if ($e->errorInfo[0] === '23000') {
                return back()->withErrors(['delete' => 'Data tidak dapat dihapus karena masih dipakai oleh data lain.']);
            }
            throw $e;
        }


        return redirect()->back();
    }
}