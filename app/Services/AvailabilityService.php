<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Models\BookingSlot;
use App\Models\Photographer;
use App\Models\Studio;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Builds a photographer's slot grid. Slots are not stored: they are generated
 * from the studio's opening hours every `slot_minutes`, then marked as taken
 * when a booking of that photographer still holds them (DP paid, fully paid,
 * completed, or waiting for its DP inside the payment window).
 *
 * Indoor and outdoor sessions share the same grid, since the photographer
 * cannot be in two places at once.
 */
class AvailabilityService
{
    public const AVAILABLE = 'available';

    public const BOOKED = 'booked';

    public const PAST = 'past';

    private ?Studio $studio = null;

    public function studio(): Studio
    {
        return $this->studio ??= Studio::main();
    }

    public function slotMinutes(): int
    {
        return $this->studio()->slot_minutes;
    }

    /**
     * Why a date cannot be booked with this photographer, or null when it is open.
     *
     * @param  Collection<string, string|null>|null  $closed  date => reason, preloaded for a month
     */
    public function closedReason(Photographer $photographer, CarbonImmutable $date, ?Collection $closed = null): ?string
    {
        if ($date->lt(CarbonImmutable::today())) {
            return 'Tanggal sudah lewat';
        }

        $closed ??= $this->closedDates($photographer, $date, $date);

        if ($closed->has($date->toDateString())) {
            return $closed->get($date->toDateString());
        }

        $hours = $this->hoursFor($date);

        if (! $hours || $hours->is_closed || ! $hours->open_time || ! $hours->close_time) {
            return 'Studio tutup';
        }

        return null;
    }

    /**
     * Slot grid for one date: list of ['start' => '09:00', 'end' => '09:20', 'status' => ...].
     *
     * @return list<array{start: string, end: string, status: string}>
     */
    public function slots(Photographer $photographer, CarbonImmutable $date): array
    {
        if ($this->closedReason($photographer, $date)) {
            return [];
        }

        return $this->buildSlots($date, $this->takenStartTimes($photographer, $date, $date)->get($date->toDateString(), collect()));
    }

    /**
     * Whether `$count` consecutive slots starting at `$start` are all free.
     */
    public function isRangeAvailable(Photographer $photographer, CarbonImmutable $date, string $start, int $count): bool
    {
        $slots = $this->slots($photographer, $date);
        $index = collect($slots)->search(fn (array $slot) => $slot['start'] === $start);

        if ($index === false || $index + $count > count($slots)) {
            return false;
        }

        return collect(array_slice($slots, $index, $count))->every(fn (array $slot) => $slot['status'] === self::AVAILABLE);
    }

    /**
     * Month overview for the calendar: one entry per day with whether it can still be booked.
     *
     * @return list<array{date: string, available: bool, reason: string|null}>
     */
    public function calendar(Photographer $photographer, CarbonImmutable $month): array
    {
        $start = $month->startOfMonth();
        $end = $month->endOfMonth();
        $closed = $this->closedDates($photographer, $start, $end);
        $taken = $this->takenStartTimes($photographer, $start, $end);
        $days = [];

        for ($day = $start; $day->month === $start->month; $day = $day->addDay()) {
            $reason = $this->closedReason($photographer, $day, $closed);
            $slots = $reason ? [] : $this->buildSlots($day, $taken->get($day->toDateString(), collect()));

            if (! $reason && ! collect($slots)->contains('status', self::AVAILABLE)) {
                $reason = 'Penuh';
            }

            $days[] = ['date' => $day->toDateString(), 'available' => $reason === null, 'reason' => $reason];
        }

        return $days;
    }

    /**
     * @param  Collection<int, string>  $taken
     * @return list<array{start: string, end: string, status: string}>
     */
    private function buildSlots(CarbonImmutable $date, Collection $taken): array
    {
        $hours = $this->hoursFor($date);
        $minutes = $this->slotMinutes();
        $now = CarbonImmutable::now();

        $slots = [];
        $cursor = $date->setTimeFromTimeString($hours->open_time);
        $close = $date->setTimeFromTimeString($hours->close_time);

        while ($cursor->addMinutes($minutes)->lte($close)) {
            $end = $cursor->addMinutes($minutes);
            $start = $cursor->format('H:i');

            $slots[] = [
                'start' => $start,
                'end' => $end->format('H:i'),
                'status' => match (true) {
                    $cursor->lte($now) => self::PAST,
                    $taken->contains($start) => self::BOOKED,
                    default => self::AVAILABLE,
                },
            ];

            $cursor = $end;
        }

        return $slots;
    }

    /**
     * Start times held by this photographer's active bookings, grouped by date.
     *
     * @return Collection<string, Collection<int, string>>
     */
    private function takenStartTimes(Photographer $photographer, CarbonImmutable $from, CarbonImmutable $to): Collection
    {
        return BookingSlot::query()
            ->where('photographer_id', $photographer->id)
            ->whereBetween('slot_date', [$from->toDateString(), $to->toDateString().' 23:59:59'])
            ->whereHas('booking', function ($query) {
                $query->whereIn('status', BookingStatus::holding())
                    ->orWhere(fn ($pending) => $pending
                        ->where('status', BookingStatus::PendingPayment)
                        ->where('expires_at', '>', now()));
            })
            ->get(['slot_date', 'start_time'])
            ->groupBy(fn (BookingSlot $slot) => $slot->slot_date->toDateString())
            ->map(fn (Collection $slots) => $slots->map(fn (BookingSlot $slot) => substr($slot->start_time, 0, 5)));
    }

    /**
     * Dates the studio is closed or the photographer is off.
     *
     * @return Collection<string, string> date => reason
     */
    private function closedDates(Photographer $photographer, CarbonImmutable $from, CarbonImmutable $to): Collection
    {
        $range = [$from->toDateString(), $to->toDateString().' 23:59:59'];

        $timeOff = $photographer->timeOff()->whereBetween('date', $range)->get(['date', 'reason'])->toBase()
            ->mapWithKeys(fn ($off) => [$off->date->toDateString() => 'Fotografer tidak tersedia']);

        $studioClosed = $this->studio()->blockedDates()->whereBetween('date', $range)->get(['date', 'reason'])->toBase()
            ->mapWithKeys(fn ($blocked) => [$blocked->date->toDateString() => $blocked->reason ?: 'Studio tutup']);

        return $timeOff->merge($studioClosed);
    }

    private function hoursFor(CarbonImmutable $date): ?object
    {
        return $this->studio()->operatingHours->firstWhere('day_of_week', $date->isoWeekday());
    }
}
