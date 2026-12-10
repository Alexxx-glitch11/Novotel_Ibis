<?php

return [
    'duration_minutes' => (int) env('RESERVATION_DURATION_MINUTES', 120),
    'hold_minutes' => (int) env('RESERVATION_HOLD_MINUTES', 10),
    // Batas mengirim bukti pembayaran setelah reservasi dibuat (meja otomatis tersedia lagi bila lewat).
    'payment_window_minutes' => (int) env('RESERVATION_PAYMENT_WINDOW_MINUTES', 180),
    // Lama meja ditahan setelah bukti terkirim, sampai finance mengonfirmasi.
    'verification_hold_hours' => (int) env('RESERVATION_VERIFICATION_HOLD_HOURS', 48),
    'timezone' => env('RESERVATION_TIMEZONE', 'Asia/Jakarta'),
    'bank' => [
        'name' => env('RESERVATION_BANK_NAME'),
        'account_number' => env('RESERVATION_BANK_ACCOUNT_NUMBER'),
        'account_holder' => env('RESERVATION_BANK_ACCOUNT_HOLDER'),
    ],
];
