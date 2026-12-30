<?php

use App\Http\Controllers\Admin\PaymentProofController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PaymentPageController;
use App\Http\Controllers\TrackingController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

Route::get('/layanan/{type}', [CatalogController::class, 'index'])
    ->where('type', 'mobil|bus')
    ->name('catalog.index');

Route::get('/kendaraan/{vehicle}', [CatalogController::class, 'show'])
    ->name('catalog.show');

// Pemesanan (tanpa login). Pembatasan laju: melindungi dari spam dan tebak-tebakan kode.
Route::get('/booking/create', [BookingController::class, 'create'])->name('booking.create');
Route::post('/booking', [BookingController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('booking.store');
Route::post('/booking/mobil', [BookingController::class, 'storeCar'])
    ->middleware('throttle:10,1')
    ->name('booking.store.car');

Route::get('/booking/{booking:booking_code}/bayar', [PaymentPageController::class, 'show'])
    ->middleware('throttle:60,1')
    ->name('booking.pay');
Route::post('/booking/{booking:booking_code}/bukti', [PaymentPageController::class, 'upload'])
    ->middleware('throttle:10,1')
    ->name('booking.proof');

// Cek booking: ketat (5 percobaan per menit per IP) karena ini pintu yang bisa ditebak-tebak.
Route::get('/cek-booking', [TrackingController::class, 'form'])->name('booking.lookup');
Route::post('/cek-booking', [TrackingController::class, 'lookup'])
    ->middleware('throttle:5,1')
    ->name('booking.lookup.submit');

Route::get('/booking/{booking:booking_code}/tiket', [TrackingController::class, 'ticket'])
    ->middleware('throttle:60,1')
    ->name('booking.ticket');
Route::post('/booking/{booking:booking_code}/batal', [TrackingController::class, 'cancel'])
    ->middleware('throttle:10,1')
    ->name('booking.cancel');

// Bukti transfer untuk admin (disajikan dari disk privat; hanya admin yang login).
Route::get('/berkas/bukti/{payment}', PaymentProofController::class)->name('admin.payment-proof');
