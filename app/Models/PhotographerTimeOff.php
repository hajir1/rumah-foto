<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PhotographerTimeOff extends Model
{
    protected $table = 'photographer_time_off';

    protected $fillable = ['photographer_id', 'date', 'reason'];

    protected function casts(): array
    {
        return ['date' => 'date:Y-m-d'];
    }

    public function photographer(): BelongsTo
    {
        return $this->belongsTo(Photographer::class);
    }
}
