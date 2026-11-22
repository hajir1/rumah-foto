<?php

namespace App\Enums;

enum BookingStatus: string
{
    case PendingPayment = 'pending_payment';
    case DpPaid = 'dp_paid';
    case Paid = 'paid';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
    case Expired = 'expired';

    /** Statuses that keep the photographer's slots taken (besides holds still inside their window). */
    public static function holding(): array
    {
        return [self::DpPaid, self::Paid, self::Completed];
    }

    public function label(): string
    {
        return match ($this) {
            self::PendingPayment => 'Menunggu DP',
            self::DpPaid => 'DP diterima',
            self::Paid => 'Lunas',
            self::Completed => 'Selesai',
            self::Cancelled => 'Dibatalkan',
            self::Expired => 'Kedaluwarsa',
        };
    }
}
