<?php

use App\Http\Controllers\Api\BookingApiController;
use App\Http\Controllers\Api\CatalogApiController;
use App\Http\Middleware\EnsureBookingToken;
use App\Http\Middleware\ForceJsonResponse;
use Illuminate\Support\Facades\Route;

/*
 * REST API v1 untuk aplikasi mobile. Awalan /api otomatis dari bootstrap/app.php, jadi alamat lengkapnya /api/v1/...
 * Tanpa login: customer memang tidak punya akun. Akses ke satu pemesanan memakai access_token
 * (header "Authorization: Bearer <token>") yang diberikan saat pemesanan dibuat atau lewat Cek Booking.
 */
Route::prefix('v1')->middleware(ForceJsonResponse::class)->group(function () {
    // Katalog dan jadwal (baca saja)
    Route::middleware('throttle:60,1')->group(function () {
        Route::get('payment-info', [CatalogApiController::class, 'paymentInfo']);
        Route::get('vehicles', [CatalogApiController::class, 'vehicles']);
        Route::get('vehicles/{vehicle}', [CatalogApiController::class, 'vehicle']);
        Route::get('vehicles/{vehicle}/booked-dates', [CatalogApiController::class, 'bookedDates']);
        Route::get('bus/routes', [CatalogApiController::class, 'routes']);
        Route::get('bus/schedules', [CatalogApiController::class, 'schedules']);
        Route::get('schedules/{schedule}/seats', [CatalogApiController::class, 'seats']);
    });

    // Membuat pemesanan dan Cek Booking (dibatasi ketat, sama seperti di web)
    Route::post('bookings/bus', [BookingApiController::class, 'storeBus'])->middleware('throttle:10,1');
    Route::post('bookings/car', [BookingApiController::class, 'storeCar'])->middleware('throttle:10,1');
    Route::post('bookings/lookup', [BookingApiController::class, 'lookup'])->middleware('throttle:5,1');

    // Per pemesanan: wajib access_token milik pemesanan itu
    Route::middleware(EnsureBookingToken::class)->group(function () {
        Route::get('bookings/{booking:booking_code}', [BookingApiController::class, 'show'])->middleware('throttle:60,1');
        Route::get('bookings/{booking:booking_code}/ticket', [BookingApiController::class, 'ticket'])->middleware('throttle:60,1');
        Route::post('bookings/{booking:booking_code}/proof', [BookingApiController::class, 'proof'])->middleware('throttle:10,1');
        Route::post('bookings/{booking:booking_code}/cancel', [BookingApiController::class, 'cancel'])->middleware('throttle:10,1');
    });
});
