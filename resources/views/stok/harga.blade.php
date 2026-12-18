@extends('layouts.app')

@use('App\Support\Sel')

@section('judul', 'Riwayat Harga Barang')

@section('aksi')
    <a class="btn alt" href="{{ route('admin.stok.index') }}">&larr; Stok</a>
@endsection

@section('isi')
<div class="wrap">
    <table>
        <thead>
            <tr><th>ID</th><th>Waktu</th><th>Barang</th><th class="r">Harga lama</th><th class="r">Harga baru</th><th>Sumber</th><th>Oleh</th></tr>
        </thead>
        <tbody>
            @forelse ($baris as $b)
                <tr>
                    <td>{{ $b->id_log }}</td>
                    <td>{{ $b->waktu }}</td>
                    <td>{{ $b->barang }}</td>
                    <td class="r">{{ Sel::rupiah($b->harga_lama) }}</td>
                    <td class="r"><strong>{{ Sel::rupiah($b->harga_baru) }}</strong></td>
                    <td>{{ $b->sumber }}</td>
                    <td>{{ $b->oleh }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="kosong">Belum ada perubahan harga.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
