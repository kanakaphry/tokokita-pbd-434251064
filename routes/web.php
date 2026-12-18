<?php

use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\BarangController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\KasirController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\MasterController;
use App\Http\Controllers\PenerimaanController;
use App\Http\Controllers\PengadaanController;
use App\Http\Controllers\PenjualanController;
use App\Http\Controllers\ReturController;
use App\Http\Controllers\StokController;
use Illuminate\Support\Facades\Route;

// Autentikasi
Route::get('/login', [LoginController::class, 'show'])->name('login');
Route::post('/login', [LoginController::class, 'login'])->name('login.attempt');
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

// Halaman awal mengarahkan ke login/dashboard sesuai sesi.
Route::get('/', HomeController::class)->name('home');
Route::redirect('/dashboard', '/admin');

/*
|--------------------------------------------------------------------------
| Area Admin
|--------------------------------------------------------------------------
| Super Admin (1), Admin Gudang (3), dan Manager (4) memakai halaman admin.
| Manager hanya membaca; pembuatan dan pembatalan dokumen dibatasi ke
| Super Admin dan Admin Gudang. Daftar penjualan hanya untuk Super Admin
| dan Manager.
*/
Route::middleware(['auth.custom', 'role:1,3,4'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/', AdminDashboardController::class)->name('dashboard');

        // Pengadaan
        Route::get('/pengadaan', [PengadaanController::class, 'index'])->name('pengadaan.index');
        Route::middleware('role:1,3')->group(function () {
            Route::get('/pengadaan/create', [PengadaanController::class, 'create'])->name('pengadaan.create');
            Route::post('/pengadaan', [PengadaanController::class, 'store'])->name('pengadaan.store');
        });
        Route::get('/pengadaan/{pengadaan}', [PengadaanController::class, 'show'])
            ->whereNumber('pengadaan')->name('pengadaan.show');
        Route::middleware('role:1,3')->group(function () {
            Route::post('/pengadaan/{pengadaan}/terima', [PengadaanController::class, 'terima'])
                ->whereNumber('pengadaan')->name('pengadaan.terima');
            Route::post('/pengadaan/{pengadaan}/batal', [PengadaanController::class, 'batal'])
                ->whereNumber('pengadaan')->name('pengadaan.batal');
        });

        // Penerimaan
        Route::get('/penerimaan', [PenerimaanController::class, 'index'])->name('penerimaan.index');
        Route::get('/penerimaan/{penerimaan}', [PenerimaanController::class, 'show'])
            ->whereNumber('penerimaan')->name('penerimaan.show');

        // Retur vendor
        Route::get('/retur', [ReturController::class, 'index'])->name('retur.index');
        Route::middleware('role:1,3')->group(function () {
            Route::get('/retur/create', [ReturController::class, 'create'])->name('retur.create');
            Route::post('/retur', [ReturController::class, 'store'])->name('retur.store');
        });
        Route::get('/retur/{retur}', [ReturController::class, 'show'])
            ->whereNumber('retur')->name('retur.show');
        Route::post('/retur/{retur}/batal', [ReturController::class, 'batal'])
            ->whereNumber('retur')->middleware('role:1,3')->name('retur.batal');

        // Penjualan: Manager boleh melihat, pembatalan hanya Super Admin.
        Route::middleware('role:1,4')->group(function () {
            Route::get('/penjualan', [PenjualanController::class, 'index'])->name('penjualan.index');
            Route::get('/penjualan/{penjualan}', [PenjualanController::class, 'show'])
                ->whereNumber('penjualan')->name('penjualan.show');
        });
        Route::post('/penjualan/{penjualan}/batal', [PenjualanController::class, 'batal'])
            ->whereNumber('penjualan')->middleware('role:1')->name('penjualan.batal');

        // Stok, kartu stok, riwayat harga (baca untuk ketiga role admin).
        Route::get('/stok', [StokController::class, 'index'])->name('stok.index');
        Route::get('/kartu-stok', [StokController::class, 'kartu'])->name('kartu.index');
        Route::get('/riwayat-harga', [StokController::class, 'harga'])->name('harga.index');
    });

// Laporan rekap: Super Admin dan Manager.
Route::middleware(['auth.custom', 'role:1,4'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan.index');
    });

// Data mentah (explorer database): hanya Super Admin.
Route::middleware(['auth.custom', 'role:1'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/data', DashboardController::class)->name('explorer');
    });

// Tampilan kasir: Super Admin juga boleh masuk untuk pengecekan.
Route::middleware(['auth.custom', 'role:1,2'])
    ->prefix('kasir')
    ->name('kasir.')
    ->group(function () {
        Route::get('/', KasirController::class)->name('dashboard');
        Route::get('/penjualan/baru', [PenjualanController::class, 'create'])->name('penjualan.create');
        Route::post('/penjualan', [PenjualanController::class, 'store'])->name('penjualan.store');
        Route::get('/penjualan', [PenjualanController::class, 'index'])->name('penjualan.index');
        Route::get('/penjualan/{penjualan}', [PenjualanController::class, 'show'])
            ->whereNumber('penjualan')->name('penjualan.show');
        Route::get('/stok', [StokController::class, 'index'])->name('stok.index');
    });

// Master data hanya untuk Super Admin.
Route::middleware(['auth.custom', 'role:1'])->group(function () {
    foreach (array_keys(config('master')) as $nama) {
        Route::resource($nama, $nama === 'barang' ? BarangController::class : MasterController::class)->except('show');
    }
});
