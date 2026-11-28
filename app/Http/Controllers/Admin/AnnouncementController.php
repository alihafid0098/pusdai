<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class AnnouncementController extends Controller
{
    public function index()
    {
        return view('admin.announcement.index', [
            'announcements' => Announcement::latest()->paginate(15),
        ]);
    }

    public function create()
    {
        return view('admin.announcement.form', ['announcement' => new Announcement()]);
    }

    public function store(Request $request)
    {
        Announcement::create($this->validated($request));

        return redirect()->route('admin.announcement.index')
            ->with('status', 'Informasi berhasil ditambahkan.');
    }

    public function edit(Announcement $announcement)
    {
        return view('admin.announcement.form', ['announcement' => $announcement]);
    }

    public function update(Request $request, Announcement $announcement)
    {
        $previousImage = $announcement->gambar;
        $data = $this->validated($request);
        $announcement->update($data);

        if (!empty($data['gambar']) && $previousImage) {
            Storage::disk('public')->delete($previousImage);
        }

        return redirect()->route('admin.announcement.index')
            ->with('status', 'Informasi berhasil diperbarui.');
    }

    public function destroy(Announcement $announcement)
    {
        if ($announcement->gambar) {
            Storage::disk('public')->delete($announcement->gambar);
        }

        $announcement->delete();

        return redirect()->route('admin.announcement.index')
            ->with('status', 'Informasi dihapus.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'judul' => ['required', 'string', 'max:150'],
            'isi' => ['required', 'string', 'max:1000'],
            'gambar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        if ($request->hasFile('gambar')) {
            $data['gambar'] = $request->file('gambar')->store('announcements', 'public');
        } else {
            unset($data['gambar']);
        }

        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
