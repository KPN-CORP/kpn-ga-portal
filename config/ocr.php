<?php

return [
    // local = laptop, cloud = hosting. Database dipakai bersama, jadi job hanya dilayani oleh
    // server pemiliknya (foto OCR disimpan di storage masing-masing server).
    'origin' => env('OCR_ORIGIN', 'cloud'),

    // Pola sama dengan GA Agent: job yang diambil worker dikunci sekian detik (lease).
    'lease_seconds' => (int) env('OCR_LEASE_SECONDS', 120),
    'max_attempts'  => (int) env('OCR_MAX_ATTEMPTS', 3),

    // Odometer di luar rentang (km terakhir .. km terakhir + nilai ini) hanya diberi peringatan.
    'max_km_jump' => (int) env('OCR_MAX_KM_JUMP', 5000),
];
