<?php

use App\Enums\BookingStatus;
use App\Exceptions\SlotUnavailableException;
use App\Models\Booking;
use App\Models\BookingSlot;
use App\Models\Photographer;
use App\Models\Studio;
use App\Services\AvailabilityService;
use App\Services\BookingService;
use App\Services\PricingService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;

beforeEach(function () {
    // Monday 9 November 2026, 08:00 WIB. The studio opens Mon–Sat 09:00–21:00, closed on Sunday.
    Carbon::setTestNow('2026-11-09 08:00:00');
    CarbonImmutable::setTestNow('2026-11-09 08:00:00');
});

function bookingPayload(array $overrides = []): array
{
    return array_merge([
        'package' => 'family-a', // 1 slot of 20 minutes, 5 people, 1 print
        'photographer' => 'tim-3', // no photographer fee, takes every service
        'location' => 'indoor',
        'location_address' => null,
        'theme' => 'minimal',
        'date' => '2026-11-10',
        'start_time' => '10:00',
        'extra_slots' => 0,
        'people_count' => 4,
        'print_count' => 1,
        'mua_count' => 0,
        'costume_count' => 0,
        'name' => 'Dinda Pratiwi',
        'email' => 'dinda@example.com',
        'phone' => '081234567890',
        'notes' => null,
        'terms' => true,
        'consent_social' => true,
    ], $overrides);
}

test('a booking holds its slots for 15 minutes and redirects to the status page', function () {
    $response = $this->post('/booking', bookingPayload());

    $booking = Booking::sole();
    $response->assertRedirect(route('booking.show', $booking->code));

    expect($booking->status)->toBe(BookingStatus::PendingPayment)
        ->and($booking->code)->toMatch('/^RFS-20261110-[A-Z0-9]{4}$/')
        ->and($booking->expires_at->equalTo(now()->addMinutes(15)))->toBeTrue()
        ->and($booking->slots()->pluck('start_time')->map(fn ($t) => substr($t, 0, 5))->all())->toBe(['10:00']);

    $this->get(route('booking.show', $booking->code))
        ->assertInertia(fn ($page) => $page->component('public/booking-status')->where('booking.status', 'pending_payment'));
});

test('a composed package blocks every consecutive slot it needs', function () {
    // 1 base slot + 2 extra slots + 2 costumes (2 × 10 minutes) = 80 minutes = 4 slots.
    $this->post('/booking', bookingPayload(['extra_slots' => 2, 'costume_count' => 2]))->assertSessionHasNoErrors();

    $booking = Booking::sole();

    expect($booking->session_minutes)->toBe(80)
        ->and(substr($booking->end_time, 0, 5))->toBe('11:20')
        ->and($booking->slots()->orderBy('start_time')->pluck('start_time')->map(fn ($t) => substr($t, 0, 5))->all())
        ->toBe(['10:00', '10:20', '10:40', '11:00']);
});

test('the server calculates the total and ignores prices sent by the browser', function () {
    // family-a Rp300.000 + 2 extra people (7 - 5) × 25.000 + 2 extra prints × 35.000 + 1 MUA × 250.000 + 1 extra slot × 100.000
    $this->post('/booking', bookingPayload([
        'people_count' => 7, 'print_count' => 3, 'mua_count' => 1, 'extra_slots' => 1, 'total_price' => 1,
    ]))->assertSessionHasNoErrors();

    expect(Booking::sole()->total_price)->toBe(300000 + 50000 + 70000 + 250000 + 100000)
        ->and(Booking::sole()->addons()->count())->toBe(3);
});

test('a slot that is already held cannot be booked again', function () {
    $this->post('/booking', bookingPayload())->assertSessionHasNoErrors();

    $this->post('/booking', bookingPayload(['email' => 'other@example.com']))
        ->assertSessionHasErrors(['start_time' => 'Slot sudah dipesan. Silakan pilih jam lain.']);

    expect(Booking::count())->toBe(1);
});

test('a range that overlaps another booking is rejected, the next free range is accepted', function () {
    $this->post('/booking', bookingPayload(['start_time' => '10:20']))->assertSessionHasNoErrors();

    // 3 slots from 09:40 would run into 10:20.
    $this->post('/booking', bookingPayload(['start_time' => '09:40', 'extra_slots' => 2, 'email' => 'b@example.com']))
        ->assertSessionHasErrors('start_time');

    $this->post('/booking', bookingPayload(['start_time' => '10:40', 'extra_slots' => 2, 'email' => 'b@example.com']))
        ->assertSessionHasNoErrors();
});

