<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    private const BATAS = 200;

    private const BAGIAN = [
        'Master data' => [
            'role' => ['Role', 'v_role', null],
            'user' => ['User', 'v_user', null],
            'satuan' => ['Satuan', 'v_satuan', 'aktif'],
            'vendor' => ['Vendor', 'v_vendor', 'aktif'],
            'barang' => ['Barang', 'v_barang', 'aktif'],
            'margin' => ['Margin penjualan', 'v_margin_penjualan', 'aktif'],
        ],
        'Stok' => [
            'stok' => ['Stok barang', 'v_stok_barang', null],
            'kartu' => ['Kartu stok', 'v_kartu_stok', null],
            'harga' => ['Riwayat harga barang', 'v_log_harga_barang', null],
        ],
        'Pengadaan & penerimaan' => [
            'pengadaan' => ['Pengadaan', 'v_pengadaan', null],
            'dpengadaan' => ['Detail pengadaan', 'v_detail_pengadaan', null],
            'terima' => ['Penerimaan', 'v_penerimaan', null],
            'dterima' => ['Detail penerimaan', 'v_detail_penerimaan', null],
            'retur' => ['Retur', 'v_retur', null],
            'dretur' => ['Detail retur', 'v_detail_retur', null],
        ],
        'Penjualan' => [
            'jual' => ['Penjualan', 'v_penjualan', null],
            'djual' => ['Detail penjualan', 'v_detail_penjualan', null],
        ],
    ];

    public function __invoke()
    {
        $ringkasan = DB::selectOne('SELECT * FROM v_dashboard_ringkasan');
        $grup = [];

        foreach (self::BAGIAN as $namaGrup => $tabel) {
            foreach ($tabel as $kunci => [$nama, $view, $jenis]) {
                $grup[$namaGrup][$kunci] = [
                    'nama' => $nama,
                    'view' => $view,
                    'jenis' => $jenis,
                    'jumlah' => DB::selectOne("SELECT COUNT(*) AS n FROM `$view`")->n,
                    'baris' => DB::select("SELECT * FROM `$view` ORDER BY 1 DESC LIMIT " . self::BATAS),
                ];
            }
        }

        return view('dashboard', [
            'ringkasan' => $ringkasan,
            'grup' => $grup,
            'batas' => self::BATAS,
        ]);
    }
}
