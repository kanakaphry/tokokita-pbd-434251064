<?php

namespace App\Http\Controllers;

use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PengadaanController extends Controller
{
    public function index()
    {
        $status = request('status');
        $sql = 'SELECT * FROM v_pengadaan';
        $bindings = [];

        if (in_array($status, ['P', 'S', 'B'], true)) {
            $sql .= ' WHERE status = ?';
            $bindings[] = $status;
        }

        $baris = DB::select($sql . ' ORDER BY id_pengadaan DESC', $bindings);

        return view('pengadaan.index', compact('baris', 'status'));
    }

    public function create()
    {
        $vendor = DB::select("SELECT * FROM v_vendor WHERE status = 'A' ORDER BY nama_vendor");
        $barang = DB::select('SELECT * FROM v_stok_barang WHERE status = 1 ORDER BY nama_barang');

        return view('pengadaan.create', compact('vendor', 'barang'));
    }

    public function store(Request $request)
    {
        $items = collect($request->input('items', []))
            ->filter(fn ($baris) => filled($baris['idbarang'] ?? null))
            ->values()
            ->all();
        $request->merge(['items' => $items]);

        $data = $request->validate([
            'idvendor' => ['required', 'integer', 'exists:vendor,idvendor'],
            'ppn_persen' => ['required', 'numeric', 'between:0,100'],
            'catatan' => ['nullable', 'max:255'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.idbarang' => ['required', 'integer', 'distinct', 'exists:barang,idbarang'],
            'items.*.jumlah' => ['required', 'integer', 'min:1'],
            'items.*.harga_satuan' => ['required', 'integer', 'min:0'],
        ], [
            'items.required' => 'Tambahkan minimal satu barang.',
            'items.*.idbarang.distinct' => 'Barang yang sama tidak boleh dipilih dua kali.',
        ]);

        $id = null;

        try {
            DB::transaction(function () use ($data, &$id) {
                $userId = $this->currentUserId();
                DB::statement('SET @app_user = ?', [$this->currentUsername()]);

                DB::statement('CALL sp_buat_pengadaan(?, ?, ?, ?, @id_pengadaan)', [
                    $userId, $data['idvendor'], $data['ppn_persen'], $data['catatan'] ?? null,
                ]);
                $id = (int) DB::selectOne('SELECT @id_pengadaan AS id', [], false)->id;

                foreach ($data['items'] as $item) {
                    DB::statement('CALL sp_tambah_detail_pengadaan(?, ?, ?, ?)', [
                        $id, $item['idbarang'], $item['jumlah'], $item['harga_satuan'],
                    ]);
                }
            });
        } catch (QueryException $e) {
            return back()->withInput()->with('error', $this->galat($e));
        }

        return redirect()->route('admin.pengadaan.show', $id)
            ->with('success', 'Pengadaan berhasil dibuat.');
    }

    public function show(string $id)
    {
        $header = DB::selectOne('SELECT * FROM v_pengadaan WHERE id_pengadaan = ?', [$id]);
        abort_unless($header, 404);

        $detail = DB::select('SELECT * FROM v_detail_pengadaan WHERE id_pengadaan = ? ORDER BY id_detail', [$id]);
        $penerimaan = DB::select('SELECT * FROM v_penerimaan WHERE id_pengadaan = ? ORDER BY id_penerimaan DESC', [$id]);

        return view('pengadaan.show', compact('header', 'detail', 'penerimaan'));
    }

    public function terima(Request $request, string $id)
    {
        $items = collect($request->input('items', []))
            ->filter(fn ($baris) => (int) ($baris['jumlah'] ?? 0) > 0)
            ->values()
            ->all();
        $request->merge(['items' => $items]);

        $data = $request->validate([
            'catatan' => ['nullable', 'max:255'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.idbarang' => ['required', 'integer', 'exists:barang,idbarang'],
            'items.*.jumlah' => ['required', 'integer', 'min:1'],
            'items.*.harga_satuan' => ['required', 'integer', 'min:0'],
        ], [
            'items.required' => 'Isi minimal satu jumlah terima.',
        ]);

        $idpenerimaan = null;

        try {
            DB::transaction(function () use ($data, $id, &$idpenerimaan) {
                $userId = $this->currentUserId();
                DB::statement('SET @app_user = ?', [$this->currentUsername()]);

                DB::statement('CALL sp_buat_penerimaan(?, ?, ?, @id_penerimaan)', [
                    $id, $userId, $data['catatan'] ?? null,
                ]);
                $idpenerimaan = (int) DB::selectOne('SELECT @id_penerimaan AS id', [], false)->id;

                foreach ($data['items'] as $item) {
                    DB::statement('CALL sp_tambah_detail_penerimaan(?, ?, ?, ?)', [
                        $idpenerimaan, $item['idbarang'], $item['jumlah'], $item['harga_satuan'],
                    ]);
                }

                DB::statement('CALL sp_finalisasi_penerimaan(?)', [$idpenerimaan]);
            });
        } catch (QueryException $e) {
            return back()->withInput()->with('error', $this->galat($e));
        }

        return redirect()->route('admin.penerimaan.show', $idpenerimaan)
            ->with('success', 'Penerimaan berhasil disimpan dan stok sudah masuk.');
    }

    public function batal(string $id)
    {
        try {
            DB::transaction(function () use ($id) {
                DB::statement('CALL sp_batalkan_pengadaan(?)', [$id]);
            });
        } catch (QueryException $e) {
            return back()->with('error', $this->galat($e));
        }

        return redirect()->route('admin.pengadaan.show', $id)
            ->with('success', 'Pengadaan dibatalkan.');
    }
}
