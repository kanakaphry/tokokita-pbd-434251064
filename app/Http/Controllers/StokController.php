<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StokController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->input('q'));
        $sql = 'SELECT * FROM v_stok_barang WHERE 1 = 1';
        $bindings = [];

        if ($q !== '') {
            $sql .= ' AND (nama_barang LIKE ? OR satuan LIKE ?)';
            $bindings[] = '%' . $q . '%';
            $bindings[] = '%' . $q . '%';
        }

        if ($request->boolean('low')) {
            $sql .= ' AND stok <= 5';
        }

        $baris = DB::select($sql . ' ORDER BY stok ASC, nama_barang ASC', $bindings);

        return view('stok.index', compact('baris', 'q'));
    }

    public function kartu(Request $request)
    {
        $idbarang = $request->integer('idbarang') ?: null;
        $barang = DB::select('SELECT * FROM v_stok_barang ORDER BY nama_barang');

        $sql = 'SELECT * FROM v_kartu_stok';
        $bindings = [];
        if ($idbarang) {
            $sql .= ' WHERE id_barang = ?';
            $bindings[] = $idbarang;
        }

        $baris = DB::select($sql . ' ORDER BY id_kartu DESC LIMIT 300', $bindings);

        return view('stok.kartu', compact('baris', 'barang', 'idbarang'));
    }

    public function harga()
    {
        $baris = DB::select('SELECT * FROM v_log_harga_barang ORDER BY id_log DESC LIMIT 300');

        return view('stok.harga', compact('baris'));
    }
}
