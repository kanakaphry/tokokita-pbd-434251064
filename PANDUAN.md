# Toko Kita - Panduan Lengkap

Sistem penjualan sederhana berbasis Laravel + MySQL/MariaDB. Database, view, function, stored procedure, trigger, dan data contoh sudah digabung dalam **satu file SQL**.

## 1. Kebutuhan

- PHP 8.3 atau lebih baru
- Composer
- MySQL / MariaDB (XAMPP MariaDB 10.4 sudah cukup)
- Extension `pdo_mysql` aktif

## 2. Cara memasang

1. Letakkan folder proyek di `htdocs`, misalnya `C:\xampp\htdocs\tokokitaaa\tokokita-laravel\project_pbd`.
2. Sesuaikan `.env`:
   ```env
   APP_NAME="Toko Kita"
   APP_URL=http://localhost:8000
   APP_TIMEZONE=Asia/Jakarta
   APP_LOCALE=id

   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=db_penjualan
   DB_USERNAME=root
   DB_PASSWORD=

   SESSION_DRIVER=file
   CACHE_STORE=file
   QUEUE_CONNECTION=sync
   ```
3. Import **satu file** database:
   ```bash
   mysql -u root < database/sql/db_penjualan_full.sql
   ```
   Atau lewat phpMyAdmin: pilih tab Import, pilih `database/sql/db_penjualan_full.sql`.
   File ini membuat ulang database `db_penjualan` dari nol (drop + create + data contoh).
4. Jalankan:
   ```bash
   php artisan serve
   ```
5. Buka `http://127.0.0.1:8000`; Anda akan diarahkan ke halaman login `/login`.

**Jangan jalankan `php artisan migrate`.** Tabel dibuat oleh file SQL, bukan migration Laravel.

File lama `01_db_penjualan_lengkap.sql` dan `02_tambahan.sql` sudah dipindahkan ke `database/sql/arsip/`. Jangan diimport lagi.

## 3. Login dan Role

Aplikasi memakai login. Semua halaman admin/kasir dilindungi middleware `auth.custom` dan `role`.

### Akun default

| Username | Password | Role | Akses utama |
|---|---|---|---|
| `admin` | `admin123` | Super Admin | Semua `/admin`, master data, laporan, data mentah, `/kasir` |
| `kasir` | `kasir123` | Kasir | Hanya `/kasir` (POS, riwayat sendiri, stok) |
| `gudang` | `gudang123` | Admin Gudang | Pengadaan, penerimaan, retur, stok, kartu stok, riwayat harga |
| `manager` | `manager123` | Manager | Baca semua transaksi, stok, dan laporan |

Akun lama tetap ada dan ikut role baru: `Kanaka`/`admin` → Super Admin, `NAKA` → Admin Gudang, `N` → Manager. Akun `A` memakai role OB yang sekarang nonaktif. Password akun lama bisa diubah lewat menu **User**.

**Ganti password default sebelum dipakai sungguhan.**

### Aturan akses

- Belum login → semua halaman admin/kasir diarahkan ke `/login`.
- Super Admin (`idrole = 1`) → seluruh halaman `/admin`, master data, laporan, `/admin/data`, dan `/kasir`.
- Admin Gudang (`idrole = 3`) → `/admin` serta pengadaan, penerimaan, retur, stok, kartu stok, riwayat harga. Boleh membuat/menerima/membatalkan dokumen gudang. Tidak boleh masuk penjualan, laporan, master, atau data mentah.
- Manager (`idrole = 4`) → hanya membaca dashboard, daftar/detail transaksi, stok, kartu stok, riwayat harga, dan laporan. Semua create/update/cancel ditolak.
- Kasir (`idrole = 2`) → hanya `/kasir`. Riwayat penjualan difilter ke transaksi miliknya sendiri; struk kasir lain tidak bisa dibuka lewat URL langsung.
- OB (`idrole = 5`) → role nonaktif, login ditolak.
- Pembatalan penjualan hanya untuk Super Admin. Pembatalan PO, penerimaan, dan retur untuk Super Admin dan Admin Gudang.
- Logout tersedia di bagian bawah sidebar.
- Transaksi memakai `iduser` dari user yang login, bukan dari dropdown form. Dropdown “Petugas/Kasir” diganti menjadi username yang sedang login (read-only).

### Matriks halaman per role

| Halaman | Super Admin | Admin Gudang | Manager | Kasir |
|---|---|---|---|---|
| Dashboard `/admin` | ✔ | ✔ | ✔ | ✖ |
| Pengadaan lihat | ✔ | ✔ | ✔ | ✖ |
| Pengadaan buat/terima/batal | ✔ | ✔ | ✖ | ✖ |
| Penerimaan lihat | ✔ | ✔ | ✔ | ✖ |
| Retur lihat | ✔ | ✔ | ✔ | ✖ |
| Retur buat/batal | ✔ | ✔ | ✖ | ✖ |
| Penjualan lihat | ✔ | ✖ | ✔ | ✔ (milik sendiri) |
| Penjualan buat | ✔ | ✖ | ✖ | ✔ |
| Batal penjualan | ✔ | ✖ | ✖ | ✖ |
| Stok / kartu / riwayat harga | ✔ | ✔ | ✔ | ✔ (stok saja) |
| Laporan | ✔ | ✖ | ✔ | ✖ |
| Master data | ✔ | ✖ | ✖ | ✖ |
| Data mentah | ✔ (URL) | ✖ | ✖ | ✖ |

