<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class FlowTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        if (DB::connection()->getDriverName() !== 'mysql') {
            $this->markTestSkipped('Uji alur membutuhkan MySQL/MariaDB dengan stored procedure.');
        }
    }

    private function loginAdmin(): void
    {
        $this->post('/login', [
            'username' => 'admin',
            'password' => 'admin123',
        ])->assertRedirect(route('admin.dashboard'));
    }

    public function test_halaman_utama_dan_dashboard(): void
    {
        $this->loginAdmin();

        $this->get('/')->assertRedirect(route('admin.dashboard'));
        $this->get('/admin')->assertOk();
        $this->get('/kasir')->assertOk();
        $this->get('/admin/data')->assertOk();
        $this->get('/admin/stok')->assertOk();
        $this->get('/admin/kartu-stok')->assertOk();
        $this->get('/admin/laporan')->assertOk();
        $this->get('/kasir/penjualan/baru')->assertOk();
    }

    public function test_alur_pengadaan_penerimaan_retur_penjualan(): void
    {
        $this->loginAdmin();

        // 1. Buat pengadaan untuk Kabel (barang id 5, stok awal 0).
        $response = $this->post('/admin/pengadaan', [
            'idvendor' => 1,
            'iduser' => 1,
            'ppn_persen' => 11,
            'catatan' => 'uji alur',
            'items' => [
                ['idbarang' => 5, 'jumlah' => 10, 'harga_satuan' => 3500],
            ],
        ]);
        $response->assertRedirect();
        $this->assertDatabaseHas('detail_pengadaan', ['idbarang' => 5, 'jumlah' => 10, 'harga_satuan' => 3500]);

        $idpengadaan = (int) DB::table('detail_pengadaan')
            ->where('idbarang', 5)
            ->orderByDesc('iddetail_pengadaan')
            ->value('idpengadaan');

        // 2. Terima seluruh pesanan.
        $response = $this->post("/admin/pengadaan/{$idpengadaan}/terima", [
            'iduser' => 1,
            'catatan' => 'terima uji',
            'items' => [
                ['idbarang' => 5, 'jumlah' => 10, 'harga_satuan' => 3500],
            ],
        ]);
        $response->assertRedirect();

        $idpenerimaan = (int) DB::table('detail_penerimaan')
            ->where('idbarang', 5)
            ->orderByDesc('iddetail_penerimaan')
            ->value('idpenerimaan');
        $dpid = (int) DB::table('detail_penerimaan')
            ->where('idpenerimaan', $idpenerimaan)
            ->where('idbarang', 5)
            ->value('iddetail_penerimaan');

        $this->assertSame(10, (int) DB::selectOne('SELECT fn_stok_barang(5) AS n')->n);
        $this->assertSame(3500, (int) DB::table('barang')->where('idbarang', 5)->value('harga'));

        // 3. Retur 2 unit ke vendor.
        $response = $this->post('/admin/retur', [
            'idpenerimaan' => $idpenerimaan,
            'iduser' => 1,
            'catatan' => 'retur uji',
            'items' => [
                ['iddetail_penerimaan' => $dpid, 'jumlah' => 2, 'alasan' => 'rusak'],
            ],
        ]);
        $response->assertRedirect();
        $this->assertSame(8, (int) DB::selectOne('SELECT fn_stok_barang(5) AS n')->n);

        // 4. Jual 2 unit dengan margin 10%, PPN 11%.
        $response = $this->post('/kasir/penjualan', [
            'iduser' => 2,
            'idmargin_penjualan' => 1,
            'ppn_persen' => 11,
            'diskon_persen' => 0,
            'metode_bayar' => 'Tunai',
            'jumlah_bayar' => 100000,
            'items' => [
                ['idbarang' => 5, 'jumlah' => 2],
            ],
        ]);
        $response->assertRedirect();

        $idpenjualan = (int) DB::table('penjualan')->orderByDesc('idpenjualan')->value('idpenjualan');
        $header = DB::table('penjualan')->where('idpenjualan', $idpenjualan)->first();

        $this->assertSame(7700, (int) $header->subtotal_nilai);
        $this->assertSame(847, (int) $header->ppn);
        $this->assertSame(8547, (int) $header->total_nilai);
        $this->assertSame(91453, (int) $header->kembalian);
        $this->assertSame(6, (int) DB::selectOne('SELECT fn_stok_barang(5) AS n')->n);
    }

    public function test_penjualan_melebihi_stok_ditolak(): void
    {
        $this->loginAdmin();

        $stokAwal = (int) DB::selectOne('SELECT fn_stok_barang(1) AS n')->n;

        $response = $this->from('/kasir/penjualan/baru')->post('/kasir/penjualan', [
            'iduser' => 2,
            'idmargin_penjualan' => 1,
            'ppn_persen' => 11,
            'diskon_persen' => 0,
            'metode_bayar' => 'Tunai',
            'jumlah_bayar' => 1000000,
            'items' => [
                ['idbarang' => 1, 'jumlah' => $stokAwal + 1],
            ],
        ]);

        $response->assertRedirect('/kasir/penjualan/baru');
        $response->assertSessionHas('error');
        $this->assertSame($stokAwal, (int) DB::selectOne('SELECT fn_stok_barang(1) AS n')->n);
    }

    public function test_terima_melebihi_sisa_ditolak(): void
    {
        $this->loginAdmin();

        $stokAwal = (int) DB::selectOne('SELECT fn_stok_barang(4) AS n')->n;

        $response = $this->from('/admin/pengadaan/2')->post('/admin/pengadaan/2/terima', [
            'iduser' => 1,
            'items' => [
                ['idbarang' => 4, 'jumlah' => 21, 'harga_satuan' => 45000],
            ],
        ]);

        $response->assertRedirect('/admin/pengadaan/2');
        $response->assertSessionHas('error');
        $this->assertSame($stokAwal, (int) DB::selectOne('SELECT fn_stok_barang(4) AS n')->n);
    }

    public function test_terima_sisa_po_menjadi_selesai(): void
    {
        $this->loginAdmin();

        $response = $this->post('/admin/pengadaan/2/terima', [
            'iduser' => 1,
            'items' => [
                ['idbarang' => 4, 'jumlah' => 20, 'harga_satuan' => 45000],
            ],
        ]);
        $response->assertRedirect();

        $this->assertSame('S', DB::table('pengadaan')->where('idpengadaan', 2)->value('status'));
        $this->assertSame(45, (int) DB::selectOne('SELECT fn_stok_barang(4) AS n')->n);
    }

    public function test_retur_melebihi_sisa_ditolak(): void
    {
        $this->loginAdmin();

        $stokAwal = (int) DB::selectOne('SELECT fn_stok_barang(1) AS n')->n;
        $dpid = (int) DB::table('detail_penerimaan')->where('idpenerimaan', 1)->where('idbarang', 1)->value('iddetail_penerimaan');

        $response = $this->from('/admin/retur/create?idpenerimaan=1')->post('/admin/retur', [
            'idpenerimaan' => 1,
            'iduser' => 1,
            'items' => [
                ['iddetail_penerimaan' => $dpid, 'jumlah' => 96, 'alasan' => 'uji'],
            ],
        ]);

        $response->assertRedirect('/admin/retur/create?idpenerimaan=1');
        $response->assertSessionHas('error');
        $this->assertSame($stokAwal, (int) DB::selectOne('SELECT fn_stok_barang(1) AS n')->n);
    }

    public function test_batal_penjualan_mengembalikan_stok(): void
    {
        $this->loginAdmin();

        $stokAwal = (int) DB::selectOne('SELECT fn_stok_barang(2) AS n')->n;

        $this->post('/admin/penjualan/3/batal')->assertRedirect('/admin/penjualan/3');

        $this->assertSame($stokAwal + 10, (int) DB::selectOne('SELECT fn_stok_barang(2) AS n')->n);
        $this->assertSame('B', DB::table('penjualan')->where('idpenjualan', 3)->value('status'));
    }

    public function test_batal_retur_mengembalikan_stok(): void
    {
        $this->loginAdmin();

        $stokOreo = (int) DB::selectOne('SELECT fn_stok_barang(1) AS n')->n;
        $stokAqua = (int) DB::selectOne('SELECT fn_stok_barang(2) AS n')->n;

        $this->post('/admin/retur/1/batal')->assertRedirect('/admin/retur/1');

        $this->assertSame($stokOreo + 5, (int) DB::selectOne('SELECT fn_stok_barang(1) AS n')->n);
        $this->assertSame($stokAqua + 2, (int) DB::selectOne('SELECT fn_stok_barang(2) AS n')->n);
        $this->assertSame('B', DB::table('retur')->where('idretur', 1)->value('status'));
    }

    public function test_master_crud_dan_kalkulator_diskon(): void
    {
        $this->loginAdmin();

        $this->post('/role', ['nama_role' => 'Uji Role', 'status' => 1])->assertRedirect('/role');
        $this->assertDatabaseHas('role', ['nama_role' => 'Uji Role', 'status' => 1]);

        $this->post('/satuan', ['nama_satuan' => 'Uji Satuan', 'status' => 1])->assertRedirect('/satuan');
        $this->assertDatabaseHas('satuan', ['nama_satuan' => 'Uji Satuan']);

        $this->post('/barang', [
            'nama' => 'Uji Barang',
            'jenis' => 'U',
            'idsatuan' => 1,
            'harga' => 1000,
            'status' => 1,
        ])->assertRedirect('/barang');

        $barang = DB::table('barang')->where('nama', 'Uji Barang')->first();
        $this->assertNotNull($barang);
        $this->assertSame(1000, (int) $barang->harga);
        $this->assertSame(0, (int) DB::selectOne('SELECT fn_stok_barang(?) AS n', [$barang->idbarang])->n);

        $this->put("/barang/{$barang->idbarang}", [
            'nama' => 'Uji Barang',
            'jenis' => 'U',
            'idsatuan' => 1,
            'harga' => 2000,
            'status' => 1,
        ])->assertRedirect('/barang');

        $this->assertSame(2000, (int) DB::table('barang')->where('idbarang', $barang->idbarang)->value('harga'));
        $this->assertDatabaseHas('log_harga_barang', [
            'idbarang' => $barang->idbarang,
            'harga_lama' => 1000,
            'harga_baru' => 2000,
        ]);

        $this->get('/barang?total=1000&persen=10')
            ->assertOk()
            ->assertSee('Diskon: Rp 100');
    }
}
