@extends('admin.layout')

@section('title', 'Dashboard')
@section('heading', 'Dashboard Analytics')
@section('subheading', 'Ringkasan pengelolaan konten PUSDAI')

@section('content')

<section class="admin-welcome">
    <div>
        <span class="admin-eyebrow">PANEL PENGELOLAAN PUSDAI</span>
        <h2>Selamat datang kembali, {{ auth()->user()->name ?? 'Admin' }}!</h2>
        <p>Pantau agenda, kajian, berita, dan galeri PUSDAI Jawa Barat dari satu tempat.</p>
    </div>
    <a href="{{ route('admin.agenda.create') }}" class="admin-btn">
        <span aria-hidden="true">＋</span> Tambah Kegiatan
    </a>
</section>

<section class="admin-stats admin-stats-dashboard" aria-label="Ringkasan konten">
    <article class="stat-card">
        <span>Kajian rutin</span>
        <strong>{{ $totalKajian }}</strong>
        <small>Jadwal kajian</small>
    </article>
    <article class="stat-card">
        <span>Kegiatan</span>
        <strong>{{ $totalKegiatan }}</strong>
        <small>Agenda kegiatan</small>
    </article>
    <article class="stat-card">
        <span>Berita &amp; artikel</span>
        <strong>{{ $totalBerita }}</strong>
        <small>Konten tersimpan</small>
    </article>
    <article class="stat-card">
        <span>Galeri foto</span>
        <strong>{{ $totalGaleri }}</strong>
        <small>Dokumentasi tersimpan</small>
    </article>
</section>

<div class="admin-dashboard-grid">
    <section class="admin-card admin-dashboard-recent">
        <div class="admin-card-head">
            <div>
                <span class="admin-eyebrow">AKTIVITAS</span>
                <h2>Kegiatan terbaru</h2>
            </div>
            <a href="{{ route('admin.agenda.index') }}" class="admin-text-link">Lihat semua →</a>
        </div>

        @if ($agendaTerbaru->isEmpty())
            <div class="admin-empty-state">
                <span aria-hidden="true">▦</span>
                <strong>Belum ada agenda</strong>
                <p>Tambahkan kegiatan atau kajian pertama dari panel Agenda &amp; Kajian.</p>
                <a href="{{ route('admin.agenda.create') }}" class="admin-btn">Tambah agenda</a>
            </div>
        @else
            <ul class="admin-list">
                @foreach ($agendaTerbaru as $agenda)
                    <li>
                        <div class="admin-list-icon" aria-hidden="true">▦</div>
                        <div class="admin-list-copy">
                            <strong>{{ $agenda->judul }}</strong>
                            <small>{{ $agenda->is_rutin ? 'Kajian mingguan' : 'Kegiatan' }} · {{ $agenda->hari ?: ($agenda->tanggal?->format('d M Y') ?? 'Tanggal menyusul') }}</small>
                        </div>
                        <a href="{{ route('admin.agenda.edit', $agenda) }}">Edit</a>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    <aside class="admin-card admin-dashboard-shortcuts">
        <div class="admin-card-head">
            <div>
                <span class="admin-eyebrow">PINTASAN</span>
                <h2>Kelola konten</h2>
            </div>
        </div>

        <a class="admin-shortcut" href="{{ route('admin.agenda.create') }}">
            <span class="admin-shortcut-icon">＋</span>
            <span><strong>Buat kegiatan atau kajian</strong><small>Jadwal, pemateri, dan poster</small></span>
            <span aria-hidden="true">→</span>
        </a>
        <a class="admin-shortcut" href="{{ route('admin.article.create') }}">
            <span class="admin-shortcut-icon">✎</span>
            <span><strong>Tulis berita</strong><small>Artikel dan kabar terbaru</small></span>
            <span aria-hidden="true">→</span>
        </a>
        <a class="admin-shortcut" href="{{ route('admin.gallery.create') }}">
            <span class="admin-shortcut-icon">▧</span>
            <span><strong>Unggah foto galeri</strong><small>Dokumentasi kegiatan PUSDAI</small></span>
            <span aria-hidden="true">→</span>
        </a>
        <a class="admin-shortcut admin-shortcut-muted" href="{{ route('beranda') }}" target="_blank" rel="noopener">
            <span class="admin-shortcut-icon">↗</span>
            <span><strong>Lihat situs publik</strong><small>Buka halaman yang dilihat pengunjung</small></span>
            <span aria-hidden="true">→</span>
        </a>
    </aside>
</div>

@endsection
