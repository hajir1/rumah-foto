<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Package extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'service_id', 'name', 'slug', 'price', 'slot_count', 'max_extra_slots', 'extra_slot_price',
        'included_people', 'included_prints', 'included_mua', 'facilities', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'facilities' => 'array',
            'is_active' => 'boolean',
            'price' => 'integer',
            'slot_count' => 'integer',
            'max_extra_slots' => 'integer',
            'extra_slot_price' => 'integer',
            'included_people' => 'integer',
            'included_prints' => 'integer',
            'included_mua' => 'integer',
        ];
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }
}
