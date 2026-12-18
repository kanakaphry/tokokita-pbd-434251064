<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        if (DB::connection()->getDriverName() !== 'mysql') {
            $this->markTestSkipped('Uji login membutuhkan MySQL/MariaDB.');
        }
    }

    public function test_guest_dialihkan_ke_login(): void
    {
        $this->get('/')->assertRedirect(route('login'));
        $this->get('/admin')->assertRedirect(route('login'));
        $this->get('/kasir')->assertRedirect(route('login'));
        $this->get('/barang')->assertRedirect(route('login'));
    }

    public function test_login_admin_dan_akses_admin(): void
    {
        $this->post('/login', [
            'username' => 'admin',
            'password' => 'admin123',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertSame(1, (int) session('auth_role_id'));

        $this->get('/admin')->assertOk();
        $this->get('/kasir')->assertOk(); // Admin boleh masuk tampilan kasir
        $this->get('/admin/data')->assertOk();
        $this->get('/barang')->assertOk();
    }

    public function test_login_kasir_dan_batas_akses(): void
    {
        $this->post('/login', [
            'username' => 'kasir',
            'password' => 'kasir123',
        ])->assertRedirect(route('kasir.dashboard'));

        $this->assertSame(2, (int) session('auth_role_id'));

        $this->get('/kasir')->assertOk();
        $this->get('/kasir/penjualan/baru')->assertOk();

        $this->get('/admin')->assertForbidden();
        $this->get('/admin/pengadaan')->assertForbidden();
        $this->get('/barang')->assertForbidden();
    }

    public function test_login_password_salah_ditolak(): void
    {
        $response = $this->from('/login')->post('/login', [
            'username' => 'admin',
            'password' => 'salah',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHas('error');
    }

    public function test_logout_menghapus_sesi(): void
    {
        $this->post('/login', [
            'username' => 'admin',
            'password' => 'admin123',
        ])->assertRedirect(route('admin.dashboard'));

        $this->post('/logout')->assertRedirect(route('login'));

        $this->assertNull(session('auth_user_id'));
        $this->get('/admin')->assertRedirect(route('login'));
    }

    public function test_admin_bisa_membuat_user_kasir_baru_lalu_login(): void
    {
        $this->post('/login', [
            'username' => 'admin',
            'password' => 'admin123',
        ])->assertRedirect(route('admin.dashboard'));

        $this->post('/user', [
            'username' => 'ujikasir2',
            'password' => 'rahasia123',
            'idrole' => 2,
            'status' => 1,
        ])->assertRedirect('/user');

        $user = DB::table('user')->where('username', 'ujikasir2')->first();
        $this->assertNotNull($user);
        $this->assertTrue(Hash::check('rahasia123', $user->password));

        $this->post('/logout')->assertRedirect(route('login'));

        $this->post('/login', [
            'username' => 'ujikasir2',
            'password' => 'rahasia123',
        ])->assertRedirect(route('kasir.dashboard'));
    }

    public function test_login_gudang_dan_batas_akses(): void
    {
        $this->post('/login', [
            'username' => 'gudang',
            'password' => 'gudang123',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertSame(3, (int) session('auth_role_id'));

        $this->get('/admin')->assertOk();
        $this->get('/admin/pengadaan')->assertOk();
        $this->get('/admin/pengadaan/create')->assertOk();
        $this->get('/admin/pengadaan/1')->assertOk();
        $this->get('/admin/penerimaan')->assertOk();
        $this->get('/admin/penerimaan/1')->assertOk();
        $this->get('/admin/retur')->assertOk();
        $this->get('/admin/retur/1')->assertOk();
        $this->get('/admin/stok')->assertOk();
        $this->get('/admin/kartu-stok')->assertOk();
        $this->get('/admin/riwayat-harga')->assertOk();

        $this->get('/admin/penjualan')->assertForbidden();
        $this->get('/admin/penjualan/1')->assertForbidden();
        $this->get('/admin/laporan')->assertForbidden();
        $this->get('/admin/data')->assertForbidden();
        $this->get('/barang')->assertForbidden();
        $this->get('/kasir')->assertForbidden();
    }

    public function test_login_manager_hanya_boleh_membaca(): void
    {
        $this->post('/login', [
            'username' => 'manager',
            'password' => 'manager123',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertSame(4, (int) session('auth_role_id'));

        $this->get('/admin')->assertOk();
        $this->get('/admin/pengadaan')->assertOk();
        $this->get('/admin/pengadaan/1')->assertOk();
        $this->get('/admin/penerimaan')->assertOk();
        $this->get('/admin/penerimaan/1')->assertOk();
        $this->get('/admin/retur')->assertOk();
        $this->get('/admin/retur/1')->assertOk();
        $this->get('/admin/penjualan')->assertOk();
        $this->get('/admin/penjualan/1')->assertOk();
        $this->get('/admin/stok')->assertOk();
        $this->get('/admin/kartu-stok')->assertOk();
        $this->get('/admin/riwayat-harga')->assertOk();
        $this->get('/admin/laporan')->assertOk();

        $this->get('/admin/pengadaan/create')->assertForbidden();
        $this->post('/admin/pengadaan', [])->assertForbidden();
        $this->post('/admin/pengadaan/1/terima', [])->assertForbidden();
        $this->get('/admin/retur/create')->assertForbidden();
        $this->post('/admin/retur/1/batal')->assertForbidden();
        $this->post('/admin/penjualan/1/batal')->assertForbidden();
        $this->get('/admin/data')->assertForbidden();
        $this->get('/barang')->assertForbidden();
        $this->get('/kasir')->assertForbidden();
    }

    public function test_kasir_hanya_melihat_riwayat_milik_sendiri(): void
    {
        $this->post('/login', [
            'username' => 'kasir',
            'password' => 'kasir123',
        ])->assertRedirect(route('kasir.dashboard'));

        $this->get('/kasir/penjualan')->assertOk();

        $baris = $this->get('/kasir/penjualan')->viewData('baris');
        $this->assertIsArray($baris);

        foreach ($baris as $row) {
            $this->assertSame('kasir', $row->kasir);
        }

        $this->get('/kasir/penjualan/1')->assertForbidden();
    }

    public function test_role_ob_ditolak(): void
    {
        $username = 'ujiob_' . uniqid();

        DB::table('user')->insert([
            'username' => $username,
            'password' => Hash::make('ob123456'),
            'idrole' => 5,
            'status' => 1,
        ]);

        $response = $this->from('/login')->post('/login', [
            'username' => $username,
            'password' => 'ob123456',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHas('error');
        $this->assertNull(session('auth_user_id'));
    }
}
