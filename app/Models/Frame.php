<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Frame extends Model
{
    public const CATEGORIES = [
        'minimalis' => 'Minimalis',
        'kayu' => 'Kayu',
        'klasik' => 'Klasik',
        'kanvas' => 'Kanvas',
        'album' => 'Album',
    ];

    protected $fillable = ['name', 'slug', 'category', 'size', 'material', 'price', 'image_path', 'description', 'is_active', 'is_featured', 'sort_order'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'is_featured' => 'boolean', 'price' => 'integer'];
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }
}
