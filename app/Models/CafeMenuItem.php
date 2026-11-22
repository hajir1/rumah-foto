<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class CafeMenuItem extends Model
{
    public const CATEGORIES = [
        'kopi' => 'Kopi',
        'non-kopi' => 'Non-kopi',
        'makanan' => 'Makanan',
        'camilan' => 'Camilan',
    ];

    protected $fillable = ['name', 'category', 'price', 'image_path', 'description', 'is_available', 'is_featured', 'sort_order'];

    protected function casts(): array
    {
        return ['is_available' => 'boolean', 'is_featured' => 'boolean', 'price' => 'integer'];
    }

    public function scopeAvailable(Builder $query): void
    {
        $query->where('is_available', true);
    }
}
