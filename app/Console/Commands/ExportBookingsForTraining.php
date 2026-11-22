<?php

namespace App\Console\Commands;

use App\Enums\BookingStatus;
use App\Models\Booking;
use Illuminate\Console\Command;

/**
 * Writes paid bookings that came through the quiz as a CSV for ml/train.py,
 * so the recommender can be retrained on what customers really chose.
 */
class ExportBookingsForTraining extends Command
{
    protected $signature = 'ml:export-bookings {path=ml/data/bookings.csv}';

    protected $description = 'Export quiz answers and chosen packages of paid bookings for retraining';

    public function handle(): int
    {
        $path = base_path($this->argument('path'));
        @mkdir(dirname($path), 0755, true);
        $handle = fopen($path, 'w');
        fputcsv($handle, ['occasion', 'people', 'style', 'budget_k', 'prints', 'wants_mua', 'package']);

        $rows = 0;
        Booking::query()
            ->whereIn('status', [BookingStatus::Paid, BookingStatus::Completed])
            ->whereNotNull('quiz_answers')
            ->with('package:id,slug')
            ->lazyById()
            ->each(function (Booking $booking) use ($handle, &$rows) {
                $answers = $booking->quiz_answers;
                fputcsv($handle, [
                    $answers['occasion'] ?? '', $answers['people'] ?? $booking->people_count, $answers['style'] ?? '',
                    $answers['budget'] ?? 0, $answers['prints'] ?? 0, (int) ($answers['mua'] ?? 0), $booking->package->slug,
                ]);
                $rows++;
            });

        fclose($handle);
        $this->info("Exported {$rows} rows to {$path}");

        return self::SUCCESS;
    }
}
