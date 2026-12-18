@extends('layouts.app')

@use('App\Support\Sel')
@use('App\Support\Akses')

@section('judul', 'Retur Vendor')

@section('aksi')
    @if (Akses::tulisGudang())
        <a class="btn" href="{{ route('admin.retur.create') }}">+ Retur Baru</a>
    @endif
@endsection

@section('isi')
<div class="wrap">
    <table>
        <thead>
            <tr><th>ID</th><th>Waktu</th><th>Penerimaan</th><th>Vendor</th><th>Dibuat oleh</th><th class="r">Item</th><th class="r">Nilai</th><th>Status</th><th></th></tr>
        </thead>
        <tbody>
            @forelse ($baris as $b)
                <tr>
                    <td>#{{ $b->id_retur }}</td>
                    <td>{{ $b->waktu }}</td>
                    <td><a href="{{ route('admin.penerimaan.show', $b->id_penerimaan) }}">#{{ $b->id_penerimaan }}</a></td>
                    <td>{{ $b->vendor }}</td>
                    <td>{{ $b->dibuat_oleh }}</td>
                    <td class="r">{{ $b->jumlah_item }}</td>
                    <td class="r">{{ Sel::rupiah($b->total) }}</td>
                    <td>{{ $b->status_label }}</td>
                    <td class="aksi"><a href="{{ route('admin.retur.show', $b->id_retur) }}">Detail</a></td>
                </tr>
            @empty
                <tr><td colspan="9" class="kosong">Belum ada retur.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
