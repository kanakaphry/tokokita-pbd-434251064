<?php
return [

    'role' => [
        'judul' => 'Role',
        'tabel' => 'role',
        'kunci' => 'idrole',
        'view' => 'v_role',
        'unik' => 'nama_role',
        'form' => [
            'nama_role' => ['label' => 'Nama role', 'tipe' => 'text', 'aturan' => 'required|max:100'],
            'status' => [
                'label' => 'Status', 'tipe' => 'select', 'aturan' => 'required|in:0,1',
                'opsi' => [1 => 'Aktif', 0 => 'Nonaktif'], 'awal' => 1,
            ],
        ],
    ],

    'user' => [
        'judul' => 'User',
        'tabel' => 'user',
        'kunci' => 'iduser',
        'view' => 'v_user',
        'unik' => 'username',
        'form' => [
            'username' => ['label' => 'Username', 'tipe' => 'text', 'aturan' => 'required|max:45'],
            // password: wajib saat tambah, boleh kosong saat ubah (otomatis di-hash)
            'password' => ['label' => 'Password', 'tipe' => 'password', 'aturan' => 'max:72'],
            'idrole' => [
                'label' => 'Role', 'tipe' => 'select', 'aturan' => 'required|integer',
                'sql' => 'SELECT id_role, nama_role FROM v_role WHERE status = 1 ORDER BY nama_role',
            ],
            'status' => [
                'label' => 'Status', 'tipe' => 'select', 'aturan' => 'required|in:0,1',
                'opsi' => [1 => 'Aktif', 0 => 'Nonaktif'], 'awal' => 1,
            ],
        ],
    ],

    'satuan' => [
        'judul' => 'Satuan',
        'tabel' => 'satuan',
        'kunci' => 'idsatuan',
        'view' => 'v_satuan',
        'unik' => 'nama_satuan',
        'form' => [
            'nama_satuan' => ['label' => 'Nama satuan', 'tipe' => 'text', 'aturan' => 'required|max:45'],
            'status' => [
                'label' => 'Status', 'tipe' => 'select', 'aturan' => 'required|in:0,1',
                'opsi' => [1 => 'Aktif', 0 => 'Nonaktif'], 'awal' => 1,
            ],
        ],
    ],

    'vendor' => [
        'judul' => 'Vendor',
        'tabel' => 'vendor',
        'kunci' => 'idvendor',
        'view' => 'v_vendor',
        'unik' => 'nama_vendor',
        'form' => [
            'nama_vendor' => ['label' => 'Nama vendor', 'tipe' => 'text', 'aturan' => 'required|max:100'],
            'badan_hukum' => [
                'label' => 'Badan hukum', 'tipe' => 'select', 'aturan' => 'nullable|in:Y,N',
                'opsi' => ['' => 'Tidak diisi', 'Y' => 'Ya', 'N' => 'Bukan'],
            ],
            'status' => [
                'label' => 'Status', 'tipe' => 'select', 'aturan' => 'required|in:A,N',
                'opsi' => ['A' => 'Aktif', 'N' => 'Nonaktif'], 'awal' => 'A',
            ],
        ],
    ],

    // Tambah & ubah barang memakai stored procedure (lihat BarangController)
    'barang' => [
        'judul' => 'Barang',
        'tabel' => 'barang',
        'kunci' => 'idbarang',
        'view' => 'v_barang',
        'unik' => 'nama',
        'tambahan' => 'master.diskon', // kalkulator diskon di atas tabel
        'daftar' => '
            SELECT b.id_barang, b.nama_barang, b.jenis, b.satuan, b.harga, s.stok, s.total_terjual, s.total_diterima, s.total_retur, b.status
            FROM v_barang b
            JOIN v_stok_barang s ON s.id_barang = b.id_barang
            ORDER BY b.id_barang DESC
        ',
        'form' => [
            'nama' => ['label' => 'Nama barang', 'tipe' => 'text', 'aturan' => 'required|max:45'],
            'jenis' => ['label' => 'Jenis (1 huruf)', 'tipe' => 'text', 'aturan' => 'nullable|max:1'],
            'idsatuan' => [
                'label' => 'Satuan', 'tipe' => 'select', 'aturan' => 'required|integer',
                'sql' => 'SELECT id_satuan, nama_satuan FROM v_satuan WHERE status = 1 ORDER BY nama_satuan',
            ],
            'harga' => [
                'label' => 'Harga pokok (Rp)', 'tipe' => 'number', 'aturan' => 'required|integer|min:0',
                'awal' => 0, 'atribut' => ['min' => 0],
            ],
            'status' => [
                'label' => 'Status', 'tipe' => 'select', 'aturan' => 'required|in:0,1',
                'opsi' => [1 => 'Aktif', 0 => 'Nonaktif'], 'awal' => 1,
            ],
        ],
    ],

    'margin' => [
        'judul' => 'Margin penjualan',
        'tabel' => 'margin_penjualan',
        'kunci' => 'idmargin_penjualan',
        'view' => 'v_margin_penjualan',
        'unik' => 'persen',
        'form' => [
            'persen' => [
                'label' => 'Persen (%)', 'tipe' => 'number', 'aturan' => 'required|numeric|between:0,100',
                'atribut' => ['step' => 'any'],
            ],
            'iduser' => [
                'label' => 'Dibuat oleh', 'tipe' => 'select', 'aturan' => 'required|integer',
                'sql' => 'SELECT id_user, username FROM v_user WHERE status = 1 ORDER BY username',
            ],
            'status' => [
                'label' => 'Status', 'tipe' => 'select', 'aturan' => 'required|in:0,1',
                'opsi' => [1 => 'Aktif', 0 => 'Nonaktif'], 'awal' => 1,
            ],
        ],
    ],

];
