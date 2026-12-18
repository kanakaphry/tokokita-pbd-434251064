@php
    $roleId = (int) session('auth_role_id', 0);
    $kembali = in_array($roleId, [1, 3, 4], true)
        ? route('admin.dashboard')
        : ($roleId === 2 ? route('kasir.dashboard') : route('login'));
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Akses Ditolak - Toko Kita</title>
    <link rel="stylesheet" href="{{ asset('css/style.css') }}?v={{ filemtime(public_path('css/style.css')) }}">
</head>
<body class="login-body">
<main class="login-card">
    <div class="login-brand">
        <span class="home-logo">TK</span>
        <div>
            <h1>Akses ditolak</h1>
            <p>Halaman ini tidak tersedia untuk role Anda.</p>
        </div>
    </div>

    <p class="err">
        {{ $exception->getMessage() ?: 'Anda tidak memiliki akses ke halaman ini.' }}
    </p>

    <div class="form-aksi">
        <a class="btn" href="{{ $kembali }}">Kembali ke dashboard</a>
    </div>
</main>
</body>
</html>
