@extends('layouts.app')

@use('App\Support\Sel')
@use('App\Support\Akses')

@section('judul', 'Penerimaan #' . $header->id_penerimaan)

@section('aksi')
    <a class="btn alt" href="{{ route('admin.penerimaan.index') }}">&larr; Kembali</a>
@endsection

@section('isi')
<div class="detail-head">
    <div>
        <span @class(['badge', 'badge-s' => $header->status === 'S', 'badge-b' => $header->status === 'B'])>{{ $header->status_label }}</span>
        <h2>{{ $header->vendor }}</h2>
        <p class="muted">
            Pengadaan <a href="{{ route('admin.pengadaan.show', $header->id_pengadaan) }}">#{{ $header->id_pengadaan }}</a>
            &middot; diterima {{ $header->waktu }} oleh {{ $header->diterima_oleh }}
        </p>
    </div>
    <div class="detail-total">
        <span>Nilai penerimaan</span>
        <b>Rp {{ Sel::rupiah($header->subtotal) }}</b>
    </div>
</div>

<section class="panel">
    <div class="sec-head">
        <h2>Detail barang diterima</h2>
        @if (Akses::tulisGudang() && $header->status === 'S')
            <a class="btn kecil" href="{{ route('admin.retur.create', ['idpenerimaan' => $header->id_penerimaan]) }}">+ Retur vendor</a>
        @endif
    </div>
    <div class="wrap">
        <table>
            <thead>
                <tr><th>Barang</th><th class="r">Jumlah terima</th><th class="r">Harga terima</th><th class="r">Subtotal</th><th class="r">Sudah retur</th><th class="r">Sisa retur</th></tr>
            </thead>
            <tbody>
                @foreach ($detail as $d)
                    <tr>
                        <td>{{ $d->barang }}</td>
                        <td class="r">{{ $d->jumlah_terima }}</td>
                        <td class="r">{{ Sel::rupiah($d->harga_satuan) }}</td>
                        <td class="r">{{ Sel::rupiah($d->sub_total) }}</td>
                        <td class="r">{{ $d->jumlah_retur }}</td>
                        <td @class(['r', 'warn' => $d->sisa_retur > 0, 'low' => $d->sisa_retur <= 0])>{{ $d->sisa_retur }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</section>

<section class="panel">
    <div class="sec-head"><h2>Retur dari penerimaan ini</h2></div>
    <div class="wrap">
        <table>
            <thead><tr><th>ID</th><th>Waktu</th><th>Dibuat oleh</th><th class="r">Nilai</th><th>Status</th><th></th></tr></thead>
            <tbody>
                @forelse ($retur as $r)
                    <tr>
                        <td>#{{ $r->id_retur }}</td>
                        <td>{{ $r->waktu }}</td>
                        <td>{{ $r->dibuat_oleh }}</td>
                        <td class="r">{{ Sel::rupiah($r->total) }}</td>
                        <td>{{ $r->status_label }}</td>
                        <td class="aksi"><a href="{{ route('admin.retur.show', $r->id_retur) }}">Detail</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="kosong">Belum ada retur.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