test('the same time with another photographer is still free', function () {
    $this->post('/booking', bookingPayload())->assertSessionHasNoErrors();
    $this->post('/booking', bookingPayload(['photographer' => 'tim-1', 'email' => 'b@example.com']))->assertSessionHasNoErrors();

    expect(Booking::count())->toBe(2);
});

test('a photographer cannot be booked indoor and outdoor at the same time', function () {
    $this->post('/booking', bookingPayload(['photographer' => 'tim-2']))->assertSessionHasNoErrors();

    $this->post('/booking', bookingPayload([
        'photographer' => 'tim-2',
        'package' => 'event-half',
        'location' => 'outdoor',
        'location_address' => 'Gedung Serbaguna, Jl. Ijen 10, Malang',
        'start_time' => '09:20',
        'email' => 'b@example.com',
    ]))->assertSessionHasErrors('start_time');
});

test('the photographer fee is added and the DP is 30 percent rounded up to a thousand rupiah', function () {
    // family-a Rp300.000 + Owner Rp250.000 = Rp550.000, DP 165.000, balance 385.000
    $this->post('/booking', bookingPayload(['photographer' => 'owner']))->assertSessionHasNoErrors();

    $booking = Booking::sole();
    expect($booking->total_price)->toBe(550000)
        ->and($booking->dp_amount)->toBe(165000)
        ->and($booking->balanceDue())->toBe(550000)
        ->and($booking->price_breakdown['balance'])->toBe(385000)
        ->and($booking->photographer->slug)->toBe('owner');

    // 30% of Rp 345.000 = 103.500, rounded up to 104.000
    expect(app(PricingService::class)->downPayment(345000))->toBe(104000);
});

test('an outdoor booking needs an address, adds transport and skips studio-only add-ons', function () {
    $payload = bookingPayload([
        'package' => 'lamaran-basic', 'photographer' => 'tim-2', 'location' => 'outdoor',
        'people_count' => 20, 'print_count' => 2, 'costume_count' => 2,
    ]);

    $this->post('/booking', $payload)->assertSessionHasErrors('location_address');

    $this->post('/booking', [...$payload, 'location_address' => 'Jl. Kawi 5, Malang'])->assertSessionHasNoErrors();

    $booking = Booking::sole();
    // 1.200.000 package + 100.000 Tim 2 + 150.000 transport; costumes are ignored outdoors.
    expect($booking->total_price)->toBe(1450000)
        ->and($booking->location_type)->toBe('outdoor')
        ->and($booking->studio_id)->toBeNull()
        ->and($booking->theme_id)->toBeNull()
        ->and($booking->slots()->count())->toBe(6);
});

test('a service is only booked at the locations it offers', function () {
    $this->post('/booking', bookingPayload(['location' => 'outdoor', 'location_address' => 'Jl. Kawi 5, Malang']))
        ->assertSessionHasErrors('location');
});

test('a photographer can only be booked for the services they take', function () {
    // Tim 2 does not take pre-sweet seventeen.
    $this->post('/booking', bookingPayload(['package' => 'sweet17-a', 'photographer' => 'tim-2', 'people_count' => 1]))
        ->assertSessionHasErrors('photographer');
});

test('a photographer day off closes only that photographer', function () {
    Photographer::where('slug', 'tim-3')->first()->timeOff()->create(['date' => '2026-11-10', 'reason' => 'Cuti']);

    $this->post('/booking', bookingPayload())->assertSessionHasErrors('start_time');
    $this->post('/booking', bookingPayload(['photographer' => 'tim-1']))->assertSessionHasNoErrors();
});

test('past dates are rejected', function () {
    $this->post('/booking', bookingPayload(['date' => '2026-11-08']))->assertSessionHasErrors('date');
});

test('slots that already started today cannot be booked', function () {
    Carbon::setTestNow('2026-11-10 12:05:00');
    CarbonImmutable::setTestNow('2026-11-10 12:05:00');

    $this->post('/booking', bookingPayload(['start_time' => '12:00']))->assertSessionHasErrors('start_time');
    $this->post('/booking', bookingPayload(['start_time' => '12:20']))->assertSessionHasNoErrors();
});

