@extends('layouts.app')

@use('App\Support\Sel')

@section('judul', 'Laporan')

@section('isi')
<form method="get" action="{{ route('admin.laporan.index') }}" class="filter-baris">
    <label>Dari <input type="date" name="dari" value="{{ $dari }}" required></label>
    <label>Sampai <input type="date" name="sampai" value="{{ $sampai }}" required></label>
    <button type="submit" class="btn kecil">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <circle cx="11" cy="11" r="7"></circle>
            <path d="M20 20l-3.5-3.5"></path>
        </svg>
        Tampilkan
    </button>
</form>

<div class="cards">
    <div class="card"><small>Transaksi penjualan</small><b>{{ $jual->jumlah }}</b><span>status selesai</span></div>
    <div class="card"><small>Omzet (termasuk PPN)</small><b>Rp {{ Sel::rupiah($jual->omzet) }}</b><span>total dibayar pelanggan</span></div>
    <div class="card"><small>Pendapatan (setelah diskon)</small><b>Rp {{ Sel::rupiah($jual->pendapatan) }}</b><span>sebelum PPN</span></div>
    <div class="card"><small>HPP</small><b>Rp {{ Sel::rupiah($hpp) }}</b><span>harga pokok terjual</span></div>
    <div class="card"><small>Laba kotor</small><b>Rp {{ Sel::rupiah($laba) }}</b><span>pendapatan - HPP</span></div>
    <div class="card"><small>Pembelian selesai</small><b>Rp {{ Sel::rupiah($beli->nilai) }}</b><span>{{ $beli->jumlah }} pengadaan</span></div>
    <div class="card"><small>Retur vendor</small><b>Rp {{ Sel::rupiah($retur->nilai) }}</b><span>{{ $retur->jumlah }} retur</span></div>
</div>

<div class="grid2">
    <section class="panel">
        <div class="sec-head"><h2>Penjualan per hari</h2></div>
        <div class="wrap maks">
            <table>
                <thead><tr><th>Tanggal</th><th class="r">Transaksi</th><th class="r">Omzet</th><th class="r">Pendapatan</th></tr></thead>
                <tbody>
                    @forelse ($harian as $h)
                        <tr>
                            <td>{{ $h->tanggal }}</td>
                            <td class="r">{{ $h->jumlah }}</td>
                            <td class="r">{{ Sel::rupiah($h->omzet) }}</td>
                            <td class="r">{{ Sel::rupiah($h->pendapatan) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="kosong">Tidak ada penjualan pada rentang ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="panel">
        <div class="sec-head"><h2>Barang terlaris</h2></div>
        <div class="wrap maks">
            <table>
                <thead><tr><th>Barang</th><th class="r">Qty terjual</th><th class="r">Omzet</th></tr></thead>
                <tbody>
                    @forelse ($top as $t)
                        <tr>
                            <td>{{ $t->nama }}</td>
                            <td class="r">{{ $t->qty }}</td>
                            <td class="r">{{ Sel::rupiah($t->omzet) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="kosong">Belum ada data.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
