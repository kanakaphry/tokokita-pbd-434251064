<?php

namespace App\Support;

/**
 * Aturan akses berbasis role.
 *
 * Role yang dipakai:
 *   1 = Super Admin   : seluruh halaman admin + tampilan kasir + master + laporan + data mentah
 *   2 = Kasir         : tampilan kasir saja (transaksi, riwayat sendiri, cek stok)
 *   3 = Admin Gudang  : pengadaan, penerimaan, retur, stok, kartu stok, riwayat harga
 *   4 = Manager       : seluruh daftar/detail transaksi + stok + laporan (hanya baca)
 *   5 = OB            : nonaktif
 */
class Akses
{
    public const SUPER_ADMIN = 1;

    public const KASIR = 2;

    public const GUDANG = 3;

    public const MANAGER = 4;

    public const OB = 5;

    /** Semua role yang boleh masuk aplikasi. */
    public const AKTIF = [self::SUPER_ADMIN, self::KASIR, self::GUDANG, self::MANAGER];

    public static function id(): int
    {
        return (int) session('auth_role_id', 0);
    }

    public static function nama(): string
    {
        return (string) session('auth_role_name', 'User');
    }

    public static function superAdmin(): bool
    {
        return self::id() === self::SUPER_ADMIN;
    }

    public static function kasir(): bool
    {
        return self::id() === self::KASIR;
    }

    public static function gudang(): bool
    {
        return self::id() === self::GUDANG;
    }

    public static function manager(): bool
    {
        return self::id() === self::MANAGER;
    }

    /** Role yang boleh membuat/mengubah/membatalkan dokumen gudang. */
    public static function tulisGudang(): bool
    {
        return in_array(self::id(), [self::SUPER_ADMIN, self::GUDANG], true);
    }

    /** Role yang boleh melihat daftar/detail penjualan di halaman admin. */
    public static function lihatPenjualan(): bool
    {
        return in_array(self::id(), [self::SUPER_ADMIN, self::MANAGER], true);
    }

    /** Role yang boleh melihat laporan rekap. */
    public static function lihatLaporan(): bool
    {
        return in_array(self::id(), [self::SUPER_ADMIN, self::MANAGER], true);
    }

    public static function kelolaMaster(): bool
    {
        return self::superAdmin();
    }

    public static function lihatDataMentah(): bool
    {
        return self::superAdmin();
    }

    public static function batalPenjualan(): bool
    {
        return self::superAdmin();
    }

    /** Halaman pertama setelah login / saat membuka beranda. */
    public static function dashboardRoute(int $roleId): string
    {
        return $roleId === self::KASIR ? 'kasir.dashboard' : 'admin.dashboard';
    }
}
