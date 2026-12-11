<?php

namespace App\Http\Controllers;

use Illuminate\Database\QueryException;

abstract class Controller
{
    /**
     * Ambil pesan yang aman ditampilkan dari error database.
     * - SQLSTATE 45000 : error buatan trigger/SP (SIGNAL) -> tampilkan MESSAGE_TEXT apa adanya
     * - SQLSTATE 23000 : pelanggaran constraint (mis. FK RESTRICT)
     */
    protected function pesanErrorDb(QueryException $e, string $default = 'Terjadi kesalahan pada database.'): string
    {
        $sqlState = (string) ($e->errorInfo[0] ?? '');

        if ($sqlState === '45000') {
            return (string) ($e->errorInfo[2] ?? $default);
        }

        if ($sqlState === '23000') {
            return 'Data tidak dapat diproses karena melanggar keterkaitan dengan data lain.';
        }

        return $default;
    }
}
