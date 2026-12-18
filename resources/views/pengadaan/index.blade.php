@extends('layouts.app')

@use('App\Support\Sel')
@use('App\Support\Akses')

@section('judul', 'Pengadaan')

@section('aksi')
    @if (Akses::tulisGudang())
        <a class="btn" href="{{ route('admin.pengadaan.create') }}">+ Pengadaan Baru</a>
    @endif
@endsection

@section('isi')
<div class="filter-baris">
    <a @class(['chip', 'on' => ! $status]) href="{{ route('admin.pengadaan.index') }}">Semua</a>
    <a @class(['chip', 'on' => $status === 'P']) href="{{ route('admin.pengadaan.index', ['status' => 'P']) }}">Pending</a>
    <a @class(['chip', 'on' => $status === 'S']) href="{{ route('admin.pengadaan.index', ['status' => 'S']) }}">Selesai</a>
    <a @class(['chip', 'on' => $status === 'B']) href="{{ route('admin.pengadaan.index', ['status' => 'B']) }}">Batal</a>
</div>

<div class="wrap">
    <table>
        <thead>
            <tr>
                <th>ID</th><th>Waktu</th><th>Vendor</th><th>Dibuat oleh</th><th>Status</th>
                <th class="r">Item</th><th class="r">Subtotal</th><th class="r">PPN</th><th class="r">Total</th>
                <th class="r">Diterima</th><th class="r">Sisa</th><th></th>
            </tr>
        </thead>
        <tbody>
            @forelse ($baris as $b)
                <tr>
                    <td>#{{ $b->id_pengadaan }}</td>
                    <td>{{ $b->waktu }}</td>
                    <td>{{ $b->vendor }}</td>
                    <td>{{ $b->dibuat_oleh }}</td>
                    <td><span @class(['badge', 'badge-p' => $b->status === 'P', 'badge-s' => $b->status === 'S', 'badge-b' => $b->status === 'B'])>{{ $b->status_label }}</span></td>
                    <td class="r">{{ $b->jumlah_item }}</td>
                    <td class="r">{{ Sel::rupiah($b->subtotal) }}</td>
                    <td class="r">{{ Sel::rupiah($b->ppn) }}</td>
                    <td class="r"><strong>{{ Sel::rupiah($b->total) }}</strong></td>
                    <td class="r">{{ $b->total_diterima }} / {{ $b->total_dipesan }}</td>
                    <td class="r">{{ $b->sisa }}</td>
                    <td class="aksi"><a href="{{ route('admin.pengadaan.show', $b->id_pengadaan) }}">Detail</a></td>
                </tr>
            @empty
                <tr><td colspan="12" class="kosong">Belum ada pengadaan.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
