<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class GalleryItem extends Model
{
    public const CATEGORIES = [
        'keluarga' => 'Keluarga',
        'personal' => 'Personal',
        'maternity' => 'Maternity',
        'grup' => 'Grup',
        'outdoor' => 'Outdoor',
    ];

    protected $fillable = ['title', 'category', 'image_path', 'is_published', 'sort_order'];

    protected function casts(): array
    {
        return ['is_published' => 'boolean'];
    }

    public function scopePublished(Builder $query): void
    {
        $query->where('is_published', true)->orderBy('sort_order')->orderBy('id');
    }
}
