<form method="get" class="calc">
    <strong>Kalkulator diskon</strong>
    <input type="number" min="0" name="total" placeholder="Total (Rp)" value="{{ request('total') }}">
    <input type="number" min="0" max="100" step="any" name="persen" placeholder="Persen %" value="{{ request('persen') }}">
    <button class="btn">Hitung</button>
    @isset($diskon)
        <span class="hasil">Diskon: Rp {{ number_format($diskon, 0, ',', '.') }}</span>
    @endisset
</form>
