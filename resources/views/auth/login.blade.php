<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login - Toko Kita</title>
    <link rel="stylesheet" href="{{ asset('css/style.css') }}?v={{ filemtime(public_path('css/style.css')) }}">
</head>
<body class="login-body">
<main class="login-card">
    <div class="login-brand">
        <span class="home-logo">TK</span>
        <div>
            <h1>Toko Kita</h1>
            <p>Masuk ke sistem penjualan</p>
        </div>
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

    <form method="post" action="{{ route('login') }}" class="login-form">
        @csrf

        <label>Username
            <input type="text"
                   name="username"
                   value="{{ old('username') }}"
                   maxlength="45"
                   required
                   autofocus
                   autocomplete="username">
        </label>

        <label>Password
            <input type="password"
                   name="password"
                   required
                   autocomplete="current-password">
        </label>

        <button type="submit" class="btn">Masuk</button>
    </form>

    <p class="login-note">
        Belum punya akun? Hubungi Super Admin untuk dibuatkan akun.
        Pendaftaran publik tidak disediakan.
    </p>
</main>
</body>
</html>
