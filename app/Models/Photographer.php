<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Photographer extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name', 'slug', 'title', 'bio', 'photo_path', 'session_fee', 'portfolio', 'service_slugs',
        'experience_years', 'is_active', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'portfolio' => 'array',
            'service_slugs' => 'array',
            'is_active' => 'boolean',
            'session_fee' => 'integer',
        ];
    }

    public function timeOff(): HasMany
    {
        return $this->hasMany(PhotographerTimeOff::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('sort_order')->orderBy('id');
    }

    /** Whether this photographer takes bookings for the given service. */
    public function handles(string $serviceSlug): bool
    {
        return empty($this->service_slugs) || in_array($serviceSlug, $this->service_slugs, true);
    }
}
