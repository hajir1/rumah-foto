<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Exceptions\SlotUnavailableException;
use App\Models\Booking;
use App\Models\BookingSlot;
use App\Models\Customer;
use App\Models\Package;
use App\Models\Photographer;
use App\Models\Theme;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BookingService
{
    public function __construct(
        private AvailabilityService $availability,
        private PricingService $pricing,
    ) {}

    /**
     * Creates a booking waiting for its DP and holds the photographer's slots
     * for Booking::HOLD_MINUTES.
     *
     * Double booking is prevented by the unique index on
     * booking_slots (photographer_id, slot_date, start_time): when two
     * customers submit the same photographer and time at once, only the first
     * insert succeeds.
     *
     * @param  array<string, mixed>  $data  validated StoreBookingRequest data
     *
     * @throws SlotUnavailableException
     */
    public function create(array $data): Booking
    {
        $package = Package::query()->active()->with('service')->where('slug', $data['package'])->firstOrFail();
        $photographer = Photographer::query()->active()->where('slug', $data['photographer'])->firstOrFail();
        $theme = isset($data['theme']) ? Theme::query()->where('code', $data['theme'])->first() : null;
        $date = CarbonImmutable::parse($data['date'])->startOfDay();
        $quote = $this->pricing->quote($package, $photographer, $data);
        $studio = $this->availability->studio();

        $this->releaseExpiredHolds();

        if (! $this->availability->isRangeAvailable($photographer, $date, $data['start_time'], $quote['slots_needed'])) {
            throw new SlotUnavailableException;
        }

        try {
            return DB::transaction(function () use ($data, $studio, $package, $photographer, $theme, $date, $quote) {
                $customer = Customer::query()->updateOrCreate(
                    ['email' => strtolower($data['email'])],
                    ['name' => $data['name'], 'phone' => $data['phone']],
                );

                $start = $date->setTimeFromTimeString($data['start_time']);
                $end = $start->addMinutes($quote['studio_minutes']);
                $outdoor = $quote['location'] === 'outdoor';

                $booking = Booking::create([
                    'code' => $this->generateCode($date),
                    'customer_id' => $customer->id,
                    'studio_id' => $outdoor ? null : $studio->id,
                    'package_id' => $package->id,
                    'photographer_id' => $photographer->id,
                    'theme_id' => $outdoor ? null : $theme?->id,
                    'location_type' => $quote['location'],
                    'location_address' => $outdoor ? $data['location_address'] : null,
                    'booking_date' => $date->toDateString(),
                    'start_time' => $start->format('H:i'),
                    'end_time' => $end->format('H:i'),
                    'session_minutes' => $quote['studio_minutes'],
                    'people_count' => (int) $data['people_count'],
                    'print_count' => (int) $data['print_count'],
                    'total_price' => $quote['total'],
                    'dp_amount' => $quote['dp'],
                    'price_breakdown' => $quote,
                    'status' => BookingStatus::PendingPayment,
                    'expires_at' => now()->addMinutes(Booking::HOLD_MINUTES),
                    'consent_social' => (bool) ($data['consent_social'] ?? false),
                    'notes' => $data['notes'] ?? null,
                    'quiz_answers' => $data['quiz_answers'] ?? null,
                ]);

                $addons = $this->pricing->addons();
                foreach ($quote['addons'] as $code => $quantity) {
                    if ($quantity > 0 && $addon = $addons->get($code)) {
                        $booking->addons()->create([
                            'addon_id' => $addon->id,
                            'quantity' => $quantity,
                            'unit_price' => $addon->price,
                            'subtotal' => $quantity * $addon->price,
                        ]);
                    }
                }

                $this->holdSlots($booking);

                return $booking;
            });
        } catch (UniqueConstraintViolationException) {
            throw new SlotUnavailableException;
        } catch (QueryException $exception) {
            if (str_contains(strtolower($exception->getMessage()), 'unique')) {
                throw new SlotUnavailableException;
            }

            throw $exception;
        }
    }

    /**
     * Inserts the booking's slot rows. Throws on a unique violation when the
     * photographer is already taken for any of them.
     */
    public function holdSlots(Booking $booking): void
    {
        $minutes = $this->availability->slotMinutes();
        $date = CarbonImmutable::parse($booking->booking_date->toDateString());
        $start = $date->setTimeFromTimeString($booking->start_time);
        $end = $date->setTimeFromTimeString($booking->end_time);

        for ($cursor = $start; $cursor->lt($end); $cursor = $cursor->addMinutes($minutes)) {
            $booking->slots()->create([
                'photographer_id' => $booking->photographer_id,
                'studio_id' => $booking->studio_id,
                'slot_date' => $date->toDateString(),
                'start_time' => $cursor->format('H:i'),
                'end_time' => $cursor->addMinutes($minutes)->format('H:i'),
            ]);
        }
    }

    /**
     * Cancels a booking and frees its slots (admin action).
     */
    public function cancel(Booking $booking): void
    {
        DB::transaction(function () use ($booking) {
            $booking->slots()->delete();
            $booking->update(['status' => BookingStatus::Cancelled, 'expires_at' => null]);
        });
    }

    /**
     * Marks unpaid bookings past their payment window as expired and frees their slots.
     */
    public function releaseExpiredHolds(): int
    {
        $expired = Booking::query()->expiredHolds()->pluck('id');

        if ($expired->isEmpty()) {
            return 0;
        }

        DB::transaction(function () use ($expired) {
            BookingSlot::query()->whereIn('booking_id', $expired)->delete();
            Booking::query()->whereIn('id', $expired)->update(['status' => BookingStatus::Expired]);
        });

        return $expired->count();
    }

    /** Readable unique code, e.g. RFS-20261030-AB12. */
    private function generateCode(CarbonImmutable $date): string
    {
        do {
            $code = 'RFS-'.$date->format('Ymd').'-'.Str::upper(Str::random(4));
        } while (Booking::withTrashed()->where('code', $code)->exists());

        return $code;
    }
}
