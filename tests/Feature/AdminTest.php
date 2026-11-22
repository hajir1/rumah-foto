<?php

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\BookingSlot;
use App\Models\CafePhoto;
use App\Models\Frame;
use App\Models\MakeupArtist;
use App\Models\Payment;
use App\Models\Photographer;
use App\Models\Theme;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Carbon::setTestNow('2026-11-09 08:00:00');
    CarbonImmutable::setTestNow('2026-11-09 08:00:00');
});

function admin(): User
{
    return User::query()->where('email', 'admin@rumahfoto.test')->first();
}

/** A booking whose 30% DP is already paid. */
function paidDpBooking(): Booking
{
    test()->post('/booking', [
        'package' => 'family-a', 'photographer' => 'tim-3', 'location' => 'indoor', 'theme' => 'minimal',
        'date' => '2026-11-10', 'start_time' => '10:00', 'extra_slots' => 0, 'people_count' => 4, 'print_count' => 1,
        'mua_count' => 0, 'costume_count' => 0, 'name' => 'Dinda', 'email' => 'dinda@example.com', 'phone' => '081234567890', 'terms' => true,
    ])->assertSessionHasNoErrors();

    $booking = Booking::sole();
    $booking->payments()->create(['type' => 'dp', 'method' => 'midtrans', 'amount' => $booking->dp_amount, 'status' => 'paid', 'gateway_ref' => $booking->code.'-DP', 'paid_at' => now()]);
    $booking->update(['status' => BookingStatus::DpPaid, 'paid_amount' => $booking->dp_amount, 'dp_paid_at' => now(), 'expires_at' => null]);

    return $booking->fresh();
}

dataset('admin pages', [
    '/admin', '/admin/booking', '/admin/pembayaran', '/admin/pelanggan', '/admin/fotografer', '/admin/libur-fotografer',
    '/admin/libur-studio', '/admin/pengaturan', '/admin/layanan', '/admin/paket', '/admin/tema', '/admin/add-on',
    '/admin/frame', '/admin/cafe', '/admin/mua', '/admin/galeri', '/admin/faq', '/admin/testimoni', '/admin/pengguna',
    '/admin/fotografer/create', '/admin/paket/create',
]);

test('guests are redirected to the login page', function (string $uri) {
    $this->get($uri)->assertRedirect('/login');
})->with('admin pages');

test('staff accounts without the admin role get 403', function () {
    $staff = User::factory()->create(['role' => 'staff']);

    $this->actingAs($staff)->get('/admin')->assertForbidden();
    $frame = Frame::query()->firstOrFail();

    $this->actingAs($staff)->delete('/admin/frame/'.$frame->id)->assertForbidden();
    expect(Frame::find($frame->id))->not->toBeNull();
});

test('admin pages render for admins', function (string $uri) {
    $this->actingAs(admin())->get($uri)->assertOk();
})->with('admin pages');

test('the edit form renders for an existing record', function () {
    $frame = Frame::query()->firstOrFail();

    $this->actingAs(admin())->get("/admin/frame/{$frame->id}/edit")->assertOk();
});

test('admin can log in and out; wrong passwords are refused and throttled', function () {
    $this->post('/login', ['email' => 'admin@rumahfoto.test', 'password' => 'salah'])->assertSessionHasErrors('email');
    $this->assertGuest();

    $this->post('/login', ['email' => 'admin@rumahfoto.test', 'password' => 'password'])->assertRedirect('/admin');
    $this->assertAuthenticatedAs(admin());

    $this->post('/logout')->assertRedirect('/login');
    $this->assertGuest();

    foreach (range(1, 5) as $attempt) {
        $this->post('/login', ['email' => 'admin@rumahfoto.test', 'password' => 'salah']);
    }
    $this->post('/login', ['email' => 'admin@rumahfoto.test', 'password' => 'password'])
        ->assertSessionHasErrors(['email' => 'Terlalu banyak percobaan masuk. Coba lagi dalam 60 detik.']);
});

test('lists support search, filters, sorting and pagination', function () {
    $this->actingAs(admin());

    $this->get('/admin/cafe?search=kopi')->assertInertia(fn (Assert $page) => $page
        ->component('admin/resource/index')
        ->has('rows.data', 3)
        ->where('query.search', 'kopi'));

    $this->get('/admin/cafe?sort=title&direction=asc')->assertInertia(fn (Assert $page) => $page
        ->where('rows.data.0.title', 'Bar kopi')
        ->where('rows.total', 11)
        ->has('rows.data', 10));

    $this->get('/admin/cafe?category=menu&sort=title&direction=desc')->assertInertia(fn (Assert $page) => $page
        ->has('rows.data', 5)
        ->where('rows.data.0.title', 'Red velvet'));

    $this->get('/admin/frame?per_page=10&page=1&sort=price&direction=desc')->assertInertia(fn (Assert $page) => $page
        ->where('rows.data.0.name', 'Kanvas Dramatis'));

    $this->get('/admin/paket?per_page=10&page=2')->assertInertia(fn (Assert $page) => $page
        ->where('rows.current_page', 2)
        ->where('rows.last_page', 2)
        ->has('rows.data', 7));

    // Unknown sort keys fall back to the default instead of failing.
    $this->get('/admin/cafe?sort=password')->assertOk();
});

