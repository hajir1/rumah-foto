<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class MakeupArtist extends Model
{
    protected $fillable = ['name', 'instagram', 'specialty', 'photo_path', 'is_active', 'sort_order'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true)->orderBy('sort_order')->orderBy('id');
    }

    public function instagramUrl(): string
    {
        return 'https://instagram.com/'.ltrim($this->instagram, '@');
    }
}
