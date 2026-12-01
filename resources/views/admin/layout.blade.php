<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Admin') - PUSDAI Jawa Barat</title>
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ md5_file(public_path('css/admin.css')) }}">
</head>
<body>

<div class="admin-shell">
    <aside class="admin-sidebar">
        <a class="admin-brand" href="{{ route('admin.dashboard') }}">
            <img src="{{ asset('images/pusdai-icon.png') }}" alt="Logo PUSDAI">
            <span>
                <strong>PUSDAI ADMIN</strong>
                <small>Panel Pengelolaan</small>
            </span>
        </a>

        <nav class="admin-nav" aria-label="Navigasi admin">
            <span class="admin-nav-label">MENU UTAMA</span>
            <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                <span class="admin-nav-icon" aria-hidden="true">⌂</span> Dashboard
            </a>

            <span class="admin-nav-label">KONTEN</span>
            <a href="{{ route('admin.agenda.index') }}" class="{{ request()->routeIs('admin.agenda.*') ? 'active' : '' }}">
                <span class="admin-nav-icon" aria-hidden="true">▦</span> Agenda &amp; Kajian
            </a>
            <a href="{{ route('admin.article.index') }}" class="{{ request()->routeIs('admin.article.*') ? 'active' : '' }}">
                <span class="admin-nav-icon" aria-hidden="true">▤</span> Berita &amp; Artikel
            </a>
            <a href="{{ route('admin.gallery.index') }}" class="{{ request()->routeIs('admin.gallery.*') ? 'active' : '' }}">
                <span class="admin-nav-icon" aria-hidden="true">▧</span> Galeri Foto
            </a>
        </nav>

        <div class="admin-sidebar-bottom">
            <a href="{{ route('beranda') }}" target="_blank" rel="noopener" class="admin-public-link">↗ Lihat situs publik</a>
            <form method="POST" action="{{ route('admin.logout') }}" class="admin-logout">
                @csrf
                <button type="submit">Keluar dari admin</button>
            </form>
        </div>
    </aside>

    <main class="admin-main">
        <header class="admin-topbar">
            <div class="admin-topbar-title">
                <h1>@yield('heading', 'Dashboard')</h1>
                <p>@yield('subheading', 'Kelola konten PUSDAI Jawa Barat')</p>
            </div>
            <div class="admin-topbar-meta">
                <span class="admin-date">{{ now()->format('d M Y') }}</span>
                <span class="admin-user">{{ auth()->user()->name ?? 'Admin' }}</span>
            </div>
        </header>

        @if (session('status'))
            <div class="admin-alert">{{ session('status') }}</div>
        @endif

        @if ($errors->any())
            <div class="admin-alert error">
                <strong>Periksa kembali isian berikut:</strong>
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>
</div>

</body>
</html>
