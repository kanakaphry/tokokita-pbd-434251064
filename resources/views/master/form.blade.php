@extends('layouts.app')

@section('judul', $c['judul'])

@section('isi')
@php $id = $item->{$c['kunci']} ?? null; @endphp
<form method="post" class="form" action="{{ $item ? route($nama . '.update', $id) : route($nama . '.store') }}">
    @csrf
    @if ($item) @method('PUT') @endif

    <h2>{{ $item ? 'Ubah' : 'Tambah' }} {{ strtolower($c['judul']) }}</h2>

    @foreach ($c['form'] as $kolom => $f)
        @php
            $wajib = str_contains($f['aturan'], 'required');
            $nilai = $f['tipe'] === 'password' ? '' : old($kolom, $item->$kolom ?? $f['awal'] ?? '');
            preg_match('/max:(\d+)/', $f['aturan'], $maks);
        @endphp
        <label>{{ $f['label'] }}
            @if ($f['tipe'] === 'select')
                <select name="{{ $kolom }}" @required($wajib)>
                    @foreach ($pilihan[$kolom] as $nilaiOpsi => $teks)
                        <option value="{{ $nilaiOpsi }}" @selected((string) $nilai === (string) $nilaiOpsi)>{{ $teks }}</option>
                    @endforeach
                </select>
            @else
                <input type="{{ $f['tipe'] }}" name="{{ $kolom }}" value="{{ $nilai }}"
                    @if ($f['tipe'] === 'text' && $maks) maxlength="{{ $maks[1] }}" @endif
                    @if ($f['tipe'] === 'password' && $item) placeholder="Kosongkan jika tidak diubah" @endif
                    @foreach ($f['atribut'] ?? [] as $atribut => $isi) {{ $atribut }}="{{ $isi }}" @endforeach
                    @required($f['tipe'] === 'password' ? ! $item : $wajib)>
            @endif
        </label>
    @endforeach

    <button class="btn">Simpan</button>
    <a class="btn alt" href="{{ route($nama . '.index') }}">Batal</a>
</form>
@endsection
