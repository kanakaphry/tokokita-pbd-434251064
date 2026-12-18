@extends('layouts.app')

@use('App\Support\Sel')

@section('judul', 'Kartu Stok')

@section('aksi')
    <a class="btn alt" href="{{ route('admin.stok.index') }}">&larr; Stok</a>
@endsection

@section('isi')
<form method="get" action="{{ route('admin.kartu.index') }}" class="filter-baris">
    <label>Barang
        <select name="idbarang">
            <option value="">Semua barang</option>
            @foreach ($barang as $b)
                <option value="{{ $b->id_barang }}" @selected((string) $idbarang === (string) $b->id_barang)>{{ $b->nama_barang }}</option>
            @endforeach
        </select>
    </label>
    <button type="submit" class="btn kecil">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <circle cx="11" cy="11" r="7"></circle>
            <path d="M20 20l-3.5-3.5"></path>
        </svg>
        Tampilkan
    </button>
</form>

<div class="wrap">
    <table>
        <thead>
            <tr><th>ID</th><th>Waktu</th><th>Barang</th><th>Jenis</th><th class="r">Masuk</th><th class="r">Keluar</th><th class="r">Stok</th><th>Referensi</th><th>Keterangan</th></tr>
        </thead>
        <tbody>
            @forelse ($baris as $b)
                <tr>
                    <td>{{ $b->id_kartu }}</td>
                    <td>{{ $b->waktu }}</td>
                    <td>{{ $b->barang }}</td>
                    <td>{{ $b->jenis_label }}</td>
                    <td class="r">{{ $b->masuk }}</td>
                    <td class="r">{{ $b->keluar }}</td>
                    <td class="r"><strong>{{ $b->stok }}</strong></td>
                    <td>#{{ $b->id_transaksi }}</td>
                    <td>{{ $b->keterangan }}</td>
                </tr>
            @empty
                <tr><td colspan="9" class="kosong">Belum ada mutasi stok.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
