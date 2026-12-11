<?php

namespace App\Http\Controllers;

use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class MasterRoleController extends Controller
{
    public function index()
    {
        $roles = DB::select("SELECT * FROM v_role ORDER BY idrole DESC");

        return Inertia::render('master/Role', [
            'roles' => $roles,
        ]);
    }

    public function store(Request $request)
    {
        $data =$request->validate([
            'nama_role' => ['required', 'string', 'max:50'],
        ]);

        DB::insert(
            "INSERT INTO role (nama_role) VALUES (?)",
            [trim($data['nama_role'])]
        );

        return redirect()->back();
    }

    public function update(Request $request, int$id)
    {
        $data =$request->validate([
            'nama_role' => ['required', 'string', 'max:50'],
        ]);

        DB::update(
            "UPDATE role SET nama_role = ? WHERE idrole = ?",
            [trim($data['nama_role']),$id]
        );

        return redirect()->back();
    }

    public function destroy(int $id)
    {
        try {
            DB::delete("DELETE FROM role WHERE idrole = ?", [$id]);
        } catch (QueryException $e) {
            if ($e->errorInfo[0] === '23000') {
                return back()->withErrors(['delete' => 'Data tidak dapat dihapus karena masih dipakai oleh data lain.']);
            }
            throw $e;
        }


        return redirect()->back();
    }
}