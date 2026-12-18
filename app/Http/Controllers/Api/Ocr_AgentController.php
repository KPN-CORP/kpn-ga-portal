<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Ocr_Job;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * API untuk worker OCR di Local Server KPN. Semua panggilan diinisiasi Local (pola sama dengan
 * GaAgentController): ambil job -> unduh foto -> kirim hasil / gagal.
 */
class Ocr_AgentController extends Controller
{
    /** Hanya melayani job milik server ini (database dipakai bersama local & cloud). */
    private function origin(): string
    {
        return (string) config('ocr.origin', 'cloud');
    }

    private function mine(int $id): Ocr_Job
    {
        return Ocr_Job::where('origin', $this->origin())->findOrFail($id);
    }

    /** Catat kapan worker terakhir menghubungi server (dipakai Monitor OCR), paling sering tiap 30 detik. */
    private function catatSinyal(): void
    {
        try {
            $terakhir = (int) Cache::get(Ocr_Job::SINYAL_WORKER, 0);
            if (now()->timestamp - $terakhir >= 30) {
                Cache::forever(Ocr_Job::SINYAL_WORKER, now()->timestamp);
            }
        } catch (\Throwable $e) {
            // pemantauan tidak boleh mengganggu proses OCR
        }
    }

    public function next()
    {
        $this->catatSinyal();

        $lease  = (int) config('ocr.lease_seconds', 120);
        $max    = (int) config('ocr.max_attempts', 3);
        $origin = $this->origin();

        // job yang lease-nya habis dan percobaan sudah habis -> gagal
        Ocr_Job::where('origin', $origin)
            ->where('status', 'processing')
            ->where('lease_until', '<', now())
            ->where('attempts', '>=', $max)
            ->update(['status' => 'failed', 'error' => 'timeout', 'lease_until' => null]);

        $job = DB::transaction(function () use ($origin, $lease, $max) {
            $job = Ocr_Job::where('origin', $origin)
                ->where(function ($q) {
                    $q->where('status', 'pending')
                      ->orWhere(function ($q2) {
                          $q2->where('status', 'processing')->where('lease_until', '<', now());
                      });
                })
                ->where('attempts', '<', $max)
                ->orderBy('id')
                ->lockForUpdate()
                ->first();

            if ($job) {
                $job->update([
                    'status'      => 'processing',
                    'lease_until' => now()->addSeconds($lease),
                    'attempts'    => $job->attempts + 1,
                ]);
            }

            return $job;
        });

        if (! $job) {
            return response()->noContent(); // 204
        }

        return response()->json([
            'id'      => $job->id,
            'kind'    => $job->kind,
            'context' => $job->context ?: new \stdClass(),
        ]);
    }

    public function image($id)
    {
        $job = $this->mine((int) $id);
        abort_unless($job->status === 'processing' && $job->image_path, 404);
        abort_unless(Storage::disk($job->disk)->exists($job->image_path), 404, 'Foto tidak ada di server ini');

        return Storage::disk($job->disk)->response($job->image_path);
    }

    public function result(Request $request, $id)
    {
        $data = $request->validate([
            'result' => 'required|array',
            'score'  => 'nullable|numeric|between:0,1',
        ]);

        $job = $this->mine((int) $id);
        if ($job->status !== 'processing') {
            return response()->json(['ok' => false, 'reason' => 'not_processing'], 409);
        }

        $this->dropImage($job);
        $job->update([
            'status'      => 'done',
            'result'      => $data['result'],
            'score'       => $data['score'] ?? null,
            'error'       => null,
            'lease_until' => null,
        ]);

        return response()->json(['ok' => true]);
    }

    public function fail(Request $request, $id)
    {
        $job = $this->mine((int) $id);
        if ($job->status !== 'processing') {
            return response()->json(['ok' => false, 'reason' => 'not_processing'], 409);
        }

        // foto buram/rusak tidak akan membaik kalau diulang -> langsung gagal
        $this->dropImage($job);
        $job->update([
            'status'      => 'failed',
            'error'       => substr((string) $request->input('error'), 0, 500),
            'lease_until' => null,
        ]);

        return response()->json(['ok' => true]);
    }

    /** Foto OCR tidak diperlukan lagi (foto asli ikut tersimpan lewat form fuel-log). */
    private function dropImage(Ocr_Job $job): void
    {
        if ($job->image_path) {
            Storage::disk($job->disk)->delete($job->image_path);
            $job->image_path = null;
        }
    }
}
