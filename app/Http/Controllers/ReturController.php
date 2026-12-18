<?php

namespace App\Http\Controllers;

use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReturController extends Controller
{
    public function index()
    {
        $baris = DB::select('SELECT * FROM v_retur ORDER BY id_retur DESC');

        return view('retur.index', compact('baris'));
    }

    public function create(Request $request)
    {
        $idpenerimaan = $request->integer('idpenerimaan') ?: null;
        $penerimaan = DB::select(
            "SELECT * FROM v_penerimaan WHERE status = 'S' ORDER BY id_penerimaan DESC"
        );
        $header = null;
        $detail = [];

        if ($idpenerimaan) {
            $header = DB::selectOne('SELECT * FROM v_penerimaan WHERE id_penerimaan = ?', [$idpenerimaan]);
            abort_unless($header, 404);
            $detail = DB::select(
                'SELECT * FROM v_detail_penerimaan
                  WHERE id_penerimaan = ? AND sisa_retur > 0
                  ORDER BY id_detail',
                [$idpenerimaan]
            );
        }

        return view('retur.create', compact('penerimaan', 'header', 'detail', 'idpenerimaan'));
    }

    public function store(Request $request)
    {
        $items = collect($request->input('items', []))
            ->filter(fn ($baris) => (int) ($baris['jumlah'] ?? 0) > 0)
            ->values()
            ->all();
        $request->merge(['items' => $items]);

        $data = $request->validate([
            'idpenerimaan' => ['required', 'integer', 'exists:penerimaan,idpenerimaan'],
            'catatan' => ['nullable', 'max:255'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.iddetail_penerimaan' => ['required', 'integer', 'distinct', 'exists:detail_penerimaan,iddetail_penerimaan'],
            'items.*.jumlah' => ['required', 'integer', 'min:1'],
            'items.*.alasan' => ['nullable', 'max:200'],
        ], [
            'items.required' => 'Isi minimal satu jumlah retur.',
        ]);

        $idretur = null;

        try {
            DB::transaction(function () use ($data, &$idretur) {
                $userId = $this->currentUserId();
                DB::statement('SET @app_user = ?', [$this->currentUsername()]);

                DB::statement('CALL sp_buat_retur(?, ?, ?, @id_retur)', [
                    $data['idpenerimaan'], $userId, $data['catatan'] ?? null,
                ]);
                $idretur = (int) DB::selectOne('SELECT @id_retur AS id', [], false)->id;

                foreach ($data['items'] as $item) {
                    DB::statement('CALL sp_tambah_detail_retur(?, ?, ?, ?)', [
                        $idretur, $item['iddetail_penerimaan'], $item['jumlah'], $item['alasan'] ?? null,
                    ]);
                }

                DB::statement('CALL sp_finalisasi_retur(?)', [$idretur]);
            });
        } catch (QueryException $e) {
            return back()->withInput()->with('error', $this->galat($e));
        }

        return redirect()->route('admin.retur.show', $idretur)
            ->with('success', 'Retur berhasil disimpan dan stok sudah keluar.');
    }

    public function show(string $id)
    {
        $header = DB::selectOne('SELECT * FROM v_retur WHERE id_retur = ?', [$id]);
        abort_unless($header, 404);

        $detail = DB::select('SELECT * FROM v_detail_retur WHERE id_retur = ? ORDER BY id_detail', [$id]);

        return view('retur.show', compact('header', 'detail'));
    }

    public function batal(string $id)
    {
        try {
            DB::transaction(function () use ($id) {
                DB::statement('CALL sp_batalkan_retur(?)', [$id]);
            });
        } catch (QueryException $e) {
            return back()->with('error', $this->galat($e));
        }

        return redirect()->route('admin.retur.show', $id)
            ->with('success', 'Retur dibatalkan dan stok dikembalikan.');
    }
}
