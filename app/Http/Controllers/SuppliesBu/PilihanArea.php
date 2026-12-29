<?php

namespace App\Http\Controllers\SuppliesBu;

use App\Models\StockCtl\AreaKerja;
use App\Support\SuppliesBuAkses;

trait PilihanArea
{
    /** Area untuk filter: semua yang boleh dilihat. */
    protected function areaTerlihat(SuppliesBuAkses $akses)
    {
        return $akses->batasiArea(AreaKerja::with('bisnisUnit'))->orderBy('nama_area')->get();
    }

    /** Area untuk form yang mengubah data: hanya yang dikelola. */
    protected function areaDikelola(SuppliesBuAkses $akses)
    {
        return AreaKerja::with('bisnisUnit')->whereIn('id_area_kerja', $akses->areaKelola)->orderBy('nama_area')->get();
    }
}
