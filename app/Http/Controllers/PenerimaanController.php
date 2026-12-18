<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;

class PenerimaanController extends Controller
{
    public function index()
    {
        $baris = DB::select('SELECT * FROM v_penerimaan ORDER BY id_penerimaan DESC');

        return view('penerimaan.index', compact('baris'));
    }

    public function show(string $id)
    {
        $header = DB::selectOne('SELECT * FROM v_penerimaan WHERE id_penerimaan = ?', [$id]);
        abort_unless($header, 404);

        $detail = DB::select('SELECT * FROM v_detail_penerimaan WHERE id_penerimaan = ? ORDER BY id_detail', [$id]);
        $retur = DB::select('SELECT * FROM v_retur WHERE id_penerimaan = ? ORDER BY id_retur DESC', [$id]);

        return view('penerimaan.show', compact('header', 'detail', 'retur'));
    }
}
