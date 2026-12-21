<?php

namespace App\Services;

use App\Models\MediaFile;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Menyimpan file unggahan admin ke disk publik sekaligus ke database (media_files)
 * agar poster/foto tidak hilang saat container di-redeploy pada hosting ephemeral.
 */
class MediaStorage
{
    public static function store(UploadedFile $file, string $directory): string
    {
        $path = $file->store($directory, 'public');
        $bytes = file_get_contents($file->getRealPath());

        if ($bytes !== false) {
            MediaFile::updateOrCreate(
                ['path' => $path],
                [
                    'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
                    'content' => base64_encode($bytes),
                ]
            );
        }

        return $path;
    }

    public static function delete(?string $path): void
    {
        if (blank($path) || str_starts_with($path, 'images/')) {
            return;
        }

        Storage::disk('public')->delete($path);
        MediaFile::where('path', $path)->delete();
    }

    public static function url(?string $path): string
    {
        if (blank($path)) {
            return '';
        }

        if (str_starts_with($path, 'images/')) {
            return asset($path);
        }

        return route('media.show', ['path' => ltrim($path, '/')]);
    }
}
