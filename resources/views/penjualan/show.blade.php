@extends('layouts.app')

@use('App\Support\Sel')
@use('App\Support\Akses')

@section('judul', 'Penjualan #' . $header->id_penjualan)

@section('aksi')
    <div class="aksi-baris">
        <button class="btn alt" onclick="window.print()">Cetak</button>
        <a class="btn alt" href="{{ route($prefix . '.penjualan.index') }}">&larr; Kembali</a>
    </div>
@endsection

@section('isi')
<div class="struk">
    <div class="struk-head">
        <div>
            <h2>Toko Kita</h2>
            <p class="muted">Bukti penjualan</p>
        </div>
        <div class="struk-meta">
            <div><span>No.</span><b>#{{ $header->id_penjualan }}</b></div>
            <div><span>Waktu</span><b>{{ $header->waktu }}</b></div>
            <div><span>Kasir</span><b>{{ $header->kasir }}</b></div>
            <div><span>Status</span><b>{{ $header->status_label }}</b></div>
        </div>
    </div>

    <div class="wrap">
        <table>
            <thead>
                <tr><th>Barang</th><th class="r">Harga pokok</th><th class="r">Harga jual</th><th class="r">Qty</th><th class="r">Subtotal</th>@if ($prefix === 'admin')<th class="r">Laba</th>@endif</tr>
            </thead>
            <tbody>
                @foreach ($detail as $d)
                    <tr>
                        <td>{{ $d->barang }}</td>
                        <td class="r">{{ Sel::rupiah($d->harga_pokok) }}</td>
                        <td class="r">{{ Sel::rupiah($d->harga_satuan) }}</td>
                        <td class="r">{{ $d->jumlah }}</td>
                        <td class="r">{{ Sel::rupiah($d->subtotal) }}</td>
                        @if ($prefix === 'admin')<td class="r">{{ Sel::rupiah($d->laba) }}</td>@endif
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="ringkasan-bayar struk-total">
        <div class="ringkasan-angka"><span>Subtotal</span><b>Rp {{ Sel::rupiah($header->subtotal) }}</b></div>
        <div class="ringkasan-angka"><span>Margin</span><b>{{ $header->margin_persen }}%</b></div>
        <div class="ringkasan-angka"><span>Diskon</span><b>Rp {{ Sel::rupiah($header->diskon) }}</b></div>
        <div class="ringkasan-angka"><span>PPN</span><b>Rp {{ Sel::rupiah($header->ppn) }}</b></div>
        <div class="ringkasan-angka total"><span>Total</span><b>Rp {{ Sel::rupiah($header->total) }}</b></div>
        <div class="ringkasan-angka"><span>Bayar ({{ $header->metode_bayar }})</span><b>Rp {{ Sel::rupiah($header->jumlah_bayar) }}</b></div>
        <div class="ringkasan-angka"><span>Kembalian</span><b>Rp {{ Sel::rupiah($header->kembalian) }}</b></div>
        @if ($prefix === 'admin')
            <div class="ringkasan-angka"><span>HPP</span><b>Rp {{ Sel::rupiah($header->total_hpp) }}</b></div>
            <div class="ringkasan-angka"><span>Laba kotor</span><b>Rp {{ Sel::rupiah($header->laba) }}</b></div>
        @endif
    </div>
</div>

@if ($prefix === 'admin' && Akses::batalPenjualan() && $header->status === 'S')
    <form method="post" action="{{ route('admin.penjualan.batal', $header->id_penjualan) }}" onsubmit="return confirm('Batalkan penjualan ini? Stok akan dikembalikan.')">
        @csrf
        <button class="btn danger">Batalkan Penjualan</button>
    </form>
@endif
@endsection
