<?php

namespace App\Http\Controllers;

use App\Support\Akses;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PenjualanController extends Controller
{
    public function index(Request $request)
    {
        $prefix = str_starts_with($request->route()->getName(), 'kasir.') ? 'kasir' : 'admin';
        $request->validate([
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date'],
        ]);
        $dari = $request->input('dari');
        $sampai = $request->input('sampai');

        $sql = "SELECT * FROM v_penjualan WHERE status = 'S'";
        $bindings = [];

        // Kasir hanya melihat transaksi yang dibuat oleh akunnya sendiri.
        if ($prefix === 'kasir' && Akses::kasir()) {
            $sql .= ' AND kasir = ?';
            $bindings[] = (string) session('auth_username');
        }

        if ($dari) {
            $sql .= ' AND DATE(waktu) >= ?';
            $bindings[] = $dari;
        }
        if ($sampai) {
            $sql .= ' AND DATE(waktu) <= ?';
            $bindings[] = $sampai;
        }

        $baris = DB::select($sql . ' ORDER BY id_penjualan DESC', $bindings);

        return view('penjualan.index', compact('baris', 'prefix', 'dari', 'sampai'));
    }

    public function create(Request $request)
    {
        $prefix = str_starts_with($request->route()->getName(), 'kasir.') ? 'kasir' : 'admin';
        $margin = DB::select('SELECT * FROM v_margin_penjualan WHERE status = 1 ORDER BY persen');
        $barang = DB::select(
            'SELECT * FROM v_stok_barang
              WHERE status = 1 AND stok > 0
              ORDER BY nama_barang'
        );

        return view('penjualan.create', compact('margin', 'barang', 'prefix'));
    }

    public function store(Request $request)
    {
        $prefix = str_starts_with($request->route()->getName(), 'kasir.') ? 'kasir' : 'admin';

        $items = collect($request->input('items', []))
            ->filter(fn ($baris) => filled($baris['idbarang'] ?? null))
            ->values()
            ->all();
        $request->merge(['items' => $items]);

        $data = $request->validate([
            'idmargin_penjualan' => ['required', 'integer', 'exists:margin_penjualan,idmargin_penjualan'],
            'ppn_persen' => ['required', 'numeric', 'between:0,100'],
            'diskon_persen' => ['required', 'numeric', 'between:0,100'],
            'metode_bayar' => ['required', 'in:Tunai,Transfer,Kartu'],
            'jumlah_bayar' => ['required', 'integer', 'min:0'],
            'catatan' => ['nullable', 'max:255'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.idbarang' => ['required', 'integer', 'distinct', 'exists:barang,idbarang'],
            'items.*.jumlah' => ['required', 'integer', 'min:1'],
        ], [
            'items.required' => 'Tambahkan minimal satu barang.',
            'items.*.idbarang.distinct' => 'Barang yang sama tidak boleh dipilih dua kali.',
        ]);

        $id = null;

        try {
            DB::transaction(function () use ($data, &$id) {
                $userId = $this->currentUserId();
                DB::statement('SET @app_user = ?', [$this->currentUsername()]);

                DB::statement('CALL sp_buat_penjualan(?, ?, ?, ?, ?, ?, @id_penjualan)', [
                    $userId, $data['idmargin_penjualan'], $data['ppn_persen'],
                    $data['diskon_persen'], $data['metode_bayar'], $data['catatan'] ?? null,
                ]);
                $id = (int) DB::selectOne('SELECT @id_penjualan AS id', [], false)->id;

                foreach ($data['items'] as $item) {
                    DB::statement('CALL sp_tambah_detail_penjualan(?, ?, ?)', [
                        $id, $item['idbarang'], $item['jumlah'],
                    ]);
                }

                DB::statement('CALL sp_finalisasi_penjualan(?, ?, ?)', [
                    $id, $data['metode_bayar'], $data['jumlah_bayar'],
                ]);
            });
        } catch (QueryException $e) {
            return back()->withInput()->with('error', $this->galat($e));
        }

        return redirect()->route($prefix . '.penjualan.show', $id)
            ->with('success', 'Penjualan berhasil disimpan.');
    }

    public function show(Request $request, string $id)
    {
        $prefix = str_starts_with($request->route()->getName(), 'kasir.') ? 'kasir' : 'admin';
        $header = DB::selectOne('SELECT * FROM v_penjualan WHERE id_penjualan = ?', [$id]);
        abort_unless($header, 404);

        // Kasir tidak boleh membuka struk milik kasir lain lewat URL langsung.
        if (Akses::kasir() && $header->kasir !== session('auth_username')) {
            abort(403, 'Anda hanya dapat melihat transaksi milik sendiri.');
        }

        $detail = DB::select('SELECT * FROM v_detail_penjualan WHERE id_penjualan = ? ORDER BY id_detail', [$id]);

        return view('penjualan.show', compact('header', 'detail', 'prefix'));
    }

    public function batal(string $id)
    {
        try {
            DB::transaction(function () use ($id) {
                DB::statement('CALL sp_batalkan_penjualan(?)', [$id]);
            });
        } catch (QueryException $e) {
            return back()->with('error', $this->galat($e));
        }

        return redirect()->route('admin.penjualan.show', $id)
            ->with('success', 'Penjualan dibatalkan dan stok dikembalikan.');
    }
}
