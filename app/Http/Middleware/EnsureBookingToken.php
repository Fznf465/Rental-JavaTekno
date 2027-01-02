<?php

namespace App\Http\Middleware;

use App\Models\Booking;
use App\Support\BookingToken;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Melindungi endpoint per-pemesanan: butuh header "Authorization: Bearer <access_token>".
 * Token salah, kedaluwarsa, atau milik pemesanan lain dijawab 404 (sama seperti halaman web),
 * agar kode booking tidak bisa ditebak-tebak.
 */
class EnsureBookingToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $param = $request->route('booking');
        $code = $param instanceof Booking ? $param->booking_code : (string) $param;

        abort_unless(BookingToken::valid($request->bearerToken(), $code), 404);

        return $next($request);
    }
}
