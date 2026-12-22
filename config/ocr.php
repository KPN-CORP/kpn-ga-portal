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

    // Salinan foto OCR yang tidak pernah dikirim driver (form batal / foto diambil ulang) disimpan
    // sekian hari untuk bahan evaluasi di Monitor OCR, lalu dihapus otomatis. 0 = tidak dihapus.
    'hari_simpan' => (int) env('OCR_HARI_SIMPAN', 90),

    // true = driver diarahkan ke halaman OCR (Log Perjalanan & BBM). false = halaman lama.
    // Halaman lama tetap ada dan bisa diakses lewat URL-nya.
    'driver_default' => (bool) env('OCR_DRIVER_DEFAULT', true),
];
