@extends('layouts.app')

@use('App\Support\Sel')

@section('judul', 'Stok Barang')

@section('aksi')
    @unless (request()->is('kasir*'))
        <div class="aksi-baris">
            <a class="btn alt" href="{{ route('admin.kartu.index') }}">Kartu stok</a>
            <a class="btn alt" href="{{ route('admin.harga.index') }}">Riwayat harga</a>
        </div>
    @endunless
@endsection

@section('isi')
<form method="get" action="{{ request()->is('kasir*') ? route('kasir.stok.index') : route('admin.stok.index') }}" class="filter-baris">
    <label>Cari <input type="search" name="q" value="{{ $q }}" placeholder="nama barang / satuan"></label>
    <label><input type="checkbox" name="low" value="1" @checked(request()->boolean('low'))> Hanya stok rendah</label>
    <button type="submit" class="btn kecil">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <circle cx="11" cy="11" r="7"></circle>
            <path d="M20 20l-3.5-3.5"></path>
        </svg>
        Cari
    </button>
</form>

<div class="wrap">
    <table>
        <thead>
            <tr>
                <th>Barang</th><th>Satuan</th><th class="r">Harga pokok</th>
                <th class="r">Stok</th><th class="r">Total diterima</th><th class="r">Total terjual</th><th class="r">Total retur</th><th>Status</th><th></th>
            </tr>
        </thead>
        <tbody>
            @forelse ($baris as $b)
                <tr>
                    <td>{{ $b->nama_barang }}</td>
                    <td>{{ $b->satuan }}</td>
                    <td class="r">{{ Sel::rupiah($b->harga) }}</td>
                    <td @class(['r', 'low' => $b->stok <= 0, 'warn' => $b->stok > 0 && $b->stok <= 5])>{{ $b->stok }}</td>
                    <td class="r">{{ $b->total_diterima }}</td>
                    <td class="r">{{ $b->total_terjual }}</td>
                    <td class="r">{{ $b->total_retur }}</td>
                    <td>{{ $b->status_label }}</td>
                    <td class="aksi">
                        @unless (request()->is('kasir*'))
                            <a href="{{ route('admin.kartu.index', ['idbarang' => $b->id_barang]) }}">Kartu</a>
                        @endunless
                    </td>
                </tr>
            @empty
                <tr><td colspan="9" class="kosong">Tidak ada barang yang cocok.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
