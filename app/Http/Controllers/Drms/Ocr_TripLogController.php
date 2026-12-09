<?php

namespace App\Http\Controllers\Drms;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Halaman Log Perjalanan versi OCR. Halaman lama tidak disentuh: data form diambil dari
 * DriverTripLogController@create dan penyimpanan didelegasikan ke DriverTripLogController@store
 * (cek driver, batas hari, kunci verifikasi, kompres foto, status draft/kirim semuanya sama).
 */
class Ocr_TripLogController extends Controller
{
    public function create($requestId)
    {
        $result = app(DriverTripLogController::class)->create($requestId);

        if ($result instanceof View) {
            return view('drms.ocr_trip_log.create', $result->getData());
        }

        return $this->keepOnOcrPage($result);
    }

    public function store(Request $request, $requestId)
    {
        return $this->keepOnOcrPage(app(DriverTripLogController::class)->store($request, $requestId));
    }

    /** Redirect ke halaman log lama -> arahkan ke halaman OCR (pesan flash ikut terbawa). */
    private function keepOnOcrPage($response)
    {
        if ($response instanceof RedirectResponse
            && preg_match('#/driver/trip-log/(\d+)/create$#', $response->getTargetUrl(), $m)) {
            return redirect()->route('drms.ocr_trip_log.create', $m[1]);
        }

        return $response;
    }
}
