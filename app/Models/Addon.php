<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Addon extends Model
{
    public const EXTRA_PERSON = 'extra_person';

    public const PRINT = 'print';

    public const MUA = 'mua';

    public const COSTUME = 'costume';

    protected $fillable = ['code', 'name', 'description', 'unit_label', 'price', 'minutes_per_unit', 'blocks_studio', 'max_quantity', 'is_active'];

    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'minutes_per_unit' => 'integer',
            'blocks_studio' => 'boolean',
            'max_quantity' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }
}
