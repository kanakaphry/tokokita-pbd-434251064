@php
    use App\Support\Akses;

    $kasir = request()->is('kasir*');
    $roleId = Akses::id();
    $roleName = Akses::nama();
    $username = session('auth_username', '');
    $beranda = $kasir ? route('kasir.dashboard') : route('admin.dashboard');
    $badgeClass = match ($roleId) {
        1 => 'badge-admin',
        2 => 'badge-kasir',
        3 => 'badge-gudang',
        4 => 'badge-manager',
        default => 'badge-admin',
    };
    $subjudul = match ($roleId) {
        1 => $kasir ? 'Tampilan Kasir' : 'Tampilan Super Admin',
        2 => 'Tampilan Kasir',
        3 => 'Tampilan Admin Gudang',
        4 => 'Tampilan Manager',
        default => 'Tampilan Admin',
    };
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('judul') - Toko Kita</title>
    <link rel="stylesheet" href="{{ asset('css/style.css') }}?v={{ filemtime(public_path('css/style.css')) }}">
</head>
<body>
<aside class="side">
    <a class="brand" href="{{ $beranda }}">Toko Kita<small>{{ $subjudul }}</small></a>

    @if ($kasir)
        <nav>
            @if ($roleId === Akses::SUPER_ADMIN)
                <a href="{{ route('admin.dashboard') }}">Dashboard Admin</a>
            @endif
            <a href="{{ route('kasir.dashboard') }}" @class(['on' => request()->routeIs('kasir.dashboard')])>Dashboard Kasir</a>
            <a href="{{ route('kasir.penjualan.create') }}" @class(['on' => request()->routeIs('kasir.penjualan.create')])>Transaksi Baru</a>
            <a href="{{ route('kasir.penjualan.index') }}" @class(['on' => request()->routeIs('kasir.penjualan.*') && ! request()->routeIs('kasir.penjualan.create')])>{{ $roleId === Akses::KASIR ? 'Riwayat Saya' : 'Riwayat Penjualan' }}</a>
            <a href="{{ route('kasir.stok.index') }}" @class(['on' => request()->routeIs('kasir.stok.*')])>Cek Stok</a>
        </nav>
    @else
        <nav>
            <a href="{{ route('admin.dashboard') }}" @class(['on' => request()->routeIs('admin.dashboard')])>Dashboard</a>

            <p class="nav-sec">Transaksi</p>
            <a href="{{ route('admin.pengadaan.index') }}" @class(['on' => request()->routeIs('admin.pengadaan.*')])>Pengadaan</a>
            <a href="{{ route('admin.penerimaan.index') }}" @class(['on' => request()->routeIs('admin.penerimaan.*')])>Penerimaan</a>
            <a href="{{ route('admin.retur.index') }}" @class(['on' => request()->routeIs('admin.retur.*')])>Retur Vendor</a>
            @if (Akses::lihatPenjualan())
                <a href="{{ route('admin.penjualan.index') }}" @class(['on' => request()->routeIs('admin.penjualan.*')])>Penjualan</a>
            @endif
            <a href="{{ route('admin.stok.index') }}" @class(['on' => request()->routeIs('admin.stok.*')])>Stok Barang</a>
            <a href="{{ route('admin.kartu.index') }}" @class(['on' => request()->routeIs('admin.kartu.*')])>Kartu Stok</a>
            <a href="{{ route('admin.harga.index') }}" @class(['on' => request()->routeIs('admin.harga.*')])>Riwayat Harga</a>

            @if (Akses::lihatLaporan())
                <p class="nav-sec">Laporan</p>
                <a href="{{ route('admin.laporan.index') }}" @class(['on' => request()->routeIs('admin.laporan.*')])>Rekap Penjualan</a>
            @endif

            @if (Akses::kelolaMaster())
                <p class="nav-sec">Master Data</p>
                @foreach (config('master') as $nama => $c)
                    <a href="{{ route($nama . '.index') }}" @class(['on' => request()->routeIs($nama . '.*')])>{{ $c['judul'] }}</a>
                @endforeach
            @endif
        </nav>
    @endif

    <div class="userbox">
        <span>{{ $username }}</span>
        <small>{{ $roleName }}</small>
        <form method="post" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="logout">Keluar</button>
        </form>
    </div>
</aside>
<main>
    <div class="bar">
        <div>
            <span class="badge {{ $badgeClass }}">{{ $roleName }}</span>
            <h1>@yield('judul')</h1>
            <p class="muted bar-user">Masuk sebagai <strong>{{ $username }}</strong></p>
        </div>
        @yield('aksi')
    </div>

    @if (session('success'))
        <p class="ok">{{ session('success') }}</p>
    @endif
    @if (session('error'))
        <p class="err">{{ session('error') }}</p>
    @endif
    @foreach ($errors->all() as $galat)
        <p class="err">{{ $galat }}</p>
    @endforeach

    @yield('isi')
</main>
@stack('scripts')
</body>
</html>
