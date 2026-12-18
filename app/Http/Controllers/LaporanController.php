<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LaporanController extends Controller
{
    public function index(Request $request)
    {
        $data = $request->validate([
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date'],
        ]);

        $dari = $data['dari'] ?? now()->startOfMonth()->toDateString();
        $sampai = $data['sampai'] ?? now()->toDateString();

        if ($sampai < $dari) {
            [$dari, $sampai] = [$sampai, $dari];
        }

        $jual = DB::selectOne(
            "SELECT COUNT(*) AS jumlah,
                    COALESCE(SUM(total_nilai), 0) AS omzet,
                    COALESCE(SUM(subtotal_nilai - diskon_nilai), 0) AS pendapatan
               FROM penjualan
              WHERE status = 'S' AND DATE(created_at) BETWEEN ? AND ?",
            [$dari, $sampai]
        );
        $hpp = DB::selectOne(
            'SELECT COALESCE(SUM(dp.harga_pokok * dp.jumlah), 0) AS hpp
               FROM detail_penjualan dp
               JOIN penjualan p ON p.idpenjualan = dp.penjualan_idpenjualan
              WHERE p.status = \'S\' AND DATE(p.created_at) BETWEEN ? AND ?',
            [$dari, $sampai]
        )->hpp;
        $laba = (int) $jual->pendapatan - (int) $hpp;

        $beli = DB::selectOne(
            "SELECT COUNT(*) AS jumlah, COALESCE(SUM(total_nilai), 0) AS nilai
               FROM pengadaan
              WHERE status = 'S' AND DATE(created_at) BETWEEN ? AND ?",
            [$dari, $sampai]
        );
        $retur = DB::selectOne(
            "SELECT COUNT(*) AS jumlah, COALESCE(SUM(total_nilai), 0) AS nilai
               FROM retur
              WHERE status = 'S' AND DATE(created_at) BETWEEN ? AND ?",
            [$dari, $sampai]
        );

        $harian = DB::select(
            "SELECT DATE(created_at) AS tanggal, COUNT(*) AS jumlah,
                    SUM(total_nilai) AS omzet,
                    SUM(subtotal_nilai - diskon_nilai) AS pendapatan
               FROM penjualan
              WHERE status = 'S' AND DATE(created_at) BETWEEN ? AND ?
              GROUP BY DATE(created_at)
              ORDER BY tanggal DESC",
            [$dari, $sampai]
        );

        $top = DB::select(
            "SELECT b.nama, SUM(dp.jumlah) AS qty, SUM(dp.subtotal) AS omzet
               FROM detail_penjualan dp
               JOIN penjualan p ON p.idpenjualan = dp.penjualan_idpenjualan
               JOIN barang b ON b.idbarang = dp.idbarang
              WHERE p.status = 'S' AND DATE(p.created_at) BETWEEN ? AND ?
              GROUP BY b.idbarang, b.nama
              ORDER BY qty DESC, omzet DESC
              LIMIT 10",
            [$dari, $sampai]
        );

        return view('laporan.index', compact(
            'dari', 'sampai', 'jual', 'hpp', 'laba', 'beli', 'retur', 'harian', 'top'
        ));
    }
}