### Register

Tidak ada register publik. User baru dibuat oleh Super Admin melalui menu **User** (`/user`). Ini mencegah orang luar membuat akun sendiri.

## 4. Alur Bisnis yang Benar

1. **Master data**
   Role, user, satuan, vendor, barang, dan margin penjualan.
   `barang.harga` adalah **harga pokok** (harga beli terakhir).

2. **Pengadaan**
   Buat PO ke vendor: detail barang, jumlah, harga beli, PPN.
   Status `P` = pending/proses, `S` = selesai, `B` = batal.
   Total PO dihitung otomatis dari detail + PPN.

3. **Penerimaan**
   Barang datang terhadap PO. Jumlah terima tidak boleh melebihi sisa PO.
   Stok masuk ke `kartu_stok`, harga pokok barang diperbarui dari harga terima, dan status PO menjadi `S` jika semua barang sudah diterima.
   Penerimaan boleh sebagian; sisa PO tetap bisa diterima lagi.

4. **Retur vendor**
   Retur dilakukan terhadap detail penerimaan. Jumlah retur tidak boleh melebihi jumlah diterima yang belum diretur.
   Stok keluar dari `kartu_stok` dan nilai retur dihitung dari harga terima.

5. **Penjualan**
   Kasir memilih margin yang aktif. Harga jual dihitung otomatis:
   ```text
   harga jual = harga pokok x (1 + margin%)
   ```
   Sistem memeriksa stok, mencatat detail, mengurangi stok, lalu menghitung:
   ```text
   subtotal = jumlah x harga jual
   diskon   = fn_hitung_diskon(subtotal, diskon%)
   PPN      = (subtotal - diskon) x ppn%
   total    = subtotal - diskon + PPN
   ```
   Margin, harga pokok, diskon, dan PPN disimpan sebagai snapshot di transaksi supaya laporan lama tidak berubah saat master diubah.

6. **Kartu stok**
   Setiap mutasi (masuk, jual, retur, koreksi) tercatat dengan saldo berjalan.
   Saldo akhir = total masuk - total keluar.

7. **Laporan**
   Omzet, pendapatan setelah diskon, HPP, laba kotor, pembelian, retur, penjualan harian, dan barang terlaris.

## 5. Aturan Perhitungan

- Margin penjualan adalah **daftar pilihan** (10%, 15%, 20%, 25%, 30%), bukan satu setting global.
- Diskon penjualan memakai `fn_hitung_diskon(total, persen)`.
- PPN default 11%, dihitung **setelah diskon**.
- Pembayaran tidak boleh kurang dari total; kembalian dihitung otomatis.
- Harga jual tidak boleh di bawah harga pokok (dicek trigger).
- Stok tidak boleh negatif (dicek trigger + procedure).

## 6. Function, Procedure, Trigger Utama

### Function
- `fn_hitung_diskon(total, persen)` — menghitung nilai diskon dan memvalidasi 0–100%.
- `fn_harga_jual(harga_pokok, margin)` — menghitung harga jual setelah margin.
- `fn_stok_barang(idbarang)` — saldo stok dari kartu stok.
- `fn_total_terjual(idbarang)` — total qty terjual (hanya penjualan selesai).
- `fn_total_diterima(idbarang)`, `fn_total_retur(idbarang)` — total penerimaan/retur.
- `fn_sisa_pengadaan(idpengadaan, idbarang)` — sisa PO yang belum diterima.
- `fn_sisa_retur(iddetail_penerimaan)` — sisa yang masih bisa diretur.

### Procedure
- `sp_tambah_barang`, `sp_ubah_barang`, `sp_update_harga_barang` — master barang.
- `sp_buat_pengadaan`, `sp_tambah_detail_pengadaan` — PO + detail.
- `sp_buat_penerimaan`, `sp_tambah_detail_penerimaan`, `sp_finalisasi_penerimaan`, `sp_terima_pengadaan` — penerimaan.
- `sp_buat_retur`, `sp_tambah_detail_retur`, `sp_finalisasi_retur` — retur vendor.
- `sp_buat_penjualan`, `sp_tambah_detail_penjualan`, `sp_finalisasi_penjualan` — penjualan.
- `sp_batalkan_pengadaan`, `sp_batalkan_penjualan`, `sp_batalkan_retur` — pembatalan dengan pengembalian stok.
- `sp_recalc_pengadaan`, `sp_recalc_penerimaan`, `sp_recalc_retur`, `sp_recalc_penjualan` — hitung ulang total header.

