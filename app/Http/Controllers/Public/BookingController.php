<?php

namespace App\Http\Controllers\Public;

use App\Exceptions\SlotUnavailableException;
use App\Http\Controllers\Controller;
use App\Http\Requests\RecommendationRequest;
use App\Http\Requests\StoreBookingRequest;
use App\Models\Addon;
use App\Models\Booking;
use App\Models\Photographer;
use App\Services\AvailabilityService;
use App\Services\BookingService;
use App\Services\PaymentService;
use App\Services\RecommendationService;
use App\Support\Catalog;
use App\Support\CatalogPresenter;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BookingController extends Controller
{
    public function create(Request $request, RecommendationService $recommender, AvailabilityService $availability): Response
    {
        $photographer = $request->filled('photographer')
            ? Photographer::query()->active()->where('slug', $request->string('photographer'))->first()
            : null;

        return Inertia::render('public/booking', [
            'services' => Catalog::services(),
            'photographers' => Catalog::photographers(),
            'themes' => Catalog::themes(),
            'addons' => Addon::query()->active()->orderBy('id')->get()->map(fn (Addon $addon) => CatalogPresenter::addon($addon)),
            'questions' => $recommender->questions(),
            'makeupArtists' => Catalog::makeupArtists(),
            'holdMinutes' => Booking::HOLD_MINUTES,
            'slotMinutes' => $availability->slotMinutes(),
            'studioCapacity' => $availability->studio()->capacity_people,
            'dpPercent' => (int) config('booking.dp_percent'),
            'query' => $request->only(['layanan', 'tema', 'fotografer', 'photographer', 'month', 'date']),

            // Loaded by partial reloads from the wizard (router.get with `only`).
            'recommendation' => Inertia::optional(
                fn () => $recommender->recommend(app(RecommendationRequest::class)->answers())
            ),
            'calendar' => fn () => $photographer ? [
                'photographer' => $photographer->slug,
                'month' => $this->month($request)->format('Y-m'),
                'days' => $availability->calendar($photographer, $this->month($request)),
            ] : null,
            'slots' => fn () => $photographer && $request->filled('date') ? $this->slotsFor($availability, $photographer, $request->string('date')) : null,
        ]);
    }

    public function store(StoreBookingRequest $request, BookingService $bookings): RedirectResponse
    {
        try {
            $booking = $bookings->create($request->validated());
        } catch (SlotUnavailableException $exception) {
            return back()->withErrors(['start_time' => $exception->getMessage()]);
        }

        return to_route('booking.show', $booking->code);
    }

    public function show(string $code, PaymentService $payments): Response
    {
        $booking = Booking::query()
            ->with(['package.service', 'photographer', 'theme', 'customer', 'payments'])
            ->where('code', $code)
            ->firstOrFail();

        return Inertia::render('public/booking-status', [
            'booking' => [
                'code' => $booking->code,
                'status' => $booking->status->value,
                'statusLabel' => $booking->status->label(),
                'service' => $booking->package->service->name,
                'package' => $booking->package->name,
                'photographer' => $booking->photographer?->name,
                'theme' => $booking->theme?->name,
                'location' => $booking->location_type,
                'locationAddress' => $booking->location_address,
                'date' => $booking->booking_date->toDateString(),
                'startTime' => substr($booking->start_time, 0, 5),
                'endTime' => substr($booking->end_time, 0, 5),
                'sessionMinutes' => $booking->session_minutes,
                'prepMinutes' => $booking->price_breakdown['prep_minutes'] ?? 0,
                'peopleCount' => $booking->people_count,
                'printCount' => $booking->print_count,
                'lines' => $booking->price_breakdown['lines'] ?? [],
                'total' => $booking->total_price,
                'dp' => $booking->dp_amount,
                'dpPercent' => $booking->price_breakdown['dp_percent'] ?? (int) config('booking.dp_percent'),
                'paid' => $booking->paid_amount,
                'balance' => $booking->balanceDue(),
                'expiresAt' => $booking->expires_at?->toIso8601String(),
                'customerName' => $booking->customer->name,
            ],
            // The Snap popup opens on this page; the status changes only through the webhook.
            'payment' => [
                'configured' => $payments->isConfigured(),
                'snapToken' => $payments->createSnapToken($booking),
                'clientKey' => $payments->clientKey(),
                'scriptUrl' => $payments->snapScriptUrl(),
            ],
        ]);
    }

    private function month(Request $request): CarbonImmutable
    {
        $month = $request->string('month')->toString();

        return preg_match('/^\d{4}-\d{2}$/', $month)
            ? CarbonImmutable::createFromFormat('!Y-m', $month)
            : CarbonImmutable::today()->startOfMonth();
    }

    /**
     * @return array{photographer: string, date: string, reason: string|null, slots: list<array<string, string>>}|null
     */
    private function slotsFor(AvailabilityService $availability, Photographer $photographer, string $date): ?array
    {
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return null;
        }

        $day = CarbonImmutable::parse($date)->startOfDay();

        return [
            'photographer' => $photographer->slug,
            'date' => $day->toDateString(),
            'reason' => $availability->closedReason($photographer, $day),
            'slots' => $availability->slots($photographer, $day),
        ];
    }
}
