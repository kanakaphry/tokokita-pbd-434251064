@extends('layouts.app')

@section('judul', 'Transaksi Penjualan')

@section('aksi')
    <a class="btn alt" href="{{ route($prefix . '.penjualan.index') }}">&larr; Kembali</a>
@endsection

@section('isi')
@php
    $items = old('items', [['idbarang' => '', 'jumlah' => 1]]);
    if (count($items) === 0) {
        $items = [['idbarang' => '', 'jumlah' => 1]];
    }
@endphp

@if (count($barang) === 0)
    <p class="err">Tidak ada barang aktif yang memiliki stok. Lakukan penerimaan barang terlebih dahulu.</p>
@else
<form method="post" action="{{ route($prefix . '.penjualan.store') }}" class="form-lebar" id="form-jual">
    @csrf

    <div class="form-grid">
        <label>Kasir
            <input type="text" value="{{ session('auth_username') }}" readonly>
        </label>

        <label>Margin penjualan
            <select name="idmargin_penjualan" id="margin" required>
                @foreach ($margin as $m)
                    <option value="{{ $m->id_margin }}" data-persen="{{ $m->persen }}" @selected((string) old('idmargin_penjualan', $margin[0]->id_margin ?? '') === (string) $m->id_margin)>{{ $m->persen }}%</option>
                @endforeach
            </select>
        </label>

        <label>Diskon (%)
            <input type="number" name="diskon_persen" id="diskon" min="0" max="100" step="any" value="{{ old('diskon_persen', 0) }}">
        </label>

        <label>PPN (%)
            <input type="number" name="ppn_persen" id="ppn-persen" min="0" max="100" step="any" value="{{ old('ppn_persen', 11) }}">
        </label>

        <label>Metode bayar
            <select name="metode_bayar" id="metode" required>
                @foreach (['Tunai', 'Transfer', 'Kartu'] as $m)
                    <option value="{{ $m }}" @selected(old('metode_bayar', 'Tunai') === $m)>{{ $m }}</option>
                @endforeach
            </select>
        </label>

        <label>Catatan
            <input type="text" name="catatan" maxlength="255" value="{{ old('catatan') }}" placeholder="Opsional">
        </label>
    </div>

    <div class="sec-head">
        <h2>Barang dijual</h2>
        <button type="button" class="btn kecil" id="tambah-baris">+ Tambah baris</button>
    </div>

    <div class="wrap">
        <table class="items-table">
            <thead>
                <tr><th>Barang</th><th class="r">Stok</th><th class="r">Jumlah</th><th class="r">Harga jual</th><th class="r">Subtotal</th><th></th></tr>
            </thead>
            <tbody id="baris-barang">
                @foreach ($items as $i => $item)
                    <tr class="item-row">
                        <td>
                            <select name="items[{{ $i }}][idbarang]" class="pilih-barang">
                                <option value="" data-harga="0" data-stok="0">-- pilih barang --</option>
                                @foreach ($barang as $b)
                                    <option value="{{ $b->id_barang }}" data-harga="{{ $b->harga }}" data-stok="{{ $b->stok }}" @selected((string) ($item['idbarang'] ?? '') === (string) $b->id_barang)>
                                        {{ $b->nama_barang }} ({{ $b->satuan }}) &mdash; stok {{ $b->stok }} &mdash; pokok Rp {{ number_format($b->harga, 0, ',', '.') }}
                                    </option>
                                @endforeach
                            </select>
                        </td>
                        <td class="r stok-sel">-</td>
                        <td><input type="number" name="items[{{ $i }}][jumlah]" class="jumlah" min="1" value="{{ $item['jumlah'] ?? 1 }}"></td>
                        <td class="r harga-jual">0</td>
                        <td class="r subtotal">0</td>
                        <td><button type="button" class="btn kecil danger hapus-baris">Hapus</button></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="pos-grid">
        <div class="pos-info">
            <p class="muted">Harga jual dihitung otomatis: <strong>harga pokok &times; (1 + margin)</strong>. Harga pokok diambil dari harga beli terakhir.</p>
            <p class="muted">PPN dihitung setelah diskon. Pembayaran tidak boleh kurang dari total.</p>
        </div>
        <div class="ringkasan-bayar">
            <div class="ringkasan-angka"><span>Subtotal</span><b id="subtotal">0</b></div>
            <div class="ringkasan-angka"><span>Diskon</span><b id="diskon-nilai">0</b></div>
            <div class="ringkasan-angka"><span>PPN</span><b id="ppn-nilai">0</b></div>
            <div class="ringkasan-angka total"><span>Total</span><b id="total">0</b></div>
            <label class="bayar">Jumlah bayar
                <input type="number" name="jumlah_bayar" id="jumlah-bayar" min="0" value="{{ old('jumlah_bayar', 0) }}" required>
            </label>
            <button type="button" class="btn kecil alt" id="uang-pas">Uang pas</button>
            <div class="ringkasan-angka"><span>Kembalian</span><b id="kembalian">0</b></div>
            <p class="err" id="kurang" hidden>Jumlah bayar kurang dari total.</p>
        </div>
    </div>

    <div class="form-aksi">
        <button class="btn" id="simpan-jual">Simpan Penjualan</button>
        <a class="btn alt" href="{{ route($prefix . '.penjualan.index') }}">Batal</a>
    </div>
