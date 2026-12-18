<?php

namespace App\Http\Controllers\Drms;

use App\Http\Controllers\Controller;
use App\Models\Drms\Vehicle;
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
        $this->lengkapiKendaraan($request);

        return $response;
    }

    /** Foto yang dikirim sebelum driver memilih kendaraan: isi kendaraannya dari form yang disimpan. */
    private function lengkapiKendaraan(Request $request): void
    {
        try {
            $ids = collect(['ocr_job_odometer_before', 'ocr_job_odometer_after', 'ocr_job_receipt'])
                ->map(fn ($n) => (int) $request->input($n))->filter()->all();
            $kendaraan = $ids ? Vehicle::find((int) $request->input('vehicle_id')) : null;

            if ($kendaraan) {
                Ocr_Job::whereIn('id', $ids)
                    ->where('user_id', Auth::id())
                    ->whereNull('vehicle_id')
                    ->toBase()->update(['vehicle_id' => $kendaraan->id]); // toBase: updated_at = waktu selesai OCR, jangan berubah
            }
        } catch (\Throwable $e) {
            report($e); // hanya data pemantauan, log BBM sudah tersimpan
        }
    }
}
