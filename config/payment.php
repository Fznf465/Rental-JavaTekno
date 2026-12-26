<?php

/*
 * Rekening tujuan transfer yang ditampilkan ke customer.
 * Isi lewat .env (BANK_NAME, BANK_ACCOUNT_NUMBER, BANK_ACCOUNT_NAME). Nilai bawaan hanya contoh demo.
 */
return [
    'bank_name' => env('BANK_NAME', 'Bank Contoh'),
    'account_number' => env('BANK_ACCOUNT_NUMBER', '0000000000'),
    'account_name' => env('BANK_ACCOUNT_NAME', 'JavaTekno Rental'),
];
