<?php

use App\Http\Controllers\Payment\PaymentNotificationController;
use App\Http\Controllers\Public\AboutController;
use App\Http\Controllers\Public\BookingController;
use App\Http\Controllers\Public\CafeController;
use App\Http\Controllers\Public\ContactController;
use App\Http\Controllers\Public\FaqController;
use App\Http\Controllers\Public\FrameController;
use App\Http\Controllers\Public\GalleryController;
use App\Http\Controllers\Public\HomeController;
use App\Http\Controllers\Public\ServiceController;
use App\Http\Controllers\Public\TestimonialController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/galeri', GalleryController::class)->name('gallery');
Route::get('/layanan', ServiceController::class)->name('services');
Route::get('/tentang', AboutController::class)->name('about');
Route::get('/kontak', ContactController::class)->name('contact');
Route::get('/faq', FaqController::class)->name('faq');
Route::get('/testimoni', TestimonialController::class)->name('testimonials');
Route::get('/frame', FrameController::class)->name('frames');
Route::get('/cafe', CafeController::class)->name('cafe');

Route::get('/booking', [BookingController::class, 'create'])->name('booking');
Route::post('/booking', [BookingController::class, 'store'])->middleware('throttle:10,1')->name('booking.store');
Route::get('/booking/{code}', [BookingController::class, 'show'])->name('booking.show');

// Midtrans HTTP notification: CSRF-exempt (bootstrap/app.php), verified by signature.
Route::post('/payments/notify', PaymentNotificationController::class)->middleware('throttle:120,1')->name('payments.notify');

require __DIR__.'/auth.php';
require __DIR__.'/admin.php';
