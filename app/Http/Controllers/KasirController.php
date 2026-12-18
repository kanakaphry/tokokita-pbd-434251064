<?php

namespace App\Http\Controllers;

use App\Support\Akses;
use Illuminate\Support\Facades\DB;

class KasirController extends Controller
{
    public function __invoke()
    {
        $milikSendiri = Akses::kasir();
        $username = (string) session('auth_username');
        $filter = $milikSendiri ? ' AND kasir = ?' : '';
        $params = $milikSendiri ? [$username] : [];

        $hariIni = DB::selectOne(
            "SELECT COUNT(*) AS jumlah, COALESCE(SUM(total), 0) AS omzet
               FROM v_penjualan
              WHERE status = 'S' AND DATE(waktu) = CURDATE()" . $filter,
            $params
        );

        $stokRendah = DB::select(
            'SELECT * FROM v_stok_barang
              WHERE status = 1 AND stok <= 5
              ORDER BY stok ASC, nama_barang ASC
              LIMIT 8'
        );

        $penjualanTerbaru = DB::select(
            "SELECT * FROM v_penjualan
              WHERE status = 'S'" . $filter . '
              ORDER BY waktu DESC
              LIMIT 8',
            $params
        );

        return view('kasir.dashboard', compact('hariIni', 'stokRendah', 'penjualanTerbaru'));
    }
}
