@extends('layouts.app')

@use('App\Support\Sel')

@section('judul', 'Penerimaan Barang')

@section('isi')
<div class="wrap">
    <table>
        <thead>
            <tr><th>ID</th><th>Waktu</th><th>Pengadaan</th><th>Vendor</th><th>Diterima oleh</th><th class="r">Item</th><th class="r">Nilai</th><th>Status</th><th></th></tr>
        </thead>
        <tbody>
            @forelse ($baris as $b)
                <tr>
                    <td>#{{ $b->id_penerimaan }}</td>
                    <td>{{ $b->waktu }}</td>
                    <td><a href="{{ route('admin.pengadaan.show', $b->id_pengadaan) }}">#{{ $b->id_pengadaan }}</a></td>
                    <td>{{ $b->vendor }}</td>
                    <td>{{ $b->diterima_oleh }}</td>
                    <td class="r">{{ $b->jumlah_item }}</td>
                    <td class="r">{{ Sel::rupiah($b->subtotal) }}</td>
                    <td>{{ $b->status_label }}</td>
                    <td class="aksi"><a href="{{ route('admin.penerimaan.show', $b->id_penerimaan) }}">Detail</a></td>
                </tr>
            @empty
                <tr><td colspan="9" class="kosong">Belum ada penerimaan.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