test('closed days and blocked dates cannot be booked', function () {
    $this->post('/booking', bookingPayload(['date' => '2026-11-15']))->assertSessionHasErrors('start_time'); // Sunday

    Studio::main()->blockedDates()->create(['date' => '2026-11-11', 'reason' => 'Renovasi']);
    $this->post('/booking', bookingPayload(['date' => '2026-11-11']))->assertSessionHasErrors('start_time');
    $this->post('/booking', bookingPayload(['date' => '2026-11-11', 'photographer' => 'tim-1']))->assertSessionHasErrors('start_time');
});

test('a session cannot run past closing time', function () {
    // Last slot is 20:40–21:00, two slots from 20:40 would end at 21:20.
    $this->post('/booking', bookingPayload(['start_time' => '20:40', 'extra_slots' => 1]))->assertSessionHasErrors('start_time');
    $this->post('/booking', bookingPayload(['start_time' => '20:40']))->assertSessionHasNoErrors();
});

test('expired holds are released by the scheduler command and the slot becomes bookable again', function () {
    $this->post('/booking', bookingPayload())->assertSessionHasNoErrors();
    $first = Booking::sole();

    $this->travel(16)->minutes();
    $this->artisan('bookings:expire')->assertSuccessful();

    expect($first->fresh()->status)->toBe(BookingStatus::Expired)
        ->and(BookingSlot::count())->toBe(0);

    $this->post('/booking', bookingPayload(['email' => 'b@example.com']))->assertSessionHasNoErrors();
});

test('an expired hold does not block the slot even before the scheduler runs', function () {
    $this->post('/booking', bookingPayload())->assertSessionHasNoErrors();
    $this->travel(16)->minutes();

    $this->post('/booking', bookingPayload(['email' => 'b@example.com']))->assertSessionHasNoErrors();

    expect(Booking::where('status', BookingStatus::PendingPayment)->count())->toBe(1);
});

test('terms must be accepted', function () {
    $this->post('/booking', bookingPayload(['terms' => false]))->assertSessionHasErrors('terms');
});

test('people count cannot exceed the studio capacity indoors', function () {
    $this->post('/booking', bookingPayload(['people_count' => 31]))->assertSessionHasErrors('people_count');
});

test('two simultaneous requests for the same slot: the unique index lets only one through', function () {
    // Simulate the race: both requests passed the availability check before either inserted.
    $this->partialMock(AvailabilityService::class, fn ($mock) => $mock->shouldReceive('isRangeAvailable')->andReturnTrue());

    $service = app(BookingService::class);
    $data = bookingPayload();

    $service->create($data);

    expect(fn () => $service->create(array_merge($data, ['email' => 'b@example.com'])))
        ->toThrow(SlotUnavailableException::class);

    expect(Booking::count())->toBe(1)->and(BookingSlot::count())->toBe(1);
});

test('the slot grid marks held slots as booked', function () {
    $this->post('/booking', bookingPayload(['start_time' => '09:20']))->assertSessionHasNoErrors();

    $this->get('/booking?photographer=tim-3&month=2026-11&date=2026-11-10')
        ->assertInertia(fn ($page) => $page
            ->component('public/booking')
            ->where('slots.slots.0.start', '09:00')
            ->where('slots.slots.0.status', 'available')
            ->where('slots.slots.1.status', 'booked')
            ->where('calendar.days.14.available', false) // 15 November is a Sunday
            ->where('calendar.days.9.available', true));

    // Another photographer's grid is not affected.
    $this->get('/booking?photographer=tim-1&month=2026-11&date=2026-11-10')
        ->assertInertia(fn ($page) => $page->where('slots.slots.1.status', 'available'));
});

test('the quiz partial reload returns a recommendation', function () {
    $this->get('/booking?occasion=family&people=7&style=classic&budget=650&mua=0&prints=2')
        ->assertInertia(fn ($page) => $page
            ->missing('recommendation')
            ->reloadOnly('recommendation', fn ($reload) => $reload
                ->where('recommendation.package', 'family-b')
                ->where('recommendation.config.theme', 'classic')
                ->where('recommendation.config.location', 'indoor')
                ->has('recommendation.config.photographer')
                ->has('recommendation.faqs', 7)));
});

test('outdoor occasions are recommended without a theme', function () {
    $this->get('/booking?occasion=lamaran&people=30&budget=1500&mua=0&prints=2')
        ->assertInertia(fn ($page) => $page
            ->reloadOnly('recommendation', fn ($reload) => $reload
                ->where('recommendation.package', 'lamaran-basic')
                ->where('recommendation.config.location', 'outdoor')
                ->where('recommendation.config.theme', null)));
});
