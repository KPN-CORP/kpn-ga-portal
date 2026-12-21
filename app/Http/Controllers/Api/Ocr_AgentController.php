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

    /** Sekali sehari, menumpang panggilan worker supaya tidak bergantung pada cron di Cloud. */
    private function bersihkanFoto(): void
    {
        try {
            if (Cache::add('ocr_bersih_foto:' . today()->toDateString(), 1, now()->addDay())) {
                Ocr_Job::bersihkanFotoLama();
            }
        } catch (\Throwable $e) {
            report($e); // pembersihan tidak boleh mengganggu proses OCR
        }
    }

    public function next()
    {
        $this->catatSinyal();
        $this->bersihkanFoto();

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

    /**
     * Contoh untuk pembelajaran worker: teks struk + angka benar dari log BBM yang dikirim driver.
     * Hanya teks dan angkanya; tanpa nama, kendaraan, atau foto.
     */
    public function contoh()
    {
        $jobs = Ocr_Job::where('origin', $this->origin())
            ->where('kind', 'receipt')
            ->where('status', 'done')
            ->whereNotNull('context->isian')
            ->latest('id')->limit(500)->get();
        Ocr_Job::muatLog($jobs);

        return response()->json($jobs
            ->filter(fn ($j) => $j->logIsian && ! $j->logIsian->is_draft && ! empty($j->result['raw']))
            ->map(function ($j) {
                $isian = $j->penilaian()['isian']; // angka log saat ini, termasuk koreksi sesudah dikirim

                return ['raw' => $j->result['raw'], 'total' => $isian['total'] ?? null, 'jumlah' => $isian['jumlah'] ?? null];
            })
            ->values());
    }

    public function image($id)
    {
        $job = $this->mine((int) $id);
        // Form bisa sudah dikirim sebelum foto ini dibaca; saat itu fotonya diambil dari log
        $foto = $job->status === 'processing' ? $job->lokasiFoto() : null;
        abort_unless($foto, 404);
        abort_unless(Storage::disk($foto[0])->exists($foto[1]), 404, 'Foto tidak ada di server ini');

        return Storage::disk($foto[0])->response($foto[1]);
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

        // Foto belum dihapus: ditampilkan di Monitor OCR sampai form dikirim (lihat Ocr_Job::catatIsian)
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
        $job->update([
            'status'      => 'failed',
            'error'       => substr((string) $request->input('error'), 0, 500),
            'lease_until' => null,
        ]);

        return response()->json(['ok' => true]);
    }
}
