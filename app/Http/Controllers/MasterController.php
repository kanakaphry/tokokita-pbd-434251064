<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class MasterController extends Controller
{
    public function index()
    {
        $c = $this->config();
        $baris = DB::select($c['daftar'] ?? "SELECT * FROM {$c['view']} ORDER BY 1 DESC");

        return view('master.index', ['nama' => $this->nama(), 'c' => $c, 'baris' => $baris]);
    }

    public function create()
    {
        return $this->form(null);
    }

    public function store(Request $request)
    {
        $c = $this->config();
        $data = $this->siapkan($c, $request->validate($this->aturan($c, true, null)));

        return $this->proses(fn () => $this->simpan($data), $this->nama() . '.index', $c['judul'] . ' berhasil ditambahkan.');
    }

    public function edit(string $id)
    {
        $c = $this->config();
        $item = DB::table($c['tabel'])->where($c['kunci'], $id)->first();
        abort_unless($item, 404);

        return $this->form($item);
    }

    public function update(Request $request, string $id)
    {
        $c = $this->config();
        $data = $this->siapkan($c, $request->validate($this->aturan($c, false, $id)));

        return $this->proses(fn () => $this->ubah($id, $data), $this->nama() . '.index', $c['judul'] . ' berhasil diperbarui.');
    }

    public function destroy(string $id)
    {
        $c = $this->config();

        return $this->proses(
            fn () => DB::table($c['tabel'])->where($c['kunci'], $id)->delete(),
            $this->nama() . '.index',
            $c['judul'] . ' berhasil dihapus.'
        );
    }

    protected function simpan(array $data): void
    {
        DB::table($this->config()['tabel'])->insert($data);
    }

    protected function ubah(string $id, array $data): void
    {
        $c = $this->config();
        DB::table($c['tabel'])->where($c['kunci'], $id)->update($data);
    }

    protected function nama(): string
    {
        return request()->segment(1);
    }

    protected function config(): array
    {
        return config('master.' . $this->nama());
    }

    private function form($item)
    {
        $c = $this->config();
        $pilihan = [];

        foreach ($c['form'] as $kolom => $f) {
            if ($f['tipe'] !== 'select') {
                continue;
            }

            $pilihan[$kolom] = $f['opsi'] ?? [];

            // pilihan dari query: kolom pertama = nilai, kolom kedua = tulisan
            foreach (isset($f['sql']) ? DB::select($f['sql']) : [] as $baris) {
                $baris = array_values((array) $baris);
                $pilihan[$kolom][$baris[0]] = $baris[1];
            }
        }

        return view('master.form', ['nama' => $this->nama(), 'c' => $c, 'item' => $item, 'pilihan' => $pilihan]);
    }

    private function aturan(array $c, bool $baru, ?string $id): array
    {
        $aturan = [];

        foreach ($c['form'] as $kolom => $f) {
            $aturan[$kolom] = $f['aturan'];

            if ($f['tipe'] === 'password') {
                $aturan[$kolom] = ($baru ? 'required|' : 'nullable|') . $f['aturan'];
            }
        }

        if (isset($c['unik'])) {
            $dasar = is_array($aturan[$c['unik']])
                ? $aturan[$c['unik']]
                : explode('|', $aturan[$c['unik']]);

            $aturan[$c['unik']] = array_merge($dasar, [
                Rule::unique($c['tabel'], $c['unik'])->ignore($id, $c['kunci']),
            ]);
        }

        return $aturan;
    }

    // password di-hash; bila kosong saat ubah, password lama dibiarkan
    private function siapkan(array $c, array $data): array
    {
        foreach ($c['form'] as $kolom => $f) {
            if ($f['tipe'] !== 'password') {
                continue;
            }

            if (filled($data[$kolom] ?? null)) {
                $data[$kolom] = Hash::make($data[$kolom]);
            } else {
                unset($data[$kolom]);
            }
        }

        return $data;
    }
}
