<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;

/**
 * Barang sama seperti tabel master lain (lihat MasterController),
 * bedanya tambah & ubah memakai stored procedure,
 * dan halaman daftar punya kalkulator diskon (function).
 */
class BarangController extends MasterController
{
    public function index()
    {
        $request = request();

        $request->validate([
            'total' => 'nullable|integer|min:0',
            'persen' => 'nullable|numeric|between:0,100',
        ]);

        $diskon = $request->filled(['total', 'persen'])
            ? DB::selectOne('SELECT fn_hitung_diskon(?, ?) AS hasil', [(int) $request->total, (float) $request->persen])->hasil
            : null;

        return parent::index()->with('diskon', $diskon);
    }

    protected function simpan(array $data): void
    {
        DB::transaction(function () use ($data) {
            DB::statement('CALL sp_tambah_barang(?, ?, ?, ?, ?, @id_baru)', [
                $data['nama'], $data['jenis'] ?? null, $data['idsatuan'], $data['harga'], $data['status'],
            ]);
        });
    }

    protected function ubah(string $id, array $data): void
    {
        DB::transaction(function () use ($id, $data) {
            DB::statement('SET @app_user = ?', [$this->currentUsername()]);
            DB::statement('SET @sumber_harga = NULL');
            DB::statement('CALL sp_ubah_barang(?, ?, ?, ?, ?, ?)', [
                $id, $data['nama'], $data['jenis'] ?? null, $data['idsatuan'], $data['harga'], $data['status'],
            ]);
        });
    }
}
