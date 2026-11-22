<?php

namespace App\Models;

use App\Enums\BookingStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Booking extends Model
{
    use SoftDeletes;

    /** Minutes a pending booking keeps its slots before it expires. */
    public const HOLD_MINUTES = 15;

    protected $fillable = [
        'code', 'customer_id', 'studio_id', 'package_id', 'photographer_id', 'theme_id', 'location_type', 'location_address',
        'background_id', 'voucher_id', 'booking_date', 'dp_amount', 'paid_amount', 'dp_paid_at', 'fully_paid_at',
        'start_time', 'end_time', 'session_minutes', 'people_count', 'print_count', 'total_price',
        'price_breakdown', 'status', 'expires_at', 'consent_social', 'notes', 'quiz_answers',
    ];

    protected function casts(): array
    {
        return [
            'booking_date' => 'date:Y-m-d',
            'expires_at' => 'datetime',
            'dp_paid_at' => 'datetime',
            'fully_paid_at' => 'datetime',
            'dp_amount' => 'integer',
            'paid_amount' => 'integer',
            'price_breakdown' => 'array',
            'quiz_answers' => 'array',
            'consent_social' => 'boolean',
            'status' => BookingStatus::class,
            'total_price' => 'integer',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function studio(): BelongsTo
    {
        return $this->belongsTo(Studio::class);
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class)->withTrashed();
    }

    public function photographer(): BelongsTo
    {
        return $this->belongsTo(Photographer::class)->withTrashed();
    }

    public function theme(): BelongsTo
    {
        return $this->belongsTo(Theme::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /** What is still owed after the payments received so far. */
    public function balanceDue(): int
    {
        return max(0, $this->total_price - $this->paid_amount);
    }

    public function addons(): HasMany
    {
        return $this->hasMany(BookingAddon::class);
    }

    public function slots(): HasMany
    {
        return $this->hasMany(BookingSlot::class);
    }

    /** Pending bookings whose payment window has passed. */
    public function scopeExpiredHolds(Builder $query): void
    {
        $query->where('status', BookingStatus::PendingPayment)->where('expires_at', '<=', now());
    }
}
