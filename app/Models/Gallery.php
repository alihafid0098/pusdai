<?php

namespace App\Models;

use App\Services\MediaStorage;
use Illuminate\Database\Eloquent\Model;

class Gallery extends Model
{
    protected $fillable = ['judul', 'gambar', 'kategori', 'urutan'];

    protected $casts = ['urutan' => 'integer'];

    public function getGambarUrlAttribute(): string
    {
        return MediaStorage::url($this->gambar);
    }
}
