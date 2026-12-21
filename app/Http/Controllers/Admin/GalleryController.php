<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Gallery;
use App\Services\MediaStorage;
use Illuminate\Http\Request;

class GalleryController extends Controller
{
    public function index()
    {
        return view('admin.gallery.index', [
            'galleries' => Gallery::orderBy('urutan')->latest('id')->paginate(18),
        ]);
    }

    public function create()
    {
        return view('admin.gallery.form', ['gallery' => new Gallery()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'judul' => ['required', 'string', 'max:150'],
            'kategori' => ['nullable', 'string', 'max:60'],
            'urutan' => ['nullable', 'integer', 'min:0', 'max:999'],
            'gambar' => ['required', 'image', 'max:5120'],
        ]);

        $data['gambar'] = MediaStorage::store($request->file('gambar'), 'galleries');
        $data['urutan'] = $data['urutan'] ?? 0;

        Gallery::create($data);

        return redirect()->route('admin.gallery.index')
            ->with('status', 'Foto berhasil diunggah.');
    }

    public function edit(Gallery $gallery)
    {
        return view('admin.gallery.form', ['gallery' => $gallery]);
    }

    public function update(Request $request, Gallery $gallery)
    {
        $data = $request->validate([
            'judul' => ['required', 'string', 'max:150'],
            'kategori' => ['nullable', 'string', 'max:60'],
            'urutan' => ['nullable', 'integer', 'min:0', 'max:999'],
            'gambar' => ['nullable', 'image', 'max:5120'],
        ]);

        if ($request->hasFile('gambar')) {
            MediaStorage::delete($gallery->gambar);
            $data['gambar'] = MediaStorage::store($request->file('gambar'), 'galleries');
        }

        $gallery->update($data);

        return redirect()->route('admin.gallery.index')
            ->with('status', 'Foto berhasil diperbarui.');
    }

    public function destroy(Gallery $gallery)
    {
        MediaStorage::delete($gallery->gambar);
        $gallery->delete();

        return redirect()->route('admin.gallery.index')
            ->with('status', 'Foto dihapus.');
    }
}
