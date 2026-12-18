<?php

namespace App\Support;

class Sel
{
    private const UANG = [
        'harga', 'harga_lama', 'harga_baru', 'harga_satuan', 'harga_pokok',
        'subtotal', 'sub_total', 'subtotal_nilai', 'total', 'total_nilai',
        'ppn', 'diskon', 'diskon_nilai', 'nilai_pengadaan', 'omzet_penjualan',
        'laba', 'laba_penjualan', 'total_hpp', 'jumlah_bayar', 'kembalian',
    ];

    private const ANGKA = [
        'masuk', 'keluar', 'stok', 'stock', 'jumlah', 'jumlah_terima',
        'total_terjual', 'total_diterima', 'total_retur', 'margin_persen',
        'persen', 'jumlah_item', 'total_qty', 'total_dipesan', 'sisa',
        'sisa_retur', 'jumlah_retur',
    ];

    public static function judul(string $kolom): string
    {
        return ucfirst(str_replace('_', ' ', $kolom));
    }

    public static function rata(string $kolom): bool
    {
        return in_array($kolom, [...self::UANG, ...self::ANGKA], true);
    }

    public static function rupiah(mixed $nilai): string
    {
        return number_format((float) $nilai, 0, ',', '.');
    }

    public static function format(string $kolom, mixed $nilai, ?string $jenis): array
    {
        if ($nilai === null) {
            return ['-', ''];
        }

        if ($kolom === 'status') {
            return [self::labelStatus((string) $nilai, $jenis), ''];
        }

        if ($kolom === 'jenis_transaksi') {
            return [match ((string) $nilai) {
                'M' => 'Masuk',
                'J' => 'Penjualan',
                'R' => 'Retur vendor',
                'K' => 'Koreksi',
                default => (string) $nilai,
            }, ''];
        }

        if (in_array($kolom, self::UANG, true)) {
            return [self::rupiah($nilai), 'r'];
        }

        if ($kolom === 'margin_persen' || $kolom === 'persen') {
            return [$nilai . '%', 'r'];
        }

        if (in_array($kolom, self::ANGKA, true)) {
            $kelas = '';
            if ($kolom === 'stok' || $kolom === 'stock') {
                $kelas = $nilai <= 0 ? 'r low' : ($nilai <= 5 ? 'r warn' : 'r');
            } else {
                $kelas = 'r';
            }

            return [(string) $nilai, $kelas];
        }

        return [(string) $nilai, ''];
    }

    private static function labelStatus(string $nilai, ?string $jenis): string
    {
        if ($jenis === 'aktif' || in_array($nilai, ['0', '1'], true)) {
            return (string) $nilai === '1' ? 'Aktif' : 'Nonaktif';
        }

        return match ($nilai) {
            'A' => 'Aktif',
            'N' => 'Nonaktif',
            'P' => 'Pending/Proses',
            'S' => 'Selesai',
            'B' => 'Batal',
            default => $nilai,
        };
    }
}
