<?php

return [
    'required' => ':attribute wajib diisi.',
    'max' => [
        'string' => ':attribute maksimal :max karakter.',
        'numeric' => ':attribute maksimal :max.',
    ],
    'min' => [
        'string' => ':attribute minimal :min karakter.',
        'numeric' => ':attribute minimal :min.',
        'array' => ':attribute minimal :min item.',
    ],
    'integer' => ':attribute harus berupa angka bulat.',
    'numeric' => ':attribute harus berupa angka.',
    'between' => [
        'numeric' => ':attribute harus antara :min sampai :max.',
        'string' => ':attribute harus antara :min sampai :max karakter.',
    ],
    'in' => ':attribute harus salah satu dari: :values.',
    'exists' => ':attribute yang dipilih tidak valid.',
    'unique' => ':attribute sudah dipakai.',
    'date' => ':attribute bukan tanggal yang valid.',
    'after_or_equal' => ':attribute harus setelah atau sama dengan :date.',
    'array' => ':attribute harus berupa daftar.',
    'distinct' => ':attribute memiliki nilai yang sama (duplikat).',
    'attributes' => [
        'idvendor' => 'vendor',
        'iduser' => 'petugas',
        'idrole' => 'role',
        'idmargin_penjualan' => 'margin',
        'ppn_persen' => 'PPN',
        'diskon_persen' => 'diskon',
        'metode_bayar' => 'metode bayar',
        'jumlah_bayar' => 'jumlah bayar',
        'items' => 'daftar barang',
        'items.*.idbarang' => 'barang',
        'items.*.jumlah' => 'jumlah',
        'items.*.harga_satuan' => 'harga',
        'items.*.iddetail_penerimaan' => 'baris penerimaan',
        'items.*.alasan' => 'alasan',
    ],
];
