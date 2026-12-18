# Toko Kita

Aplikasi penjualan sederhana dengan Laravel + MySQL/MariaDB.

Repository: <https://github.com/kanakaphry/tokokita-pbd-434251064>

## Mulai Cepat

1. Import **satu file** database:
   ```bash
   mysql -u root < database/sql/db_penjualan_full.sql
   ```
2. Sesuaikan `.env` (lihat `.env.example`).
3. Jalankan:
   ```bash
   php artisan serve
   ```
4. Buka `http://127.0.0.1:8000`; Anda akan diarahkan ke `/login`.

Jangan jalankan `php artisan migrate`; tabel sudah dibuat oleh file SQL.

## Login

| Username | Password | Role |
|---|---|---|
| `admin` | `admin123` | Super Admin |
| `kasir` | `kasir123` | Kasir |
| `gudang` | `gudang123` | Admin Gudang |
| `manager` | `manager123` | Manager |

- Super Admin: semua halaman `/admin`, master data, laporan, data mentah, dan `/kasir`.
- Admin Gudang: pengadaan, penerimaan, retur, stok, kartu stok, dan riwayat harga.
- Manager: hanya membaca daftar/detail transaksi, stok, dan laporan.
- Kasir: hanya `/kasir`; riwayat penjualan dibatasi ke transaksi miliknya sendiri.
- Role `OB` (idrole 5) dinonaktifkan dan tidak bisa login.
- Tidak ada register publik; Super Admin membuat user baru lewat menu **User**.
- Logout tersedia di sidebar.

Ganti password default sebelum dipakai sungguhan.

## Tampilan

- `/admin` — dashboard dan halaman operasional; menu tampil sesuai role.
- `/kasir` — transaksi penjualan, riwayat sendiri, cek stok.
- `/login` — halaman masuk.
- `/admin/data` — data mentah semua view (tidak tampil di sidebar; hanya Super Admin lewat URL langsung).
- `/admin/laporan` — rekap; tampil untuk Super Admin dan Manager.

## Dokumentasi Lengkap

Baca [`PANDUAN.md`](PANDUAN.md) untuk:

- alur bisnis yang benar;
- rumus harga jual, diskon, dan PPN;
- daftar function, procedure, dan trigger;
- cara backup, import, dan menjalankan test.

File database aktif:

```text
database/sql/db_penjualan_full.sql
```

File SQL lama ada di `database/sql/arsip/` dan tidak dipakai lagi.
