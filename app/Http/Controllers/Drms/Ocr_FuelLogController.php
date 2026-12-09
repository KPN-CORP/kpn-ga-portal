<?php

namespace App\Http\Controllers\Drms;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/**
 * Halaman BBM versi OCR. Tidak menyentuh halaman lama: data form diambil dari
 * FuelLogController@create, dan penyimpanan didelegasikan ke FuelLogController@store
 * (aturan validasi, kunci odometer, anti submit ganda, kompres foto semuanya sama).
 */
class Ocr_FuelLogController extends Controller
{
    public function create()
    {
        $view = app(FuelLogController::class)->create();

        return view('drms.ocr_fuel_logs.create', $view->getData());
    }

    public function store(Request $request)
    {
        return app(FuelLogController::class)->store($request);
    }
}
