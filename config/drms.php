<?php

return [
    /*
     | Tanggal mulai fitur Reimburse driver (Y-m-d). Data sebelum tanggal ini adalah data lama:
     |  - tidak bisa diajukan reimburse (pengeluaran maupun BBM/Charging),
     |  - pengeluaran lama tidak bisa diedit/dihapus lewat menu Pengeluaran,
     |  - pengeluaran baru tidak boleh bertanggal sebelum tanggal ini.
     | Bisa ditimpa lewat DRMS_REIMBURSE_SINCE di .env. Kosong = tanpa batas.
     */
    'reimburse_since' => env('DRMS_REIMBURSE_SINCE', '2026-12-18'),
];
