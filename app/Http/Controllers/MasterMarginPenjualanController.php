<?php

namespace App\Http\Controllers;

use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class MasterMarginPenjualanController extends Controller
{
    public function index()
    {
        $margins = DB::select("SELECT * FROM v_margin_penjualan ORDER BY idmargin_penjualan DESC");
        $users = DB::select("SELECT iduser, username, idrole, nama_role FROM v_user ORDER BY username ASC");

        return Inertia::render('master/MarginPenjualan', [
            'margins' => $margins,
            'users' => $users,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'persen' => ['required', 'numeric', 'min:0', 'max:100'],
            'status' => ['required', 'integer', 'in:0,1'],
            'iduser' => ['required', 'integer'],
        ]);

        DB::insert(
            "INSERT INTO margin_penjualan (persen, status, iduser) VALUES (?, ?, ?)",
            [$data['persen'], (int) $data['status'], (int) $data['iduser']]
        );

        return redirect()->back();
    }

    public function update(Request $request, int $id)
    {
        $data = $request->validate([
            'persen' => ['required', 'numeric', 'min:0', 'max:100'],
            'status' => ['required', 'integer', 'in:0,1'],
            'iduser' => ['required', 'integer'],
        ]);

        DB::update(
            "UPDATE margin_penjualan SET persen = ?, status = ?, iduser = ? WHERE idmargin_penjualan = ?",
            [$data['persen'], (int) $data['status'], (int) $data['iduser'], $id]
        );

        return redirect()->back();
    }

    public function destroy(int $id)
    {
        try {
            DB::delete("DELETE FROM margin_penjualan WHERE idmargin_penjualan = ?", [$id]);
        } catch (QueryException $e) {
            if ($e->errorInfo[0] === '23000') {
                return back()->withErrors(['delete' => 'Data tidak dapat dihapus karena masih dipakai oleh data lain.']);
            }
            throw $e;
        }


        return redirect()->back();
    }

    public function toggleStatus(Request $request, int $id)
    {
        $data = $request->validate([
            'status' => ['required', 'integer', 'in:0,1'],
        ]);

        DB::update(
            "UPDATE margin_penjualan SET status = ? WHERE idmargin_penjualan = ?",
            [(int) $data['status'], $id]
        );

        return redirect()->back();
    }
}