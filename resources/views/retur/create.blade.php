@extends('layouts.app')

@use('App\Support\Sel')

@section('judul', $header ? 'Retur untuk Penerimaan #' . $header->id_penerimaan : 'Retur Baru')

@section('aksi')
    <a class="btn alt" href="{{ route('admin.retur.index') }}">&larr; Kembali</a>
@endsection

@section('isi')
@if (! $header)
    <section class="panel">
        <div class="sec-head"><h2>Pilih penerimaan yang akan diretur</h2></div>
        <form method="get" action="{{ route('admin.retur.create') }}" class="form-grid kecil">
            <label>Penerimaan
                <select name="idpenerimaan" required>
                    <option value="">-- pilih penerimaan --</option>
                    @foreach ($penerimaan as $p)
                        <option value="{{ $p->id_penerimaan }}" @selected((string) $idpenerimaan === (string) $p->id_penerimaan)>
                            #{{ $p->id_penerimaan }} &mdash; {{ $p->vendor }} &mdash; {{ $p->waktu }}
                        </option>
                    @endforeach
                </select>
            </label>
            <div class="form-aksi">
                <button class="btn">Pilih Penerimaan</button>
            </div>
        </form>
    </section>
@else
    <div class="detail-head">
        <div>
            <h2>{{ $header->vendor }}</h2>
            <p class="muted">
                Penerimaan <a href="{{ route('admin.penerimaan.show', $header->id_penerimaan) }}">#{{ $header->id_penerimaan }}</a>
                &middot; {{ $header->waktu }} &middot; diterima {{ $header->diterima_oleh }}
            </p>
        </div>
        <div class="detail-total">
            <span>Nilai penerimaan</span>
            <b>Rp {{ Sel::rupiah($header->subtotal) }}</b>
        </div>
    </div>

    @if (count($detail) === 0)
        <p class="err">Tidak ada barang yang masih bisa diretur dari penerimaan ini.</p>
    @else
        <form method="post" action="{{ route('admin.retur.store') }}">
            @csrf
            <input type="hidden" name="idpenerimaan" value="{{ $header->id_penerimaan }}">

            <div class="form-grid kecil">
                <label>Petugas retur
                    <input type="text" value="{{ session('auth_username') }}" readonly>
                </label>
                <label>Catatan
                    <input type="text" name="catatan" maxlength="255" value="{{ old('catatan') }}" placeholder="Opsional">
                </label>
            </div>

            <div class="wrap">
                <table class="items-table">
                    <thead>
                        <tr><th>Barang</th><th class="r">Diterima</th><th class="r">Sisa retur</th><th class="r">Jumlah retur</th><th>Alasan</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($detail as $i => $d)
                            <tr>
                                <td>
                                    {{ $d->barang }}
                                    <input type="hidden" name="items[{{ $i }}][iddetail_penerimaan]" value="{{ $d->id_detail }}">
                                </td>
                                <td class="r">{{ $d->jumlah_terima }}</td>
                                <td class="r">{{ $d->sisa_retur }}</td>
                                <td><input type="number" name="items[{{ $i }}][jumlah]" min="0" max="{{ $d->sisa_retur }}" value="{{ old("items.$i.jumlah", 0) }}"></td>
                                <td><input type="text" name="items[{{ $i }}][alasan]" maxlength="200" value="{{ old("items.$i.alasan") }}" placeholder="Contoh: rusak"></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="form-aksi">
                <button class="btn">Simpan Retur</button>
                <a class="btn alt" href="{{ route('admin.penerimaan.show', $header->id_penerimaan) }}">Batal</a>
            </div>
        </form>
    @endif
@endif
@endsection
