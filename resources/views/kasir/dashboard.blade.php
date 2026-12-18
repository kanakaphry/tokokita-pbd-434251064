@extends('layouts.app')

@use('App\Support\Sel')

@section('judul', 'Dashboard Kasir')

@section('aksi')
    <a class="btn" href="{{ route('kasir.penjualan.create') }}">+ Transaksi Baru</a>
@endsection

@section('isi')
<div class="cards">
    <div class="card">
        <small>Penjualan hari ini</small>
        <b>{{ $hariIni->jumlah }}</b>
        <span>transaksi</span>
    </div>
    <div class="card">
        <small>Omzet hari ini</small>
        <b>Rp {{ Sel::rupiah($hariIni->omzet) }}</b>
        <span>termasuk PPN</span>
    </div>
    <div @class(['card', 'warn' => count($stokRendah) > 0])>
        <small>Barang perlu perhatian</small>
        <b>{{ count($stokRendah) }}</b>
        <span>stok 5 atau kurang</span>
    </div>
</div>

<nav class="chips">
    <a href="{{ route('kasir.penjualan.create') }}">Transaksi baru</a>
    <a href="{{ route('kasir.penjualan.index') }}">Riwayat penjualan</a>
    <a href="{{ route('kasir.stok.index') }}">Cek stok</a>
</nav>

<div class="grid2">
    <section class="panel">
        <div class="sec-head"><h2>Stok perlu perhatian</h2></div>
        <div class="wrap maks">
            <table>
                <thead><tr><th>Barang</th><th class="r">Stok</th><th class="r">Harga pokok</th></tr></thead>
                <tbody>
                    @forelse ($stokRendah as $b)
                        <tr>
                            <td>{{ $b->nama_barang }}</td>
                            <td @class(['r', 'low' => $b->stok <= 0, 'warn' => $b->stok > 0 && $b->stok <= 5])>{{ $b->stok }}</td>
                            <td class="r">{{ Sel::rupiah($b->harga) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="kosong">Semua stok aman.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="panel">
        <div class="sec-head">
            <h2>Penjualan terbaru</h2>
            <a class="kecil" href="{{ route('kasir.penjualan.index') }}">Lihat semua</a>
        </div>
        <div class="wrap maks">
            <table>
                <thead><tr><th>ID</th><th>Waktu</th><th class="r">Qty</th><th class="r">Total</th></tr></thead>
                <tbody>
                    @forelse ($penjualanTerbaru as $j)
                        <tr>
                            <td><a href="{{ route('kasir.penjualan.show', $j->id_penjualan) }}">#{{ $j->id_penjualan }}</a></td>
                            <td>{{ $j->waktu }}</td>
                            <td class="r">{{ $j->total_qty }}</td>
                            <td class="r">{{ Sel::rupiah($j->total) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="kosong">Belum ada penjualan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
