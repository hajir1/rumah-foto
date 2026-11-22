<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class CafePhoto extends Model
{
    public const CATEGORIES = [
        'cafe' => 'Cafe',
        'suasana' => 'Suasana',
        'menu' => 'Menu',
    ];

    protected $fillable = ['title', 'category', 'image_path', 'is_featured', 'is_published', 'sort_order'];

    protected function casts(): array
    {
        return ['is_featured' => 'boolean', 'is_published' => 'boolean'];
    }

    public function scopePublished(Builder $query): void
    {
        $query->where('is_published', true)->orderBy('sort_order')->orderBy('id');
    }
}
