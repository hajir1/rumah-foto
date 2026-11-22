<?php

use App\Http\Controllers\Admin;
use Illuminate\Support\Facades\Route;

/*
 * Admin panel: session login + admin role (EnsureUserIsAdmin).
 */
Route::prefix('admin')->name('admin.')->middleware(['auth', 'admin'])->group(function () {
    Route::get('/', Admin\DashboardController::class)->name('dashboard');

    Route::get('/booking', [Admin\BookingController::class, 'index'])->name('bookings.index');
    Route::get('/booking/{code}', [Admin\BookingController::class, 'show'])->name('bookings.show');
    Route::post('/booking/{code}/pelunasan', [Admin\BookingController::class, 'recordBalance'])->name('bookings.balance');
    Route::post('/booking/{code}/selesai', [Admin\BookingController::class, 'complete'])->name('bookings.complete');
    Route::post('/booking/{code}/batal', [Admin\BookingController::class, 'cancel'])->name('bookings.cancel');

    Route::get('/pembayaran', [Admin\PaymentController::class, 'index'])->name('payments.index');

    Route::get('/pengaturan', [Admin\SettingsController::class, 'edit'])->name('settings.edit');
    Route::put('/pengaturan', [Admin\SettingsController::class, 'update'])->name('settings.update');

    $resources = [
        'layanan' => ['services', Admin\ServiceController::class],
        'paket' => ['packages', Admin\PackageController::class],
        'fotografer' => ['photographers', Admin\PhotographerController::class],
        'libur-fotografer' => ['time-off', Admin\PhotographerTimeOffController::class],
        'tema' => ['themes', Admin\ThemeController::class],
        'add-on' => ['addons', Admin\AddonController::class],
        'libur-studio' => ['closures', Admin\StudioClosureController::class],
        'frame' => ['frames', Admin\FrameController::class],
        'cafe' => ['cafe', Admin\CafePhotoController::class],
        'mua' => ['mua', Admin\MakeupArtistController::class],
        'galeri' => ['gallery', Admin\GalleryController::class],
        'faq' => ['faqs', Admin\FaqController::class],
        'testimoni' => ['testimonials', Admin\TestimonialController::class],
        'pelanggan' => ['customers', Admin\CustomerController::class],
        'pengguna' => ['users', Admin\UserController::class],
    ];

    foreach ($resources as $uri => [$name, $controller]) {
        Route::resource($uri, $controller)
            ->except('show')
            ->names($name)
            ->parameters([$uri => 'id']);
    }
});
