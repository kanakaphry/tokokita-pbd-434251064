@extends('layouts.app')

@use('App\Support\Sel')

@section('judul', $c['judul'])

@section('aksi')
    <a class="btn" href="{{ route($nama . '.create') }}">Tambah</a>
@endsection

@section('isi')
@isset($c['tambahan'])
    @include($c['tambahan'])
@endisset

<div class="wrap">
    <table>
        @if ($baris)
            @php $kolom = array_keys((array) $baris[0]); @endphp
            <tr>
                @foreach ($kolom as $k)
                    <th @class(['r' => Sel::rata($k)])>{{ $loop->first ? 'ID' : Sel::judul($k) }}</th>
                @endforeach
                <th></th>
            </tr>
            @foreach ($baris as $b)
                {{-- kolom pertama selalu ID --}}
                @php $id = $b->{$kolom[0]}; @endphp
                <tr>
                    @foreach ($kolom as $k)
                        @php [$teks, $kelas] = Sel::format($k, $b->$k, 'aktif'); @endphp
                        <td @if ($kelas) class="{{ $kelas }}" @endif>{{ $teks }}</td>
                    @endforeach
                    <td class="aksi">
                        <a href="{{ route($nama . '.edit', $id) }}">Ubah</a>
                        <form method="post" action="{{ route($nama . '.destroy', $id) }}" onsubmit="return confirm('Hapus data ini?')">
                            @csrf
                            @method('DELETE')
                            <button>Hapus</button>
                        </form>
                    </td>
                </tr>
            @endforeach
        @else
            <tr><td class="kosong">Belum ada data. Klik tombol Tambah untuk menambah data.</td></tr>
        @endif
    </table>
</div>
@endsection
