@extends('layouts.app')

@use('App\Support\Sel')
@use('App\Support\Akses')

@section('judul', 'Retur #' . $header->id_retur)

@section('aksi')
    <a class="btn alt" href="{{ route('admin.retur.index') }}">&larr; Kembali</a>
@endsection

@section('isi')
<div class="detail-head">
    <div>
        <span @class(['badge', 'badge-s' => $header->status === 'S', 'badge-b' => $header->status === 'B'])>{{ $header->status_label }}</span>
        <h2>{{ $header->vendor }}</h2>
        <p class="muted">
            Penerimaan <a href="{{ route('admin.penerimaan.show', $header->id_penerimaan) }}">#{{ $header->id_penerimaan }}</a>
            &middot; dibuat {{ $header->waktu }} oleh {{ $header->dibuat_oleh }}
        </p>
    </div>
    <div class="detail-total">
        <span>Nilai retur</span>
        <b>Rp {{ Sel::rupiah($header->total) }}</b>
    </div>
</div>

<section class="panel">
    <div class="sec-head"><h2>Detail barang diretur</h2></div>
    <div class="wrap">
        <table>
            <thead>
                <tr><th>Barang</th><th class="r">Jumlah</th><th class="r">Harga</th><th class="r">Subtotal</th><th>Alasan</th></tr>
            </thead>
            <tbody>
                @foreach ($detail as $d)
                    <tr>
                        <td>{{ $d->barang }}</td>
                        <td class="r">{{ $d->jumlah }}</td>
                        <td class="r">{{ Sel::rupiah($d->harga_satuan) }}</td>
                        <td class="r">{{ Sel::rupiah($d->sub_total) }}</td>
                        <td>{{ $d->alasan ?: '-' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</section>

@if (Akses::tulisGudang() && $header->status === 'S')
    <form method="post" action="{{ route('admin.retur.batal', $header->id_retur) }}" onsubmit="return confirm('Batalkan retur ini? Stok akan dikembalikan.')">
        @csrf
        <button class="btn danger">Batalkan Retur</button>
    </form>
@endif
@endsection
