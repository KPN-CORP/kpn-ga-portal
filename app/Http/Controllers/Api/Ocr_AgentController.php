<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\GaFile;
use App\Models\Ocr_Job;
use App\Services\FileCacheService;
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

    // ---------------------------------------------------------------------------------------------
    // AI pembaca ketiga (analisis). Urutan: OCR -> submit driver -> AI. Hasil AI hanya dicatat di
    // context.ai untuk Monitor OCR; tidak mengubah hasil OCR maupun isian driver.
    // ---------------------------------------------------------------------------------------------

    /** Lewat batas ini, foto yang masih "proses" dianggap terputus dan boleh diambil lagi. */
    private const AI_PROSES_MENIT = 15;
    private const AI_MAKS_COBA = 2;

    /**
     * Foto berikutnya untuk AI. Urutan: (1) bermasalah & ada submit driver, (2) ada submit driver,
     * (3) bermasalah tanpa pembanding, (4) sisanya. Dalam tiap kelompok yang terbaru dulu.
     * ?hanya_masalah=1 -> hanya foto yang OCR-nya kosong / berbeda / tidak wajar.
     */
    public function aiNext(Request $request)
    {
        $this->catatSinyal();
        $hanyaMasalah = $request->boolean('hanya_masalah');
        $basi = now()->subMinutes(self::AI_PROSES_MENIT)->toDateTimeString();

        $calon = Ocr_Job::where('origin', $this->origin())
            ->where('status', 'done')
            ->where('created_at', '<', now()->subMinutes(2)) // beri waktu driver mengirim form dulu
            ->where(function ($q) use ($basi) {
                $q->whereNull('context->ai')
                  ->orWhere(fn ($q2) => $q2->where('context->ai->status', 'proses')->where('context->ai->mulai', '<', $basi));
            })
            ->orderByDesc('id')->limit(300)->get();
        Ocr_Job::muatLog($calon);

        $urut = $calon->map(function ($j) {
            $n = $j->penilaian();
            $masalah = in_array($n['kode'], ['beda', 'kosong', 'cek'], true);
            $pembanding = (bool) array_filter($n['isian'] ?? [], fn ($v) => $v !== null);

            return ['job' => $j, 'masalah' => $masalah, 'grup' => $pembanding ? ($masalah ? 1 : 2) : ($masalah ? 3 : 4)];
        })
            ->when($hanyaMasalah, fn ($c) => $c->where('masalah', true))
            ->sortBy([['grup', 'asc'], [fn ($a, $b) => $b['job']->id <=> $a['job']->id]]);

        foreach ($urut as ['job' => $job]) {
            $coba = (int) ($job->context['ai']['coba'] ?? 0);
            if ($coba >= self::AI_MAKS_COBA) {
                $job->simpanAi(['status' => 'gagal', 'error' => 'terputus ' . $coba . ' kali', 'waktu' => now()->toDateTimeString()]);
                continue;
            }
            $foto = $job->lokasiFoto();
            if ($foto && ! Storage::disk($foto[0])->exists($foto[1])
                && ($arsip = GaFile::lookup($foto[0], $foto[1])) && $arsip->isLocalVerified()) {
                // sudah dipindah ke server kantor: minta dikembalikan, dibaca AI pada giliran berikutnya
                app(FileCacheService::class)->requestRestore($arsip, null);
                continue;
            }
            if (! $foto || ! Storage::disk($foto[0])->exists($foto[1])) {
                // foto sudah diganti / dihapus: tandai supaya tidak terus menjadi calon
                $job->simpanAi(['status' => 'tanpa_foto', 'waktu' => now()->toDateTimeString()]);
                continue;
            }
            $job->simpanAi(['status' => 'proses', 'mulai' => now()->toDateTimeString(), 'coba' => $coba + 1]);

            return response()->json(['id' => $job->id, 'kind' => $job->kind]);
        }

        return response()->noContent();
    }

    public function aiImage($id)
    {
        $job = $this->mine((int) $id);
        abort_unless(($job->context['ai']['status'] ?? '') === 'proses', 409);
        $foto = $job->lokasiFoto();
        abort_unless($foto && Storage::disk($foto[0])->exists($foto[1]), 404, 'Foto tidak ada di server ini');

        return Storage::disk($foto[0])->response($foto[1]);
    }

    public function aiResult(Request $request, $id)
    {
        $data = $request->validate([
            'jawaban' => 'nullable|array',
            'mentah'  => 'nullable|string|max:5000',
            'detik'   => 'nullable|numeric|min:0',
            'model'   => 'nullable|string|max:100',
            'error'   => 'nullable|string|max:5000',
        ]);

        $job = $this->mine((int) $id);
        if (($job->context['ai']['status'] ?? '') !== 'proses') {
            return response()->json(['ok' => false, 'reason' => 'not_processing'], 409);
        }

        $job->simpanAi(array_filter([
            'status'  => empty($data['error']) ? 'selesai' : 'gagal',
            'jawaban' => $data['jawaban'] ?? null,
            'mentah'  => isset($data['mentah']) ? mb_substr($data['mentah'], 0, 500) : null,
            'detik'   => isset($data['detik']) ? round((float) $data['detik'], 1) : null,
            'model'   => $data['model'] ?? null,
            'error'   => isset($data['error']) ? mb_substr($data['error'], 0, 300) : null,
            'waktu'   => now()->toDateTimeString(),
        ], fn ($v) => $v !== null));

        return response()->json(['ok' => true]);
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
