<?php

namespace App\Http\Controllers;

use Closure;
use Illuminate\Database\QueryException;

abstract class Controller
{
    protected function proses(Closure $aksi, string $rute, string $pesan)
    {
        try {
            $aksi();
        } catch (QueryException $e) {
            return back()->withInput()->with('error', $this->galat($e));
        }

        return redirect()->route($rute)->with('success', $pesan);
    }

    protected function currentUserId(): int
    {
        return (int) session('auth_user_id', 0);
    }

    protected function currentUsername(): string
    {
        return (string) session('auth_username', 'system');
    }

    protected function galat(QueryException $e): string
    {
        $kode = $e->errorInfo[1] ?? null;
        $pesanDb = $e->errorInfo[2] ?? null;

        return match ($kode) {
            1451 => 'Data masih dipakai tabel lain, tidak bisa dihapus.',
            1452 => 'Data induk yang dipilih tidak ditemukan.',
            1062 => 'Data sudah ada (duplikat). Gunakan nilai lain.',
            1264, 1265, 1690 => 'Nilai angka di luar batas yang diizinkan.',
            1644 => $pesanDb ?: 'Aturan database menolak perubahan ini.',
            3819 => $pesanDb ?: 'Nilai melanggar aturan validasi database.',
            default => $pesanDb ?: 'Terjadi kesalahan pada database.',
        };
    }
}
