@extends('layouts.app')

@use('App\Support\Sel')
@use('App\Support\Akses')

@section('judul', 'Dashboard ' . Akses::nama())

@section('aksi')
    @if (Akses::tulisGudang())
        <div class="aksi-baris">
            <a class="btn" href="{{ route('admin.pengadaan.create') }}">+ Pengadaan</a>
        </div>
    @endif
@endsection

@section('isi')
<div class="cards">
    <div class="card">
        <small>Barang</small>
        <b>{{ $ringkasan->total_barang }}</b>
        <span>{{ $ringkasan->barang_aktif }} aktif</span>
    </div>
    <div @class(['card', 'warn' => $ringkasan->barang_stok_habis > 0])>
        <small>Stok habis</small>
        <b>{{ $ringkasan->barang_stok_habis }}</b>
        <span>{{ $ringkasan->barang_stok_rendah }} stok rendah</span>
    </div>
    <div class="card">
        <small>Pengadaan pending</small>
        <b>{{ $ringkasan->pengadaan_pending }}</b>
        <span>{{ $ringkasan->jumlah_pengadaan }} selesai</span>
    </div>
    @if (Akses::lihatPenjualan())
        <div class="card">
            <small>Penjualan hari ini</small>
            <b>{{ $hariIni->jumlah }}</b>
            <span>Rp {{ Sel::rupiah($hariIni->omzet) }}</span>
        </div>
        <div class="card">
            <small>Omzet selesai</small>
            <b>Rp {{ Sel::rupiah($ringkasan->omzet_penjualan) }}</b>
            <span>{{ $ringkasan->jumlah_penjualan }} transaksi</span>
        </div>
        <div class="card">
            <small>Laba kotor</small>
            <b>Rp {{ Sel::rupiah($ringkasan->laba_penjualan) }}</b>
            <span>setelah diskon, sebelum biaya lain</span>
        </div>
    @endif
    <div class="card">
        <small>Vendor / user</small>
        <b>{{ $ringkasan->total_vendor }} / {{ $ringkasan->total_user }}</b>
        <span>aktif</span>
    </div>
</div>

<nav class="chips">
    <a href="{{ route('admin.pengadaan.index') }}">Pengadaan</a>
    <a href="{{ route('admin.penerimaan.index') }}">Penerimaan</a>
    <a href="{{ route('admin.retur.index') }}">Retur</a>
    @if (Akses::lihatPenjualan())
        <a href="{{ route('admin.penjualan.index') }}">Penjualan</a>
    @endif
    <a href="{{ route('admin.stok.index') }}">Stok</a>
    <a href="{{ route('admin.kartu.index') }}">Kartu stok</a>
    <a href="{{ route('admin.harga.index') }}">Riwayat harga</a>
    @if (Akses::lihatLaporan())
        <a href="{{ route('admin.laporan.index') }}">Laporan</a>
    @endif
</nav>

<div class="grid2">
    <section class="panel">
        <div class="sec-head">
            <h2>Pengadaan pending</h2>
            <a class="kecil" href="{{ route('admin.pengadaan.index', ['status' => 'P']) }}">Lihat semua</a>
        </div>
        <div class="wrap maks">
            <table>
                <thead>
                    <tr><th>ID</th><th>Waktu</th><th>Vendor</th><th class="r">Total</th><th>Status</th></tr>
                </thead>
                <tbody>
                    @forelse ($poPending as $po)
                        <tr>
                            <td><a href="{{ route('admin.pengadaan.show', $po->id_pengadaan) }}">#{{ $po->id_pengadaan }}</a></td>
                            <td>{{ $po->waktu }}</td>
                            <td>{{ $po->vendor }}</td>
                            <td class="r">{{ Sel::rupiah($po->total) }}</td>
                            <td>{{ $po->status_label }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="kosong">Tidak ada pengadaan pending.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="panel">
        <div class="sec-head">
            <h2>Stok perlu perhatian</h2>
            <a class="kecil" href="{{ route('admin.stok.index', ['low' => 1]) }}">Lihat semua</a>
        </div>
        <div class="wrap maks">
            <table>
                <thead>
                    <tr><th>Barang</th><th class="r">Stok</th><th class="r">Harga pokok</th></tr>
                </thead>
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
</div>

@if (Akses::lihatPenjualan())
<section class="panel">
    <div class="sec-head">
        <h2>Penjualan terbaru</h2>
        <a class="kecil" href="{{ route('admin.penjualan.index') }}">Lihat semua</a>
    </div>
    <div class="wrap maks">
        <table>
            <thead>
                <tr><th>ID</th><th>Waktu</th><th>Kasir</th><th class="r">Qty</th><th class="r">Total</th><th class="r">Laba</th><th>Status</th></tr>
            </thead>
            <tbody>
                @forelse ($penjualanTerbaru as $j)
                    <tr>
                        <td><a href="{{ route('admin.penjualan.show', $j->id_penjualan) }}">#{{ $j->id_penjualan }}</a></td>
                        <td>{{ $j->waktu }}</td>
                        <td>{{ $j->kasir }}</td>
                        <td class="r">{{ $j->total_qty }}</td>
                        <td class="r">{{ Sel::rupiah($j->total) }}</td>
                        <td class="r">{{ Sel::rupiah($j->laba) }}</td>
                        <td>{{ $j->status_label }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="kosong">Belum ada penjualan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@endif

<section class="panel">
    <div class="sec-head">
        <h2>Penerimaan terbaru</h2>
        <a class="kecil" href="{{ route('admin.penerimaan.index') }}">Lihat semua</a>
    </div>
    <div class="wrap maks">
        <table>
            <thead>
                <tr><th>ID</th><th>Waktu</th><th>Vendor</th><th class="r">Nilai</th><th>Status</th></tr>
            </thead>
            <tbody>
                @forelse ($penerimaanTerbaru as $r)
                    <tr>
                        <td><a href="{{ route('admin.penerimaan.show', $r->id_penerimaan) }}">#{{ $r->id_penerimaan }}</a></td>
                        <td>{{ $r->waktu }}</td>
                        <td>{{ $r->vendor }}</td>
                        <td class="r">{{ Sel::rupiah($r->subtotal) }}</td>
                        <td>{{ $r->status_label }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="kosong">Belum ada penerimaan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
