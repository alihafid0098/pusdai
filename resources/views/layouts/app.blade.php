<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="@yield('meta_description', 'Website resmi Masjid Raya Pusat Dakwah Islam (PUSDAI) Jawa Barat — informasi kajian, layanan umat, agenda, berita syiar, dan donasi.')">
    <link rel="canonical" href="{{ url()->current() }}">
    <link rel="icon" type="image/png" href="{{ asset('images/pusdai-icon.png') }}">

    <meta property="og:site_name" content="PUSDAI Jawa Barat">
    <meta property="og:type" content="website">
    <meta property="og:title" content="@yield('title', 'PUSDAI Jawa Barat')">
    <meta property="og:description" content="@yield('meta_description', 'Website resmi Masjid Raya Pusat Dakwah Islam (PUSDAI) Jawa Barat — informasi kajian, layanan umat, agenda, berita syiar, dan donasi.')">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:image" content="@yield('meta_image', asset('images/pusdai-icon.png'))">

    <title>@yield('title', 'PUSDAI Jawa Barat')</title>

    <link rel="stylesheet" href="{{ asset('css/pusdai.css') }}?v={{ md5_file(public_path('css/pusdai.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/chat-widget.css') }}?v={{ md5_file(public_path('css/chat-widget.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/animations.css') }}?v={{ md5_file(public_path('css/animations.css')) }}">
    <meta name="csrf-token" content="{{ csrf_token() }}">
</head>

<body>

    {{-- Header --}}
    @include('components.header')

    {{-- Isi halaman --}}
    <main>
        @yield('content')
    </main>

    {{-- Footer --}}
    @include('components.footer')

    {{-- AI Chat Widget --}}
    @include('components.chat-widget')

    {{-- Scripts --}}
    <script src="https://unpkg.com/lucide@0.469.0"></script>

    {{-- Smooth Scroll: Lenis --}}
    <script src="https://unpkg.com/lenis@1.1.18/dist/lenis.min.js"></script>

    {{-- GSAP & ScrollTrigger --}}
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/ScrollTrigger.min.js"></script>

    {{-- Motion One (Motion One / Motion) --}}
    <script src="https://cdn.jsdelivr.net/npm/motion@10.18.0/dist/motion.umd.min.js"></script>

    <script src="{{ asset('js/pusdai.js') }}?v={{ md5_file(public_path('js/pusdai.js')) }}"></script>
    <script src="{{ asset('js/animations.js') }}?v={{ md5_file(public_path('js/animations.js')) }}"></script>

    @stack('scripts')

</body>
</html>