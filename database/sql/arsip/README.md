# Arsip SQL Lama

File `01_db_penjualan_lengkap.sql` dan `02_tambahan.sql` adalah versi lama.
Jangan diimport lagi karena:

- pembagian database menjadi dua file;
- trigger validasi margin saat INSERT tidak ada di database live;
- stok tidak dihitung ulang dari seluruh mutasi;
- header penjualan tidak menyimpan snapshot margin;
- total/PPN/diskon tidak dihitung otomatis.

Gunakan file aktif di folder induk:

```text
database/sql/db_penjualan_full.sql
```

File aktif berisi skema, view, function, procedure, trigger, dan data contoh dalam satu file.
