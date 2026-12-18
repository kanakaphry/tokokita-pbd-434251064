@extends('layouts.app')

@use('App\Support\Sel')

@section('judul', 'Data Mentah')

@section('isi')
<div class="cards">
    <div class="card"><small>Barang</small><b>{{ $ringkasan->total_barang }}</b><span>{{ $ringkasan->barang_aktif }} aktif</span></div>
    <div @class(['card', 'warn' => $ringkasan->barang_stok_habis > 0])><small>Barang stok habis</small><b>{{ $ringkasan->barang_stok_habis }}</b><span>stok 0 atau kurang</span></div>
    <div class="card"><small>Vendor</small><b>{{ $ringkasan->total_vendor }}</b><span>{{ $ringkasan->total_user }} user terdaftar</span></div>
    <div class="card"><small>Pengadaan</small><b>Rp {{ Sel::rupiah($ringkasan->nilai_pengadaan) }}</b><span>{{ $ringkasan->jumlah_pengadaan }} transaksi</span></div>
    <div class="card"><small>Penjualan</small><b>Rp {{ Sel::rupiah($ringkasan->omzet_penjualan) }}</b><span>{{ $ringkasan->jumlah_penjualan }} transaksi</span></div>
</div>

@foreach ($grup as $namaGrup => $bagian)
    <h2 class="grup">{{ $namaGrup }}</h2>

    @foreach ($bagian as $kunci => $tabel)
        @php
            $kolom = $tabel['baris'] ? array_keys((array) $tabel['baris'][0]) : [];
        @endphp
        <section class="sec" id="s-{{ $kunci }}">
            <div class="sec-head">
                <h2>{{ $tabel['nama'] }}</h2>
                <small>
                    {{ $tabel['jumlah'] }} data{{ $tabel['jumlah'] > $batas ? " (menampilkan $batas terbaru)" : '' }}
                </small>
                <input class="cari" type="search" placeholder="Cari di tabel ini..." data-t="t-{{ $kunci }}" aria-label="Cari {{ $tabel['nama'] }}">
            </div>
            <div class="wrap maks">
                <table id="t-{{ $kunci }}">
                    @if ($tabel['baris'])
                        <thead>
                            <tr>
                                @foreach ($kolom as $k)
                                    <th @class(['r' => Sel::rata($k)])>{{ Sel::judul($k) }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($tabel['baris'] as $baris)
                                <tr>
                                    @foreach ($kolom as $k)
                                        @php [$teks, $kelas] = Sel::format($k, $baris->$k, $tabel['jenis']); @endphp
                                        <td @if ($kelas) class="{{ $kelas }}" @endif>{{ $teks }}</td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    @else
                        <tbody><tr><td class="kosong">Belum ada data.</td></tr></tbody>
                    @endif
                </table>
            </div>
        </section>
    @endforeach
@endforeach

@push('scripts')
<script>
document.querySelectorAll('.cari').forEach(function (input) {
    input.addEventListener('input', function () {
        var kata = input.value.toLowerCase();
        document.querySelectorAll('#' + input.dataset.t + ' tbody tr').forEach(function (tr) {
            tr.hidden = kata !== '' && tr.textContent.toLowerCase().indexOf(kata) === -1;
        });
    });
});
</script>
@endpush
@endsection
