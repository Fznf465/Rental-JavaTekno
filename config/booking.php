<?php

return [
    // Batas waktu bayar sebelum pemesanan pending dibatalkan otomatis (jam).
    'pending_expiry_hours' => (int) env('BOOKING_PENDING_EXPIRY_HOURS', 24),
];
