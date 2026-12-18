@extends('layouts.app')

@section('judul', 'Pengadaan Baru')

@section('aksi')
    <a class="btn alt" href="{{ route('admin.pengadaan.index') }}">&larr; Kembali</a>
@endsection

@section('isi')
@php
    $items = old('items', [['idbarang' => '', 'jumlah' => 1, 'harga_satuan' => 0]]);
    if (count($items) === 0) {
        $items = [['idbarang' => '', 'jumlah' => 1, 'harga_satuan' => 0]];
    }
@endphp

<form method="post" action="{{ route('admin.pengadaan.store') }}" class="form-lebar" id="form-pengadaan">
    @csrf

    <div class="form-grid">
        <label>Vendor
            <select name="idvendor" required>
                <option value="">-- pilih vendor --</option>
                @foreach ($vendor as $v)
                    <option value="{{ $v->id_vendor }}" @selected((string) old('idvendor') === (string) $v->id_vendor)>{{ $v->nama_vendor }}</option>
                @endforeach
            </select>
        </label>

        <label>Petugas
            <input type="text" value="{{ session('auth_username') }}" readonly>
        </label>

        <label>PPN (%)
            <input type="number" name="ppn_persen" step="any" value="{{ old('ppn_persen', 11) }}" required>
        </label>

        <label>Catatan
            <input type="text" name="catatan" maxlength="255" value="{{ old('catatan') }}" placeholder="Opsional">
        </label>
    </div>

    <div class="sec-head">
        <h2>Barang yang dibeli</h2>
        <button type="button" class="btn kecil" id="tambah-baris">+ Tambah baris</button>
    </div>

    <div class="wrap">
        <table class="items-table">
            <thead>
                <tr>
                    <th>Barang</th>
                    <th class="r">Jumlah</th>
                    <th class="r">Harga beli</th>
                    <th class="r">Subtotal</th>
                    <th></th>
                </tr>
            </thead>
            <tbody id="baris-barang">
                @foreach ($items as $i => $item)
                    <tr class="item-row">
                        <td>
                            <select name="items[{{ $i }}][idbarang]" class="pilih-barang">
                                <option value="" data-harga="0">-- pilih barang --</option>
                                @foreach ($barang as $b)
                                    <option value="{{ $b->id_barang }}" data-harga="{{ $b->harga }}" @selected((string) ($item['idbarang'] ?? '') === (string) $b->id_barang)>
                                        {{ $b->nama_barang }} ({{ $b->satuan }}) &mdash; stok {{ $b->stok }} &mdash; pokok Rp {{ number_format($b->harga, 0, ',', '.') }}
                                    </option>
                                @endforeach
                            </select>
                        </td>
                        <td><input type="number" name="items[{{ $i }}][jumlah]" class="jumlah" step="any" value="{{ $item['jumlah'] ?? 1 }}"></td>
                        <td><input type="number" name="items[{{ $i }}][harga_satuan]" class="harga" step="any" value="{{ $item['harga_satuan'] ?? 0 }}"></td>
                        <td class="r subtotal">0</td>
                        <td><button type="button" class="btn kecil danger hapus-baris">Hapus</button></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="ringkasan-bayar">
        <div class="ringkasan-angka"><span>Subtotal</span><b id="subtotal">0</b></div>
        <div class="ringkasan-angka"><span>PPN</span><b id="ppn">0</b></div>
        <div class="ringkasan-angka total"><span>Total</span><b id="total">0</b></div>
    </div>

    <div class="form-aksi">
        <button class="btn">Simpan Pengadaan</button>
        <a class="btn alt" href="{{ route('admin.pengadaan.index') }}">Batal</a>
    </div>
</form>
@endsection

@push('scripts')
<script>
(function () {
    let counter = {{ count($items) }};
    const tbody = document.getElementById('baris-barang');
    const barangJson = @json($barang);

    function format(n) {
        return 'Rp ' + Math.round(n || 0).toLocaleString('id-ID');
    }

    function hitung() {
        let subtotal = 0;
        tbody.querySelectorAll('.item-row').forEach(function (row) {
            const qty = parseInt(row.querySelector('.jumlah').value || '0', 10);
            const harga = parseInt(row.querySelector('.harga').value || '0', 10);
            const sub = qty * harga;
            row.querySelector('.subtotal').textContent = format(sub);
            subtotal += sub;
        });
        const ppnPersen = parseFloat(document.querySelector('input[name="ppn_persen"]').value || '0');
        const ppn = Math.round(subtotal * ppnPersen / 100);
        const total = subtotal + ppn;
        document.getElementById('subtotal').textContent = format(subtotal);
        document.getElementById('ppn').textContent = format(ppn);
        document.getElementById('total').textContent = format(total);
    }

    function opsiBarang(selected) {
        let html = '<option value="" data-harga="0">-- pilih barang --</option>';
        barangJson.forEach(function (b) {
            const sel = String(selected) === String(b.id_barang) ? ' selected' : '';
            html += '<option value="' + b.id_barang + '" data-harga="' + b.harga + '"' + sel + '>'
                + b.nama_barang + ' (' + b.satuan + ') — stok ' + b.stok + ' — pokok ' + format(b.harga)
                + '</option>';
        });
        return html;
    }

    function pasangBaris() {
        const i = counter++;
        const tr = document.createElement('tr');
        tr.className = 'item-row';
        tr.innerHTML = '<td><select name="items[' + i + '][idbarang]" class="pilih-barang">' + opsiBarang('') + '</select></td>'
            + '<td><input type="number" name="items[' + i + '][jumlah]" class="jumlah" step="any" value="1"></td>'
            + '<td><input type="number" name="items[' + i + '][harga_satuan]" class="harga" step="any" value="0"></td>'
            + '<td class="r subtotal">0</td>'
            + '<td><button type="button" class="btn kecil danger hapus-baris">Hapus</button></td>';
        tbody.appendChild(tr);
        hitung();
    }

    document.getElementById('tambah-baris').addEventListener('click', pasangBaris);

    tbody.addEventListener('change', function (e) {
        if (e.target.classList.contains('pilih-barang')) {
            const opt = e.target.options[e.target.selectedIndex];
            const harga = parseInt(opt.dataset.harga || '0', 10);
            const input = e.target.closest('.item-row').querySelector('.harga');
            if (parseInt(input.value || '0', 10) === 0) {
                input.value = harga;
            }
        }
        hitung();
    });

    tbody.addEventListener('input', hitung);

    tbody.addEventListener('click', function (e) {
        if (e.target.classList.contains('hapus-baris')) {
            e.target.closest('.item-row').remove();
            hitung();
        }
    });

    document.querySelector('input[name="ppn_persen"]').addEventListener('input', hitung);
    hitung();
})();
</script>
@endpush