### Trigger
- Validasi margin 0–100% saat insert dan update.
- Validasi harga/status barang.
- Log perubahan harga barang (`log_harga_barang`).
- Hitung subtotal detail pengadaan/penerimaan/penjualan/retur.
- Hitung ulang total header setiap detail berubah.
- Cegah jumlah terima melebihi PO.
- Cegah jual melebihi stok dan harga jual di bawah harga pokok.
- Cegah retur melebihi sisa.
- Catat mutasi ke `kartu_stok` dan jaga saldo tidak negatif.
- Cegah detail transaksi diubah/dihapus; koreksi lewat pembatalan atau retur.

## 7. Struktur File Penting

```text
app/Http/Controllers/
  LoginController.php            login, logout, sesi user
  AdminDashboardController.php
  KasirController.php
  PengadaanController.php
  PenerimaanController.php
  ReturController.php
  PenjualanController.php
  StokController.php
  LaporanController.php
  MasterController.php
  BarangController.php
app/Http/Middleware/
  AuthenticateUser.php         cek sesi + status user/role
  EnsureRole.php               batasi role per halaman
app/Support/
  Akses.php                    aturan role: siapa boleh menulis, melihat, membatalkan
bootstrap/app.php              alias middleware auth.custom dan role
config/master.php              daftar menu master + validasi
database/sql/db_penjualan_full.sql   SATU file database
database/backup/               backup database lama
resources/views/auth/login.blade.php  halaman login
resources/views/errors/403.blade.php  halaman akses ditolak
resources/views/admin/         dashboard admin
resources/views/kasir/         dashboard kasir
resources/views/pengadaan/     PO
resources/views/penerimaan/    penerimaan
resources/views/retur/         retur vendor
resources/views/penjualan/     POS + struk
resources/views/stok/          stok, kartu stok, riwayat harga
resources/views/laporan/       laporan
```

## 8. Data Contoh

File SQL sudah berisi data contoh yang mengikuti alur lengkap:

- 2 PO diterima (satu penuh, satu sebagian), 1 PO masih pending.
- 1 retur vendor.
- 3 penjualan dengan margin, diskon, dan PPN berbeda.
- Stok akhir: OREO 85, Aqua 83, Beras 25, Penggaris 50, Pepsodent 47, Ciptaden 50.
- Kartu stok dan riwayat harga terisi dari transaksi, bukan data manual.

Untuk database kosong, hapus bagian **6. DATA CONTOH** di file SQL sebelum import. Master minimal (role, user, satuan, vendor, margin) tetap harus diisi lewat aplikasi.

## 9. Backup dan Uji

Backup database lama tersimpan di:

```text
database/backup/db_penjualan_20261124_212027.sql
```

Database uji `db_penjualan_v2` dipakai untuk automated test. Jalankan:

```bash
php artisan test --configuration=phpunit.mysql.xml --testsuite=Feature
```

Test mencakup:

- tamu diarahkan ke login
- login Super Admin, Kasir, Admin Gudang, dan Manager
- password salah ditolak
- Kasir tidak bisa membuka halaman Admin
- Admin Gudang tidak bisa membuka penjualan, laporan, master, kasir, dan data mentah
- Manager hanya bisa membaca; create/update/cancel ditolak
- Kasir hanya melihat riwayat penjualan miliknya sendiri
- logout menghapus sesi
- role OB ditolak
- Super Admin membuat user Kasir baru, lalu user tersebut bisa login
- halaman utama/admin/kasir
- alur pengadaan → penerimaan → retur → penjualan
- penerimaan sisa PO (sebagian) sampai PO selesai
- penjualan melebihi stok ditolak
- penerimaan melebihi sisa PO ditolak
- retur melebihi sisa ditolak
- pembatalan penjualan mengembalikan stok
- pembatalan retur mengembalikan stok
- CRUD master + kalkulator diskon

Jumlah test: 20, dengan 180 assertion.

## 10. Catatan

- Aplikasi memakai query SQL dan stored procedure, bukan Eloquent.
- Login memakai sesi Laravel dan `Hash::check` terhadap tabel `user`.
- Tidak ada register publik; user baru dibuat Super Admin melalui `/user`.
- Akun default `admin/admin123`, `kasir/kasir123`, `gudang/gudang123`, dan `manager/manager123` harus diganti untuk penggunaan nyata.
- Menu **Data Mentah** disembunyikan dari sidebar; route `/admin/data` tetap aktif khusus Super Admin lewat URL langsung.
- Menu **Laporan** tampil untuk Super Admin dan Manager; role lain tidak bisa membuka `/admin/laporan`.
- Scrollbar sidebar disembunyikan; menu tetap bisa digeser jika layar pendek.
- Tabel `user` adalah tabel aplikasi, bukan tabel `users` bawaan Laravel. Jangan jalankan migration.
- Jika muncul error `Route [kasir.stok] not defined`, jalankan `php artisan route:clear` dan `php artisan view:clear`.
- Jika mengubah SQL, import ulang file SQL atau jalankan ulang procedure/trigger yang berubah.
