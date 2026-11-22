<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    public const TYPE_DP = 'dp';

    public const TYPE_BALANCE = 'balance';

    public const STATUS_PENDING = 'pending';

    public const STATUS_PAID = 'paid';

    public const STATUS_FAILED = 'failed';

    public const METHODS = [
        'midtrans' => 'Midtrans',
        'cash' => 'Tunai',
        'transfer' => 'Transfer bank',
        'qris' => 'QRIS',
        'edc' => 'Kartu (EDC)',
    ];

    protected $fillable = [
        'booking_id', 'type', 'method', 'amount', 'status', 'gateway_ref', 'gateway_transaction_id',
        'snap_token', 'payload', 'recorded_by', 'note', 'paid_at',
    ];

    protected $hidden = ['snap_token', 'payload'];

    protected function casts(): array
    {
        return ['payload' => 'array', 'paid_at' => 'datetime', 'amount' => 'integer'];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