</form>
@endif
@endsection

@push('scripts')
<script>
(function () {
    if (! document.getElementById('form-jual')) {
        return;
    }

    let counter = {{ count($items) }};
    const tbody = document.getElementById('baris-barang');
    const barangJson = @json($barang);
    const margin = document.getElementById('margin');
    const diskon = document.getElementById('diskon');
    const ppnPersen = document.getElementById('ppn-persen');
    const bayar = document.getElementById('jumlah-bayar');
    const kurang = document.getElementById('kurang');

    function format(n) {
        return 'Rp ' + Math.round(n || 0).toLocaleString('id-ID');
    }

    function persenMargin() {
        if (!margin) return 0;
        const opt = margin.options[margin.selectedIndex];
        return parseFloat(opt.dataset.persen || '0');
    }

    function hitung() {
        let subtotal = 0;

        tbody.querySelectorAll('.item-row').forEach(function (row) {
            const pilih = row.querySelector('.pilih-barang');
            const opt = pilih.options[pilih.selectedIndex];
            const stok = parseInt(opt.dataset.stok || '0', 10);
            const pokok = parseInt(opt.dataset.harga || '0', 10);
            const qty = parseInt(row.querySelector('.jumlah').value || '0', 10);
            const harga = Math.round(pokok * (1 + persenMargin() / 100));
            const sub = Math.max(0, qty) * harga;

            row.querySelector('.stok-sel').textContent = pilih.value ? stok : '-';
            row.querySelector('.harga-jual').textContent = format(harga);
            row.querySelector('.subtotal').textContent = format(sub);
            subtotal += sub;
        });

        const diskonPersen = parseFloat(diskon.value || '0');
        const diskonNilai = Math.round(subtotal * diskonPersen / 100);
        const ppn = Math.round((subtotal - diskonNilai) * parseFloat(ppnPersen.value || '0') / 100);
        const total = subtotal - diskonNilai + ppn;
        const bayarNilai = parseFloat(bayar.value || '0');
        const kembali = bayarNilai - total;

        document.getElementById('subtotal').textContent = format(subtotal);
        document.getElementById('diskon-nilai').textContent = format(diskonNilai);
        document.getElementById('ppn-nilai').textContent = format(ppn);
        document.getElementById('total').textContent = format(total);
        document.getElementById('kembalian').textContent = format(Math.max(0, kembali));
        document.getElementById('kembalian').classList.toggle('low', kembali < 0);
        kurang.hidden = bayarNilai >= total || total === 0;
    }

    function opsiBarang(selected) {
        let html = '<option value="" data-harga="0" data-stok="0">-- pilih barang --</option>';
        barangJson.forEach(function (b) {
            const sel = String(selected) === String(b.id_barang) ? ' selected' : '';
            html += '<option value="' + b.id_barang + '" data-harga="' + b.harga + '" data-stok="' + b.stok + '"' + sel + '>'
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
            + '<td class="r stok-sel">-</td>'
            + '<td><input type="number" name="items[' + i + '][jumlah]" class="jumlah" min="1" value="1"></td>'
            + '<td class="r harga-jual">0</td>'
            + '<td class="r subtotal">0</td>'
            + '<td><button type="button" class="btn kecil danger hapus-baris">Hapus</button></td>';
        tbody.appendChild(tr);
        hitung();
    }

    document.getElementById('tambah-baris').addEventListener('click', pasangBaris);
    tbody.addEventListener('input', hitung);
    tbody.addEventListener('change', function (e) {
        if (e.target.classList.contains('pilih-barang')) {
            const opt = e.target.options[e.target.selectedIndex];
            const stok = parseInt(opt.dataset.stok || '0', 10);
            const qty = e.target.closest('.item-row').querySelector('.jumlah');
            qty.max = stok > 0 ? stok : 1;
            if (stok > 0 && parseInt(qty.value || '0', 10) > stok) {
                qty.value = stok;
            }
        }
        hitung();
    });
    tbody.addEventListener('click', function (e) {
        if (e.target.classList.contains('hapus-baris')) {
            e.target.closest('.item-row').remove();
            hitung();
        }
    });

    margin.addEventListener('change', hitung);
    diskon.addEventListener('input', hitung);
    ppnPersen.addEventListener('input', hitung);
    bayar.addEventListener('input', hitung);
    document.getElementById('uang-pas').addEventListener('click', function () {
        const totalText = document.getElementById('total').textContent;
        bayar.value = Math.round(parseFloat(totalText.replace(/[^0-9]/g, '')) || 0);
        hitung();
    });

    hitung();
})();
</script>
@endpush