test('admin creates, updates and deletes a frame with a photo upload', function () {
    Storage::fake('public');
    $this->actingAs(admin());

    $this->post('/admin/frame', [
        'name' => 'Frame Rotan', 'category' => 'kayu', 'size' => '10R', 'price' => 210000, 'is_active' => true,
        'image_path' => UploadedFile::fake()->image('rotan.jpg', 800, 800),
    ])->assertRedirect('/admin/frame');

    $frame = Frame::where('name', 'Frame Rotan')->sole();
    expect($frame->slug)->toBe('frame-rotan');
    Storage::disk('public')->assertExists($frame->image_path);

    $this->put("/admin/frame/{$frame->id}", ['name' => 'Frame Rotan Natural', 'category' => 'kayu', 'price' => 250000, 'image_path_remove' => true])
        ->assertRedirect('/admin/frame');
    expect($frame->fresh()->only(['name', 'price', 'image_path']))->toBe(['name' => 'Frame Rotan Natural', 'price' => 250000, 'image_path' => null]);

    $this->delete("/admin/frame/{$frame->id}")->assertRedirect();
    expect(Frame::find($frame->id))->toBeNull();
});

test('uploads must be jpg, png or webp up to 5 MB', function () {
    Storage::fake('public');
    $this->actingAs(admin());
    $base = ['title' => 'Es teh', 'category' => 'menu'];

    $this->post('/admin/cafe', [...$base, 'image_path' => UploadedFile::fake()->create('menu.pdf', 100, 'application/pdf')])
        ->assertSessionHasErrors('image_path');
    $this->post('/admin/cafe', [...$base, 'image_path' => UploadedFile::fake()->image('big.jpg')->size(6000)])
        ->assertSessionHasErrors('image_path');
    // A new cafe photo needs an image.
    $this->post('/admin/cafe', $base)->assertSessionHasErrors('image_path');

    expect(CafePhoto::where('title', 'Es teh')->exists())->toBeFalse();

    $this->post('/admin/cafe', [...$base, 'image_path' => UploadedFile::fake()->image('teh.webp', 800, 600)])->assertRedirect('/admin/cafe');
    Storage::disk('public')->assertExists(CafePhoto::where('title', 'Es teh')->sole()->image_path);
});

test('makeup artists accept a pasted Instagram link and show up in the quiz', function () {
    $this->actingAs(admin())->post('/admin/mua', ['name' => 'Sari MUA', 'instagram' => 'https://www.instagram.com/sari.mua/', 'is_active' => true])
        ->assertRedirect('/admin/mua');

    expect(MakeupArtist::where('name', 'Sari MUA')->value('instagram'))->toBe('sari.mua');

    $this->post('/admin/mua', ['name' => 'Salah', 'instagram' => 'bukan akun!'])->assertSessionHasErrors('instagram');

    $this->get('/booking')->assertInertia(fn (Assert $page) => $page
        ->where('makeupArtists.0.url', 'https://instagram.com/lisamua')
        ->has('makeupArtists', 4)
        ->where('makeupArtists.1.name', 'Sari MUA'));
});

test('photographer portfolio keeps existing photos and adds new uploads', function () {
    Storage::fake('public');
    $this->actingAs(admin());
    $photographer = Photographer::where('slug', 'tim-3')->first();
    $keep = $photographer->portfolio[0];

    $this->put("/admin/fotografer/{$photographer->id}", [
        'name' => 'Tim 3', 'session_fee' => 50000, 'experience_years' => 4, 'is_active' => true,
        'service_slugs' => ['family', 'personal'],
        'portfolio_keep' => [$keep],
        'portfolio_new' => [UploadedFile::fake()->image('a.webp'), UploadedFile::fake()->image('b.png')],
    ])->assertRedirect('/admin/fotografer');

    $photographer->refresh();
    expect($photographer->portfolio)->toHaveCount(3)
        ->and($photographer->portfolio[0])->toBe($keep)
        ->and($photographer->session_fee)->toBe(50000)
        ->and($photographer->service_slugs)->toBe(['family', 'personal']);
});

