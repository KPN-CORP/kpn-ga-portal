<?php

return [
    /*
     | Tanggal paling awal (Y-m-d) pengeluaran / pengisian BBM boleh diajukan reimburse.
     | Isi di .env (DRMS_REIMBURSE_SINCE=2026-12-01) supaya data lama yang sudah dibayar
     | di luar sistem tidak bisa diklaim lagi. Kosong = semua tanggal.
     */
    'reimburse_since' => env('DRMS_REIMBURSE_SINCE'),
];
