<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class TransaksiReturController extends Controller
{
    public function index()
    {
        $returs = DB::select("SELECT * FROM v_retur ORDER BY idretur DESC");
        $detailReturs = DB::select("SELECT * FROM v_detail_retur ORDER BY iddetail_retur ASC");
        $penerimaans = DB::select("SELECT * FROM v_penerimaan ORDER BY idpenerimaan DESC");
        $detailPenerimaans = DB::select("
            SELECT
                vdp.*,
                COALESCE((
                    SELECT SUM(dr.jumlah)
                    FROM detail_retur dr
                    WHERE dr.iddetail_penerimaan = vdp.iddetail_penerimaan
                ), 0) AS qty_diretur
            FROM v_detail_penerimaan vdp
            ORDER BY vdp.iddetail_penerimaan ASC
        ");
        $users = DB::select("SELECT iduser, username, idrole, nama_role FROM v_user ORDER BY username ASC");

        return Inertia::render('transaksi/Retur', [
            'returs' => $returs,
            'detailReturs' => $detailReturs,
            'penerimaans' => $penerimaans,
            'detailPenerimaans' => $detailPenerimaans,
            'users' => $users,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'idpenerimaan' => ['required', 'integer'],
            'iduser' => ['required', 'integer'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.iddetail_penerimaan' => ['required', 'integer'],
            'items.*.qty' => ['required', 'integer', 'min:1'],
            'items.*.alasan' => ['required', 'string', 'max:200'],
        ]);

        // Validasi otoritatif sisa qty yang bisa diretur per detail penerimaan
        foreach ($data['items'] as $item) {
            $detailRow = DB::selectOne("
                SELECT
                    dpr.iddetail_penerimaan,
                    dpr.idpenerimaan,
                    dpr.jumlah_terima,
                    COALESCE((
                        SELECT SUM(dr.jumlah)
                        FROM detail_retur dr
                        WHERE dr.iddetail_penerimaan = dpr.iddetail_penerimaan
                    ), 0) AS qty_diretur
                FROM detail_penerimaan dpr
                WHERE dpr.iddetail_penerimaan = ?
            ", [(int) $item['iddetail_penerimaan']]);

            if (!$detailRow) {
                return back()->withErrors(['items' => 'Detail penerimaan tidak ditemukan.']);
            }

            if ((int) $detailRow->idpenerimaan !== (int) $data['idpenerimaan']) {
                return back()->withErrors(['items' => 'Detail penerimaan tidak sesuai dengan referensi penerimaan.']);
            }

            $sisaRetur = max(0, (int) $detailRow->jumlah_terima - (int) $detailRow->qty_diretur);
            if ((int) $item['qty'] > $sisaRetur) {
                return back()->withErrors(['items' => "Qty retur melebihi batas maksimal ({$sisaRetur})."]);
            }
        }

        DB::transaction(function () use ($data) {
            // SP header retur: (p_idpenerimaan, p_iduser, @p_idretur)
            DB::statement("CALL sp_tambah_retur(?, ?, @p_idretur)", [
                (int) $data['idpenerimaan'],
                (int) $data['iduser'],
            ]);

            $inserted = DB::selectOne("SELECT @p_idretur AS idretur");
            $idretur = (int) ($inserted->idretur ?? 0);

            if ($idretur <= 0) {
                throw new \RuntimeException('Gagal mendapatkan ID retur baru dari stored procedure.');
            }

            foreach ($data['items'] as $item) {
                // SP detail retur: (p_idretur, p_iddetail_penerimaan, p_jumlah, p_alasan)
                DB::statement("CALL sp_tambah_detail_retur(?, ?, ?, ?)", [
                    $idretur,
                    (int) $item['iddetail_penerimaan'],
                    (int) $item['qty'],
                    trim((string) $item['alasan']),
                ]);
            }
        });

        return redirect()->back();
    }
}