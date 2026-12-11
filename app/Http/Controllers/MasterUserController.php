<?php

namespace App\Http\Controllers;

use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;

class MasterUserController extends Controller
{
    public function index()
    {
        // Hindari mengekspos kolom password ke frontend
        $users = DB::select("
            SELECT iduser, username, idrole, nama_role
            FROM v_user
            ORDER BY iduser DESC
        ");
        $roles = DB::select("SELECT * FROM v_role ORDER BY nama_role ASC");

        return Inertia::render('master/User', [
            'users' => $users,
            'roles' => $roles,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'username' => ['required', 'string', 'max:45'],
            'password' => ['required', 'string', 'min:4', 'max:100'],
            'idrole' => ['required', 'integer'],
        ]);

        DB::insert(
            "INSERT INTO user (username, password, idrole) VALUES (?, ?, ?)",
            [trim($data['username']), Hash::make($data['password']), (int) $data['idrole']]
        );

        return redirect()->back();
    }

    public function update(Request $request, int $id)
    {
        $data = $request->validate([
            'username' => ['required', 'string', 'max:45'],
            'password' => ['nullable', 'string', 'min:4', 'max:100'],
            'idrole' => ['required', 'integer'],
        ]);

        if (!empty($data['password'])) {
            DB::update(
                "UPDATE user SET username = ?, password = ?, idrole = ? WHERE iduser = ?",
                [trim($data['username']), Hash::make($data['password']), (int) $data['idrole'], $id]
            );
        } else {
            DB::update(
                "UPDATE user SET username = ?, idrole = ? WHERE iduser = ?",
                [trim($data['username']), (int) $data['idrole'], $id]
            );
        }

        return redirect()->back();
    }

    public function destroy(int $id)
    {
        try {
            DB::delete("DELETE FROM user WHERE iduser = ?", [$id]);
        } catch (QueryException $e) {
            if ($e->errorInfo[0] === '23000') {
                return back()->withErrors(['delete' => 'Data tidak dapat dihapus karena masih dipakai oleh data lain.']);
            }
            throw $e;
        }


        return redirect()->back();
    }
}