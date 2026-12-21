<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk Panel Admin - PUSDAI Jawa Barat</title>
    <link rel="icon" type="image/png" href="{{ asset('images/pusdai-icon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ md5_file(public_path('css/admin.css')) }}">
</head>
<body class="login-body">

<div class="login-glow login-glow-emerald" aria-hidden="true"></div>
<div class="login-glow login-glow-amber" aria-hidden="true"></div>

<div class="login-split-card">

    {{-- Panel Kiri: Brand & Hero --}}
    <section class="login-hero">
        <div class="login-hero-top">
            <div class="login-lockup">
                <span class="login-logo-mark">P</span>
                <span class="login-logo-text">PUSDAI</span>
            </div>
        </div>

        <div class="login-hero-body">
            <span class="login-pill">SISTEM INFORMASI BACKEND</span>
            <h1>
                Kelola Syiar &amp;
                <span class="login-gradient-text">Manajemen Dakwah</span>
            </h1>
            <p>
                Selamat datang di panel admin Pusat Dakwah Islam (PUSDAI) Jawa Barat.
                Kelola agenda kajian, pengumuman, berita syiar, dan dokumentasi galeri
                secara terpusat dan responsif.
            </p>
        </div>

        <div class="login-hero-footer">
            <span>&copy; {{ date('Y') }} PUSDAI Jawa Barat</span>
            <span class="login-status">
                <span class="login-status-dot" aria-hidden="true"></span>
                Sistem Aktif
            </span>
        </div>
    </section>

    {{-- Panel Kanan: Form Login --}}
    <section class="login-form-panel">
        <div class="login-form-wrap">
            <div class="login-form-header">
                <h2>Masuk Panel Admin</h2>
                <p>Silakan masuk menggunakan akun admin resmi Anda.</p>
            </div>

            @if ($errors->any())
                <div class="login-alert-error" role="alert">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('admin.login.store') }}" class="login-form">
                @csrf

                <div class="login-field">
                    <label for="email">ALAMAT EMAIL</label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        value="{{ old('email') }}"
                        placeholder="nama@pusdai.or.id"
                        autocomplete="email"
                        required
                        autofocus
                    >
                </div>

                <div class="login-field">
                    <label for="password">PASSWORD</label>
                    <div class="login-password-wrap">
                        <input
                            type="password"
                            id="password"
                            name="password"
                            placeholder="••••••••"
                            autocomplete="current-password"
                            required
                        >
                        <button
                            type="button"
                            class="login-toggle-pw"
                            id="togglePasswordBtn"
                            aria-label="Tampilkan atau sembunyikan kata sandi"
                        >
                            Lihat
                        </button>
                    </div>
                </div>

                <label class="login-remember">
                    <input type="checkbox" name="remember" value="1">
                    <span>Ingat Saya</span>
                </label>

                <button type="submit" class="login-submit-btn">
                    Masuk Sekarang
                </button>
            </form>

            <div class="login-form-footer">
                <a class="login-back" href="{{ route('beranda') }}">&larr; Kembali ke situs utama</a>
                <span class="login-support">Butuh bantuan? Hubungi IT Support PUSDAI.</span>
            </div>
        </div>
    </section>

</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const btn = document.getElementById('togglePasswordBtn');
    const input = document.getElementById('password');
    if (!btn || !input) return;
    btn.addEventListener('click', function () {
        const isPw = input.type === 'password';
        input.type = isPw ? 'text' : 'password';
        btn.textContent = isPw ? 'Tutup' : 'Lihat';
    });
});
</script>

</body>
</html>
