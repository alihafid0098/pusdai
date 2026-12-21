<?php

namespace App\Http\Controllers;

use App\Models\MediaFile;
use Illuminate\Support\Facades\Storage;

class MediaController extends Controller
{
    public function show(string $path)
    {
        $path = ltrim($path, '/');

        if ($path === '' || str_contains($path, '..')) {
            abort(404);
        }

        $disk = Storage::disk('public');

        if ($disk->exists($path)) {
            $mime = $disk->mimeType($path) ?: 'application/octet-stream';

            return response($disk->get($path), 200, [
                'Content-Type' => $mime,
                'Cache-Control' => 'public, max-age=2592000',
            ]);
        }

        $media = MediaFile::where('path', $path)->first();

        if (! $media) {
            abort(404);
        }

        $binary = base64_decode($media->content, true);

        if ($binary === false) {
            abort(404);
        }

        try {
            $disk->put($path, $binary);
        } catch (\Throwable) {
            // Abaikan jika disk read-only; tetap kirim response dari database
        }

        return response($binary, 200, [
            'Content-Type' => $media->mime_type,
            'Cache-Control' => 'public, max-age=2592000',
        ]);
    }
}
