@extends('layouts.app')

@use('App\Support\Sel')
@use('App\Support\Akses')

@section('judul', $prefix === 'kasir' && Akses::kasir() ? 'Penjualan Saya' : 'Penjualan')

@section('aksi')
    @if ($prefix === 'kasir')
        <a class="btn" href="{{ route('kasir.penjualan.create') }}">+ Transaksi Baru</a>
    @endif
@endsection

@section('isi')
<form method="get" action="{{ route($prefix . '.penjualan.index') }}" class="filter-baris">
    <label>Dari <input type="date" name="dari" value="{{ $dari }}"></label>
    <label>Sampai <input type="date" name="sampai" value="{{ $sampai }}"></label>
    <button type="submit" class="btn kecil">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <circle cx="11" cy="11" r="7"></circle>
            <path d="M20 20l-3.5-3.5"></path>
        </svg>
        Filter
    </button>
    @if ($dari || $sampai)
        <a class="chip" href="{{ route($prefix . '.penjualan.index') }}">Reset</a>
    @endif
</form>

<div class="wrap">
    <table>
        <thead>
            <tr>
                <th>ID</th><th>Waktu</th><th>Kasir</th><th class="r">Margin</th><th class="r">Qty</th>
                <th class="r">Subtotal</th><th class="r">Diskon</th><th class="r">PPN</th><th class="r">Total</th>
                @if ($prefix === 'admin')<th class="r">Laba</th>@endif
                <th>Bayar</th><th>Status</th><th></th>
            </tr>
        </thead>
        <tbody>
            @forelse ($baris as $b)
                <tr>
                    <td>#{{ $b->id_penjualan }}</td>
                    <td>{{ $b->waktu }}</td>
                    <td>{{ $b->kasir }}</td>
                    <td class="r">{{ $b->margin_persen }}%</td>
                    <td class="r">{{ $b->total_qty }}</td>
                    <td class="r">{{ Sel::rupiah($b->subtotal) }}</td>
                    <td class="r">{{ Sel::rupiah($b->diskon) }}</td>
                    <td class="r">{{ Sel::rupiah($b->ppn) }}</td>
                    <td class="r"><strong>{{ Sel::rupiah($b->total) }}</strong></td>
                    @if ($prefix === 'admin')<td class="r">{{ Sel::rupiah($b->laba) }}</td>@endif
                    <td>{{ $b->metode_bayar }}</td>
                    <td>{{ $b->status_label }}</td>
                    <td class="aksi"><a href="{{ route($prefix . '.penjualan.show', $b->id_penjualan) }}">Detail</a></td>
                </tr>
            @empty
                <tr><td colspan="{{ $prefix === 'admin' ? 13 : 12 }}" class="kosong">Belum ada penjualan pada rentang ini.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
