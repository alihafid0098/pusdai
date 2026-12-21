<?php

namespace App\Http\Controllers;

class PusdaiController extends Controller
{
    public function beranda()
    {
        $agendaBeranda = \App\Models\Agenda::kegiatan()
            ->terbit()
            ->where(function ($query) {
                $query->whereNull('tanggal')
                    ->orWhereDate('tanggal', '>=', today());
            })
            ->orderByRaw('tanggal IS NULL')
            ->orderBy('tanggal')
            ->take(3)
            ->get();

        $urutanHari = ['Senin', 'Selasa', 'Rabu', 'Kamis', "Jum'at", 'Sabtu', 'Ahad'];
        $kajianBeranda = \App\Models\Agenda::rutin()
            ->terbit()
            ->get()
            ->sortBy(fn ($item) => array_search($item->hari, $urutanHari, true) === false ? 99 : array_search($item->hari, $urutanHari, true))
            ->take(8)
            ->values();

        $beritaTerbaru = \App\Models\Article::terbit()
            ->latest('published_at')
            ->take(3)
            ->get();

        return view('beranda', compact('agendaBeranda', 'kajianBeranda', 'beritaTerbaru'));
    }

    public function sejarah()
    {
        return view('pages.sejarah');
    }

    public function profil()
    {
        return view('pages.profil');
    }

    public function layanan()
    {
        return view('pages.layanan');
    }

    public function sewa()
    {
        return view('pages.sewa');
    }

    public function jenazah()
    {
        return view('pages.jenazah');
    }

    public function streaming()
    {
        return view('pages.streaming');
    }

    public function academy()
    {
        return view('pages.academy');
    }

    public function galeri()
    {
        $galleries = \App\Models\Gallery::orderBy('urutan')->latest('id')->get();

        return view('pages.galeri', compact('galleries'));
    }

    public function berita()
    {
        $artikel = \App\Models\Article::terbit()
            ->latest('published_at')
            ->paginate(9);

        return view('pages.berita', compact('artikel'));
    }

    public function beritaDetail($slug)
    {
        $article = \App\Models\Article::terbit()->where('slug', $slug)->firstOrFail();

        $lainnya = \App\Models\Article::terbit()
            ->where('id', '!=', $article->id)
            ->latest('published_at')
            ->take(3)
            ->get();

        return view('pages.berita-detail', compact('article', 'lainnya'));
    }

    public function agenda()
    {
        $urutanHari = ['Senin', 'Selasa', 'Rabu', 'Kamis', "Jum'at", 'Sabtu', 'Ahad'];

        $kajianRutin = \App\Models\Agenda::rutin()
            ->terbit()
            ->get()
            ->sortBy(fn ($item) => array_search($item->hari, $urutanHari, true) === false ? 99 : array_search($item->hari, $urutanHari, true))
            ->values();

        $kegiatan = \App\Models\Agenda::kegiatan()
            ->terbit()
            ->orderByRaw('tanggal IS NULL')
            ->orderBy('tanggal')
            ->get();

        return view('pages.agenda', compact('kajianRutin', 'kegiatan'));
    }

    public function donasi()
    {
        return view('pages.donasi');
    }

    public function kontak()
    {
        return view('pages.kontak');
    }

    public function kirimKontak(\Illuminate\Http\Request $request)
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150'],
            'subjek' => ['required', 'string', 'max:150'],
            'pesan' => ['required', 'string', 'max:2000'],
        ]);

        \Illuminate\Support\Facades\Log::info('Pesan kontak masuk', [
            'nama' => $data['nama'],
            'email' => $data['email'],
            'subjek' => $data['subjek'],
        ]);

        return back()->with('status', 'Terima kasih, pesan Anda telah diterima oleh tim PUSDAI Jawa Barat.');
    }

    public function konsultasi()
    {
        return view('pages.konsultasi');
    }

    public function kirimKonsultasi(\Illuminate\Http\Request $request)
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150'],
            'kategori' => ['required', 'string', 'in:fiqih,zakat,keluarga,lainnya'],
            'pertanyaan' => ['required', 'string', 'max:3000'],
        ]);

        \Illuminate\Support\Facades\Log::info('Pertanyaan konsultasi masuk', [
            'nama' => $data['nama'],
            'email' => $data['email'],
            'kategori' => $data['kategori'],
        ]);

        return back()->with('status', 'Pertanyaan konsultasi Anda telah diterima. Tim asatidz/sekretariat PUSDAI akan menindaklanjutinya.');
    }

    public function faraid()
    {
        return view('pages.faraid');
    }

    public function sitemap()
    {
        $routes = [
            'beranda',
            'sejarah',
            'profil',
            'layanan',
            'layanan.sewa',
            'layanan.jenazah',
            'streaming',
            'academy',
            'galeri',
            'berita',
            'agenda',
            'donasi',
            'kontak',
            'konsultasi',
            'faraid',
            'perpustakaan',
        ];

        $urls = collect($routes)->map(fn ($name) => [
            'loc' => route($name),
            'lastmod' => now()->toDateString(),
        ]);

        $articles = \App\Models\Article::terbit()
            ->latest('published_at')
            ->get(['slug', 'published_at', 'updated_at'])
            ->map(fn ($article) => [
                'loc' => route('berita.detail', $article->slug),
                'lastmod' => ($article->updated_at ?? $article->published_at ?? now())->toDateString(),
            ]);

        return response()
            ->view('sitemap', ['urls' => $urls->merge($articles)])
            ->header('Content-Type', 'application/xml');
    }

    public function perpustakaan()
    {
        return view('pages.perpustakaan');
    }
}
