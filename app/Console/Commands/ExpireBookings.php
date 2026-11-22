<?php

namespace App\Console\Commands;

use App\Services\BookingService;
use Illuminate\Console\Command;

class ExpireBookings extends Command
{
    protected $signature = 'bookings:expire';

    protected $description = 'Expire unpaid bookings past their payment window and release their slots';

    public function handle(BookingService $bookings): int
    {
        $count = $bookings->releaseExpiredHolds();
        $this->info("{$count} booking expired.");

        return self::SUCCESS;
    }
}