test('validation errors are shown in Indonesian', function () {
    $this->actingAs(admin())->post('/admin/faq', [])->assertSessionHasErrors(['question' => 'Pertanyaan wajib diisi.']);
});

test('records in use cannot be deleted', function () {
    $booking = paidDpBooking();
    $this->actingAs(admin());

    $this->delete('/admin/fotografer/'.$booking->photographer_id)->assertSessionHas('error');
    $this->delete('/admin/tema/'.Theme::query()->where('code', 'classic')->value('id'))->assertSessionHas('error');
    $this->delete('/admin/pengguna/'.admin()->id)->assertSessionHas('error');
    expect(Photographer::find($booking->photographer_id))->not->toBeNull();
});

test('staff record the 70% balance at the studio by booking code', function () {
    $booking = paidDpBooking(); // total 300.000, DP 90.000
    $this->actingAs(admin());

    $this->get('/admin/booking?search='.$booking->code)->assertInertia(fn (Assert $page) => $page
        ->has('rows.data', 1)
        ->where('rows.data.0.balance', 210000));

    $this->post("/admin/booking/{$booking->code}/pelunasan", ['method' => 'qris', 'amount' => 300000])->assertSessionHasErrors('amount');
    $this->post("/admin/booking/{$booking->code}/pelunasan", ['method' => 'midtrans', 'amount' => 210000])->assertSessionHasErrors('method');

    $this->post("/admin/booking/{$booking->code}/pelunasan", ['method' => 'qris', 'amount' => 210000, 'note' => 'QRIS kasir'])->assertSessionHas('success');

    $booking->refresh();
    expect($booking->status)->toBe(BookingStatus::Paid)
        ->and($booking->balanceDue())->toBe(0)
        ->and($booking->fully_paid_at)->not->toBeNull()
        ->and(Payment::where('type', 'balance')->sole()->recorded_by)->toBe(admin()->id);

    $this->post("/admin/booking/{$booking->code}/selesai")->assertSessionHas('success');
    expect($booking->fresh()->status)->toBe(BookingStatus::Completed);
});

test('a balance can be paid in parts', function () {
    $booking = paidDpBooking();
    $this->actingAs(admin());

    $this->post("/admin/booking/{$booking->code}/pelunasan", ['method' => 'cash', 'amount' => 100000]);
    expect($booking->fresh()->status)->toBe(BookingStatus::DpPaid)->and($booking->fresh()->balanceDue())->toBe(110000);

    $this->post("/admin/booking/{$booking->code}/pelunasan", ['method' => 'transfer', 'amount' => 110000]);
    expect($booking->fresh()->status)->toBe(BookingStatus::Paid);
});

test('cancelling a booking frees the photographer slots', function () {
    $booking = paidDpBooking();
    $this->actingAs(admin())->post("/admin/booking/{$booking->code}/batal")->assertSessionHas('success');

    expect($booking->fresh()->status)->toBe(BookingStatus::Cancelled)->and(BookingSlot::count())->toBe(0);
});

test('the dashboard summarises payments and sessions', function () {
    paidDpBooking();
    Carbon::setTestNow('2026-11-10 08:00:00');
    CarbonImmutable::setTestNow('2026-11-10 08:00:00');

    $this->actingAs(admin())->get('/admin')->assertInertia(fn (Assert $page) => $page
        ->component('admin/dashboard')
        ->where('stats.todaySessions', 1)
        ->where('stats.dpThisMonth', 90000)
        ->where('stats.outstanding', 210000)
        ->has('today', 1));
});

test('opening hours and studio closures drive the schedule', function () {
    $this->actingAs(admin());
    $hours = collect(range(1, 7))->map(fn ($day) => ['day' => $day, 'open_time' => '10:00', 'close_time' => '18:00', 'is_closed' => $day >= 6])->all();

    $this->put('/admin/pengaturan', ['name' => 'Rumah Foto Malang', 'capacity_people' => 25, 'slot_minutes' => 30, 'hours' => $hours])
        ->assertSessionHas('success');

    $this->get('/booking?photographer=tim-3&month=2026-11&date=2026-11-10')->assertInertia(fn (Assert $page) => $page
        ->where('slots.slots.0.start', '10:00')
        ->where('slots.slots.0.end', '10:30')
        ->where('calendar.days.13.available', false)); // Saturday 14 Nov now closed

    $this->post('/admin/libur-studio', ['date' => '2026-11-11', 'reason' => 'Libur nasional'])->assertRedirect('/admin/libur-studio');
    $this->get('/booking?photographer=tim-1&month=2026-11')->assertInertia(fn (Assert $page) => $page
        ->where('calendar.days.10.available', false)
        ->where('calendar.days.10.reason', 'Libur nasional'));
});
