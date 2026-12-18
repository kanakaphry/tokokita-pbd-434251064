<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;

class AdminDashboardController extends Controller
{
    public function __invoke()
    {
        $ringkasan = DB::selectOne('SELECT * FROM v_dashboard_ringkasan');
        $hariIni = DB::selectOne(
            "SELECT COUNT(*) AS jumlah, COALESCE(SUM(total_nilai), 0) AS omzet
               FROM penjualan
              WHERE status = 'S' AND DATE(created_at) = CURDATE()"
        );
        $poPending = DB::select("SELECT * FROM v_pengadaan WHERE status = 'P' ORDER BY waktu DESC LIMIT 5");
        $stokRendah = DB::select(
            'SELECT * FROM v_stok_barang
              WHERE status = 1 AND stok <= 5
              ORDER BY stok ASC, nama_barang ASC
              LIMIT 8'
        );
        $penjualanTerbaru = DB::select("SELECT * FROM v_penjualan WHERE status = 'S' ORDER BY waktu DESC LIMIT 8");
        $penerimaanTerbaru = DB::select('SELECT * FROM v_penerimaan ORDER BY waktu DESC LIMIT 5');

        return view('admin.dashboard', compact(
            'ringkasan', 'hariIni', 'poPending', 'stokRendah', 'penjualanTerbaru', 'penerimaanTerbaru'
        ));
    }
}
