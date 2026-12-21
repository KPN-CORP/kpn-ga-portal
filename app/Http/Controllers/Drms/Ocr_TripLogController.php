<?php

namespace App\Http\Controllers\Drms;

use App\Http\Controllers\Controller;
use App\Models\Drms\TripLog;
use App\Models\Ocr_Job;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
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
        $response = app(DriverTripLogController::class)->store($request, $requestId);
        $this->catatIsian($request, $requestId);

        return $this->keepOnOcrPage($response);
    }

    /** Hubungkan foto OCR dengan log perjalanan yang baru disimpan (dipakai Monitor OCR). */
    private function catatIsian(Request $request, $requestId): void
    {
        try {
            $log = session()->has('success') ? TripLog::with('request')->where('request_id', $requestId)->first() : null;

            if ($log) {
                Ocr_Job::catatIsian([
                    'start'  => $request->hasFile('photo_before') ? (int) $request->input('ocr_job_photo_before') : 0,
                    'finish' => $request->hasFile('photo_after') ? (int) $request->input('ocr_job_photo_after') : 0,
                ], Auth::id(), $log, $log->request?->vehicle_id);
            }
        } catch (\Throwable $e) {
            report($e); // hanya data pemantauan, log perjalanan sudah tersimpan
        }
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
