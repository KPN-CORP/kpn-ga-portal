<?php

namespace App\Http\Controllers\Drms;

use App\Http\Controllers\Controller;
use App\Models\Drms\FuelLog;
use App\Models\Ocr_Job;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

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
        $response = app(FuelLogController::class)->store($request);
        $this->catatIsian($request);

        return $response;
    }

    /** Hubungkan foto OCR dengan log BBM yang baru disimpan (dipakai Monitor OCR). */
    private function catatIsian(Request $request): void
    {
        try {
            if (! session()->has('success')) {
                return; // log tidak tersimpan
            }
            $log = FuelLog::where('user_id', Auth::id())
                ->where('vehicle_id', (int) $request->input('vehicle_id'))
                ->where('odometer_start', (int) $request->input('odometer_start'))
                ->where('created_at', '>=', now()->subMinutes(10))
                ->latest('id')->first();

            if ($log) {
                Ocr_Job::catatIsian([
                    'start'   => $request->hasFile('photo_dashboard_before') ? (int) $request->input('ocr_job_odometer_before') : 0,
                    'sesudah' => $request->hasFile('photo_dashboard_after') ? (int) $request->input('ocr_job_odometer_after') : 0,
                    'struk'   => $request->hasFile('receipt_file') ? (int) $request->input('ocr_job_receipt') : 0,
                ], Auth::id(), $log, $log->vehicle_id);
            }
        } catch (\Throwable $e) {
            report($e); // hanya data pemantauan, log BBM sudah tersimpan
        }
    }
}
