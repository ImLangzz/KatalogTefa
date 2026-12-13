<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Katalog TEFA') · Katalog TEFA</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <header class="site-header">
        <div class="nav-shell">
            <a class="brand" href="{{ route('catalog.index') }}"><span class="brand-mark">T</span><span>Katalog <b>TEFA</b></span></a>
            <button class="menu-toggle" type="button" aria-expanded="false" aria-label="Buka navigasi">☰</button>
            <nav class="main-nav" aria-label="Navigasi utama">
                @auth
                    <a class="{{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}">{{ auth()->user()->isAdmin() ? 'Dashboard admin' : 'Dashboard' }}</a>
                    <span class="role-pill {{ auth()->user()->role }}">{{ auth()->user()->role === 'admin' ? 'Admin' : (auth()->user()->role === 'seller' ? 'Pedagang' : 'Pengunjung') }}</span>
                    <span class="nav-user">{{ auth()->user()->name }}</span>
                    <form method="POST" action="{{ route('logout') }}">@csrf<button class="nav-logout" type="submit">Keluar</button></form>
                @else
                    <a href="{{ route('login') }}">Masuk</a>
                    <a class="button button-small" href="{{ route('register') }}">Daftar</a>
                @endauth
            </nav>
        </div>
    </header>

    @if (session('success'))
        <div class="flash flash-success" role="status">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="flash flash-error" role="alert">
            <strong>Periksa kembali data yang dimasukkan.</strong>
            <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <main>@yield('content')</main>
    <footer class="site-footer"><div class="footer-inner"><a class="brand" href="{{ route('catalog.index') }}">Katalog <b>TEFA</b></a><span>Ruang digital produk unggulan Teaching Factory.</span></div></footer>
</body>
</html>
