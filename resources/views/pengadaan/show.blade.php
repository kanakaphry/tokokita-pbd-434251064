@extends('layouts.app')

@use('App\Support\Sel')
@use('App\Support\Akses')

@section('judul', 'Pengadaan #' . $header->id_pengadaan)

@section('aksi')
    <a class="btn alt" href="{{ route('admin.pengadaan.index') }}">&larr; Kembali</a>
@endsection

@section('isi')
<div class="detail-head">
    <div>
        <span @class(['badge', 'badge-p' => $header->status === 'P', 'badge-s' => $header->status === 'S', 'badge-b' => $header->status === 'B'])>{{ $header->status_label }}</span>
        <h2>{{ $header->vendor }}</h2>
        <p class="muted">Dibuat {{ $header->waktu }} oleh {{ $header->dibuat_oleh }}</p>
    </div>
    <div class="detail-total">
        <span>Total</span>
        <b>Rp {{ Sel::rupiah($header->total) }}</b>
    </div>
</div>

<div class="mini-cards">
    <div><small>Subtotal</small><b>Rp {{ Sel::rupiah($header->subtotal) }}</b></div>
    <div><small>PPN</small><b>Rp {{ Sel::rupiah($header->ppn) }}</b></div>
    <div><small>Diterima</small><b>{{ $header->total_diterima }} / {{ $header->total_dipesan }}</b></div>
    <div><small>Sisa</small><b>{{ $header->sisa }}</b></div>
</div>

<section class="panel">
    <div class="sec-head"><h2>Detail barang</h2></div>
    <div class="wrap">
        <table>
            <thead>
                <tr><th>Barang</th><th class="r">Jumlah PO</th><th class="r">Harga beli</th><th class="r">Subtotal</th><th class="r">Diterima</th><th class="r">Sisa</th></tr>
            </thead>
            <tbody>
                @foreach ($detail as $d)
                    <tr>
                        <td>{{ $d->barang }}</td>
                        <td class="r">{{ $d->jumlah }}</td>
                        <td class="r">{{ Sel::rupiah($d->harga_satuan) }}</td>
                        <td class="r">{{ Sel::rupiah($d->sub_total) }}</td>
                        <td class="r">{{ $d->jumlah_diterima }}</td>
                        <td @class(['r', 'warn' => $d->sisa > 0, 'low' => $d->sisa <= 0])>{{ $d->sisa }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</section>

@if (Akses::tulisGudang() && $header->status === 'P' && $header->sisa > 0)
    <section class="panel">
        <div class="sec-head"><h2>Terima barang</h2></div>
        <p class="muted">Isi jumlah yang datang. Harga beli boleh disesuaikan dengan harga aktual; harga pokok barang akan diperbarui dari harga terima.</p>

        <form method="post" action="{{ route('admin.pengadaan.terima', $header->id_pengadaan) }}">
            @csrf
            <div class="form-grid kecil">
                <label>Petugas penerimaan
                    <input type="text" value="{{ session('auth_username') }}" readonly>
                </label>
                <label>Catatan
                    <input type="text" name="catatan" maxlength="255" value="{{ old('catatan') }}" placeholder="Opsional">
                </label>
            </div>

            <div class="wrap">
                <table class="items-table">
                    <thead>
                        <tr><th>Barang</th><th class="r">Sisa PO</th><th class="r">Jumlah terima</th><th class="r">Harga terima</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($detail as $i => $d)
                            @if ($d->sisa > 0)
                                <tr>
                                    <td>{{ $d->barang }}<input type="hidden" name="items[{{ $i }}][idbarang]" value="{{ $d->id_barang }}"></td>
                                    <td class="r">{{ $d->sisa }}</td>
                                    <td><input type="number" name="items[{{ $i }}][jumlah]" min="0" max="{{ $d->sisa }}" value="{{ old("items.$i.jumlah", $d->sisa) }}"></td>
                                    <td><input type="number" name="items[{{ $i }}][harga_satuan]" min="0" value="{{ old("items.$i.harga_satuan", $d->harga_satuan) }}"></td>
                                </tr>
                            @endif
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="form-aksi">
                <button class="btn">Simpan Penerimaan</button>
            </div>
        </form>
    </section>
@endif

<section class="panel">
    <div class="sec-head"><h2>Riwayat penerimaan</h2></div>
    <div class="wrap">
        <table>
            <thead><tr><th>ID</th><th>Waktu</th><th>Diterima oleh</th><th class="r">Nilai</th><th>Status</th><th></th></tr></thead>
            <tbody>
                @forelse ($penerimaan as $r)
                    <tr>
                        <td>#{{ $r->id_penerimaan }}</td>
                        <td>{{ $r->waktu }}</td>
                        <td>{{ $r->diterima_oleh }}</td>
                        <td class="r">{{ Sel::rupiah($r->subtotal) }}</td>
                        <td>{{ $r->status_label }}</td>
                        <td class="aksi"><a href="{{ route('admin.penerimaan.show', $r->id_penerimaan) }}">Detail</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="kosong">Belum ada penerimaan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

@if (Akses::tulisGudang() && $header->status === 'P' && count($penerimaan) === 0)
    <form method="post" action="{{ route('admin.pengadaan.batal', $header->id_pengadaan) }}" onsubmit="return confirm('Batalkan pengadaan ini?')">
        @csrf
        <button class="btn danger">Batalkan Pengadaan</button>
    </form>
@endif
@endsection
