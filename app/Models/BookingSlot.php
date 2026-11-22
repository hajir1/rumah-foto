<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookingSlot extends Model
{
    protected $fillable = ['booking_id', 'photographer_id', 'studio_id', 'slot_date', 'start_time', 'end_time'];

    protected function casts(): array
    {
        return ['slot_date' => 'date:Y-m-d'];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }
}
