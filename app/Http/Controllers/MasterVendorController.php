<?php

namespace App\Http\Controllers;

use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class MasterVendorController extends Controller
{
    public function index()
    {
        $vendors = DB::select("SELECT * FROM v_vendor ORDER BY idvendor DESC");

        return Inertia::render('master/Vendor', [
            'vendors' => $vendors,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nama_vendor' => ['required', 'string', 'max:100'],
            'badan_hukum' => ['required', 'string', 'max:1'],
            'status' => ['required', 'integer', 'in:0,1'],
        ]);

        DB::insert(
            "INSERT INTO vendor (nama_vendor, badan_hukum, status) VALUES (?, ?, ?)",
            [trim($data['nama_vendor']), $data['badan_hukum'], (int) $data['status']]
        );

        return redirect()->back();
    }

    public function update(Request $request, int $id)
    {
        $data = $request->validate([
            'nama_vendor' => ['required', 'string', 'max:100'],
            'badan_hukum' => ['required', 'string', 'max:1'],
            'status' => ['required', 'integer', 'in:0,1'],
        ]);

        DB::update(
            "UPDATE vendor SET nama_vendor = ?, badan_hukum = ?, status = ? WHERE idvendor = ?",
            [trim($data['nama_vendor']), $data['badan_hukum'], (int) $data['status'], $id]
        );

        return redirect()->back();
    }

    public function toggleStatus(Request $request, int $id)
    {
        $data = $request->validate([
            'status' => ['required', 'integer', 'in:0,1'],
        ]);

        DB::update(
            "UPDATE vendor SET status = ? WHERE idvendor = ?",
            [(int) $data['status'], $id]
        );

        return redirect()->back();
    }

    public function destroy(int $id)
    {
        try {
            DB::delete("DELETE FROM vendor WHERE idvendor = ?", [$id]);
        } catch (QueryException $e) {
            if ($e->errorInfo[0] === '23000') {
                return back()->withErrors(['delete' => 'Data tidak dapat dihapus karena masih dipakai oleh data lain.']);
            }
            throw $e;
        }


        return redirect()->back();
    }
}