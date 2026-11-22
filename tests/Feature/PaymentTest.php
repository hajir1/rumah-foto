<?php

use App\Enums\BookingStatus;
use App\Mail\BookingDpReceived;
use App\Models\Booking;
use App\Models\BookingSlot;
use App\Models\Payment;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;

beforeEach(function () {
    Carbon::setTestNow('2026-11-09 08:00:00');
    CarbonImmutable::setTestNow('2026-11-09 08:00:00');

    config([
        'services.midtrans.server_key' => 'SB-Mid-server-test',
        'services.midtrans.client_key' => 'SB-Mid-client-test',
        'services.midtrans.is_production' => false,
    ]);

    // Never call the real Midtrans API in tests.
    Http::preventStrayRequests();
    Http::fake(['app.sandbox.midtrans.com/snap/v1/transactions' => Http::response(['token' => 'snap-token-123', 'redirect_url' => 'https://example.test'], 201)]);
    Mail::fake();
});

function createBooking(array $overrides = []): Booking
{
    test()->post('/booking', array_merge([
        'package' => 'family-a',
        'photographer' => 'owner',
        'location' => 'indoor',
        'theme' => 'classic',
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
        'terms' => true,
    ], $overrides))->assertSessionHasNoErrors();

    return Booking::query()->latest('id')->first();
}

/** A Midtrans notification signed with the test server key. */
function notification(Booking $booking, array $overrides = []): array
{
    $payload = array_merge([
        'order_id' => $booking->code.'-DP',
        'status_code' => '200',
        'gross_amount' => number_format($booking->dp_amount, 2, '.', ''),
        'transaction_status' => 'settlement',
        'transaction_id' => 'trx-001',
        'payment_type' => 'bank_transfer',
    ], $overrides);

    $payload['signature_key'] ??= hash('sha512', $payload['order_id'].$payload['status_code'].$payload['gross_amount'].'SB-Mid-server-test');

    return $payload;
}

test('the status page creates a Snap token for the 30% DP from the backend', function () {
    $booking = createBooking(); // 300.000 + 250.000 Owner = 550.000, DP 165.000

    $this->get(route('booking.show', $booking->code))
        ->assertInertia(fn ($page) => $page
            ->where('payment.snapToken', 'snap-token-123')
            ->where('payment.clientKey', 'SB-Mid-client-test')
            ->where('booking.dp', 165000)
            ->where('booking.balance', 550000));

    Http::assertSent(fn (Request $request) => $request['transaction_details']['order_id'] === $booking->code.'-DP'
        && $request['transaction_details']['gross_amount'] === 165000
        && $request['expiry']['unit'] === 'minute'
        && $request->hasHeader('Authorization', 'Basic '.base64_encode('SB-Mid-server-test:')));

    // The token is reused on the next visit.
    $this->get(route('booking.show', $booking->code));
    Http::assertSentCount(1);
    expect(Payment::sole()->only(['type', 'method', 'amount', 'status']))->toBe(['type' => 'dp', 'method' => 'midtrans', 'amount' => 165000, 'status' => 'pending']);
});

test('without Midtrans keys the page still renders and asks to contact the admin', function () {
    config(['services.midtrans.server_key' => null, 'services.midtrans.client_key' => null]);
    $booking = createBooking();

    $this->get(route('booking.show', $booking->code))
        ->assertInertia(fn ($page) => $page->where('payment.configured', false)->where('payment.snapToken', null));

    Http::assertNothingSent();
});

test('a settlement notification confirms the DP and queues the invoice email', function () {
    $booking = createBooking();
    $this->get(route('booking.show', $booking->code));

    $this->postJson('/payments/notify', notification($booking))->assertOk();

    $booking->refresh();
    expect($booking->status)->toBe(BookingStatus::DpPaid)
        ->and($booking->paid_amount)->toBe(165000)
        ->and($booking->balanceDue())->toBe(385000)
        ->and($booking->expires_at)->toBeNull()
        ->and(Payment::sole()->status)->toBe('paid')
        ->and(Payment::sole()->payload['transaction_id'])->toBe('trx-001');

    Mail::assertQueued(BookingDpReceived::class, fn ($mail) => $mail->hasTo('dinda@example.com'));

    // A confirmed booking keeps its slots after the hold window.
    $this->travel(30)->minutes();
    $this->artisan('bookings:expire');
    expect($booking->fresh()->status)->toBe(BookingStatus::DpPaid)->and(BookingSlot::count())->toBe(1);
});

test('a notification with a fake signature is rejected', function () {
    $booking = createBooking();
    $this->get(route('booking.show', $booking->code));

    $this->postJson('/payments/notify', notification($booking, ['signature_key' => str_repeat('a', 128)]))->assertForbidden();
    $this->postJson('/payments/notify', ['order_id' => $booking->code.'-DP', 'transaction_status' => 'settlement'])->assertForbidden();

    expect($booking->fresh()->status)->toBe(BookingStatus::PendingPayment)->and(Payment::sole()->status)->toBe('pending');
    Mail::assertNothingQueued();
});

test('a duplicate notification is idempotent', function () {
    $booking = createBooking();
    $this->get(route('booking.show', $booking->code));

    $this->postJson('/payments/notify', notification($booking))->assertOk();
    $this->postJson('/payments/notify', notification($booking))->assertOk();

    expect($booking->fresh()->paid_amount)->toBe(165000)->and(Payment::count())->toBe(1);
    Mail::assertQueuedCount(1);
});

test('expired or failed payments leave the booking waiting for its DP', function () {
    $booking = createBooking();
    $this->get(route('booking.show', $booking->code));

    $this->postJson('/payments/notify', notification($booking, ['transaction_status' => 'expire', 'status_code' => '407']))->assertOk();

    expect($booking->fresh()->status)->toBe(BookingStatus::PendingPayment)->and(Payment::sole()->status)->toBe('failed');
});

test('a notification with the wrong amount does not confirm the booking', function () {
    $booking = createBooking();
    $this->get(route('booking.show', $booking->code));

    $this->postJson('/payments/notify', notification($booking, ['gross_amount' => '1000.00']))->assertOk();

    expect($booking->fresh()->status)->toBe(BookingStatus::PendingPayment)->and(Payment::sole()->status)->toBe('pending');
});

test('a DP paid just after the hold expired takes the slot back when it is still free', function () {
    $booking = createBooking();
    $this->get(route('booking.show', $booking->code));

    $this->travel(16)->minutes();
    $this->artisan('bookings:expire');
    expect($booking->fresh()->status)->toBe(BookingStatus::Expired)->and(BookingSlot::count())->toBe(0);

    $this->postJson('/payments/notify', notification($booking))->assertOk();

    expect($booking->fresh()->status)->toBe(BookingStatus::DpPaid)->and(BookingSlot::count())->toBe(1);
});

test('a DP paid after someone else took the slot is flagged for the admin', function () {
    $booking = createBooking();
    $this->get(route('booking.show', $booking->code));

    $this->travel(16)->minutes();
    $this->artisan('bookings:expire');
    createBooking(['email' => 'other@example.com']);

    $this->postJson('/payments/notify', notification($booking))->assertOk();

    expect($booking->fresh()->status)->toBe(BookingStatus::Expired)
        ->and($booking->fresh()->paid_amount)->toBe(165000)
        ->and(Payment::where('booking_id', $booking->id)->first()->note)->toContain('refund');
    Mail::assertNothingQueued();
});
