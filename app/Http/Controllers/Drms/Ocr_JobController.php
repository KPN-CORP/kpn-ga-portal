<?php

namespace App\Http\Controllers\Drms;

use App\Http\Controllers\Controller;
use App\Models\Drms\FuelLog;
use App\Models\Ocr_Job;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;

/** Dipanggil halaman driver: kirim foto ke antrean OCR & cek hasilnya. */
class Ocr_JobController extends Controller
{
    public function store(Request $request)
    {
        $request->validate([
            'image'        => 'required|image|max:10240',
            'kind'         => 'required|in:odometer,receipt',
            'vehicle_id'   => 'nullable|integer|exists:drms_vehicles,id',
            'filling_date' => 'nullable|date',
            'form'         => 'nullable|in:trip,fuel',
        ]);

        $kind      = $request->input('kind');
        $vehicleId = $request->input('vehicle_id');

        // Konteks untuk worker: km terakhir kendaraan (dipakai memilih angka yang masuk akal).
        $context = [];
        if ($request->filled('form')) {
            $context['form'] = $request->input('form'); // asal foto, ditampilkan di Monitor OCR
        }
        if ($kind === 'odometer' && $vehicleId) {
            $b = FuelLog::odometerBounds((int) $vehicleId, $request->input('filling_date') ?: now()->toDateString());
            if ($b['min'] !== null) {
                $context['last_km']  = $b['min'];
                $context['max_jump'] = (int) config('ocr.max_km_jump', 5000);
            }
        }

        // kecilkan dulu supaya cepat diunduh worker (sama dengan batas di ocr_client.blade.php)
        $manager = new ImageManager(new Driver());
        $img  = $manager->read($request->file('image')->getRealPath())
                        ->scaleDown(width: 2000, height: 2000);
        $path = 'ocr/' . Str::uuid() . '.jpg';
        // Disk 'local' tidak melempar error saat gagal menulis; tanpa cek ini job tetap dibuat
        // dan worker pasti gagal karena fotonya tidak ada.
        if (! Storage::disk('local')->put($path, (string) $img->toJpeg(80))) {
            Log::error('OCR: foto gagal disimpan', ['path' => $path, 'user_id' => Auth::id()]);
            return response()->json(['message' => 'Foto gagal disimpan di server.'], 503);
        }

        $job = Ocr_Job::create([
            'kind'       => $kind,
            'user_id'    => Auth::id(),
            'vehicle_id' => $vehicleId ?: null,
            'context'    => $context ?: null,
            'disk'       => 'local',
            'image_path' => $path,
        ]);

        return response()->json(['id' => $job->id]);
    }

    public function show($id)
    {
        $job = Ocr_Job::findOrFail($id);
        abort_unless($job->user_id === Auth::id(), 403);

        return response()->json([
            'status' => $job->status,   // pending | processing | done | failed
            'result' => $job->status === 'done' ? $job->result : null,
            'score'  => $job->score,
            'bukti_bayar' => $job->buktiBayar(), // bukti QRIS/EDC: form mengingatkan driver memfoto struk pompa
        ]);
    }
}
