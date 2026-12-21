<?php

namespace App\Models;

use App\Services\MediaStorage;
use Illuminate\Database\Eloquent\Model;

class Announcement extends Model
{
    protected $fillable = ['judul', 'isi', 'gambar', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public function getGambarUrlAttribute(): string
    {
        return MediaStorage::url($this->gambar);
    }
}
