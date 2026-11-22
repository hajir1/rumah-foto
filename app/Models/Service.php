<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Service extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'slug', 'description', 'icon', 'image_path', 'location_type', 'outdoor_fee', 'is_featured', 'sort_order'];

    public const LOCATIONS = [
        'indoor' => 'Indoor (di studio)',
        'outdoor' => 'Outdoor (lokasi Anda)',
        'both' => 'Indoor atau outdoor',
    ];

    protected function casts(): array
    {
        return ['is_featured' => 'boolean', 'outdoor_fee' => 'integer'];
    }

    public function packages(): HasMany
    {
        return $this->hasMany(Package::class);
    }

    /** @return list<string> indoor and/or outdoor */
    public function locations(): array
    {
        return match ($this->location_type) {
            'outdoor' => ['outdoor'],
            'both' => ['indoor', 'outdoor'],
            default => ['indoor'],
        };
    }

    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('sort_order')->orderBy('id');
    }
}
