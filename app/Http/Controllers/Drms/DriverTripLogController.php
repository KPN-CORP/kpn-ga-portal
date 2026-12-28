<?php

namespace App\Http\Controllers\Drms;

use App\Http\Controllers\Controller;
use App\Models\Drms\DriverRequest;
use App\Models\Drms\TripLog;
use App\Helpers\ImageHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DriverTripLogController extends Controller
{
    public function create($requestId)
    {
        // Form lama (tanpa OCR) diarahkan ke halaman OCR, supaya foto selalu diperiksa.
        // Halaman OCR memanggil method ini langsung (nama route-nya lain), jadi tidak berputar.
        if (config('ocr.driver_default', true) && request()->routeIs('drms.driver.trip.log.create')) {
            return redirect()->route('drms.ocr_trip_log.create', $requestId);
        }

        $request = DriverRequest::with('driver')->findOrFail($requestId);
        
        $driver = Auth::user()->driver;
        if (!$driver || $request->driver_id !== $driver->id) {
            abort(403, 'Anda tidak memiliki akses ke perjalanan ini.');
        }

        // Request yang menumpang ke trip lain tidak punya Log Perjalanan sendiri —
        // arahkan ke log trip induknya (1 trip fisik = 1 log saja).
        if ($request->merged_into_id) {
            return redirect()->route('drms.driver.trip.log.create', $request->merged_into_id)
                ->with('info', 'Perjalanan ini digabung dengan trip lain. Log perjalanan diisi di trip induknya.');
        }

        $log = TripLog::where('request_id', $requestId)->first();
        if ($log && $log->is_verified) {
            return redirect()->back()->with('info', 'Log perjalanan ini sudah diverifikasi admin.');
        }
        // Log yang ditolak tetap bisa dibuka (dilihat beserta alasannya), tapi formnya terkunci.

        if ($request->logFillExpired($log)) {
            return redirect()->route('drms.driver.dashboard')
                ->with('error', 'Batas pengisian log (' . DriverRequest::LOG_FILL_DAYS . ' hari setelah perjalanan) sudah lewat.');
        }

        if ($log && $log->needsRevision() && $log->revision_requested_at) {
            if (now()->diffInDays($log->revision_requested_at) >= 7) {
                return redirect()->back()->with('error', 'Batas waktu revisi 7 hari telah lewat. Log tidak dapat diperbaiki.');
            }
        }

        // Ambil odometer finish & foto "sesudah" dari trip log kendaraan yang sama
        // paling akhir, supaya Start (km) dan Foto Sebelum otomatis terisi dan
        // driver tidak perlu input ulang (double input).
        $previousOdometerFinish = null;
        $previousPhotoAfter = null;
        // true kalau foto otomatis itu dari trip driver yang sama (boleh ditampilkan).
        $previousPhotoMine = false;
        if ($request->vehicle_id) {
            $previousLog = TripLog::whereHas('request', function ($q) use ($request, $requestId) {
                    $q->where('vehicle_id', $request->vehicle_id)
                      ->where('id', '!=', $requestId);
                })
                ->whereNotNull('odometer_finish')
                ->orderByDesc('id')
                ->first();
            $previousOdometerFinish = $previousLog->odometer_finish ?? null;

            // Foto "Sesudah" tidak selalu terisi bareng odometer_finish (mis. draft),
            // jadi dicari terpisah dari log terakhir kendaraan yang sama yang punya foto.
            $previousPhotoLog = TripLog::whereHas('request', function ($q) use ($request, $requestId) {
                    $q->where('vehicle_id', $request->vehicle_id)
                      ->where('id', '!=', $requestId);
                })
                ->whereNotNull('photo_after')
                ->orderByDesc('id')
                ->first();
            $previousPhotoAfter = $previousPhotoLog->photo_after ?? null;
            $previousPhotoMine = $previousPhotoLog
                && (int) ($previousPhotoLog->request->driver_id ?? 0) === (int) $driver->id;
        }

        return view('drms.drivers.trip_log_form', compact('request', 'log', 'previousOdometerFinish', 'previousPhotoAfter', 'previousPhotoMine'));
    }

    public function store(Request $request, $requestId)
    {
        $requestData = DriverRequest::findOrFail($requestId);
        $driver = Auth::user()->driver;
        if (!$driver || $requestData->driver_id !== $driver->id) {
            abort(403);
        }

        $log = TripLog::where('request_id', $requestId)->first();
        if ($requestData->logFillExpired($log)) {
            return back()->withErrors('Batas pengisian log (' . DriverRequest::LOG_FILL_DAYS . ' hari setelah perjalanan) sudah lewat.');
        }
        if ($log) {
            if ($log->is_verified) {
                return back()->withErrors('Log sudah diverifikasi, tidak dapat diubah.');
            }
            if ($log->isRejected()) {
                return back()->withErrors('Log sudah ditolak admin dan tidak dapat diubah atau dikirim ulang.');
            }
            if ($log->is_submitted && !$log->is_verified && !$log->needsRevision()) {
                return back()->withErrors('Log sedang menunggu verifikasi, tidak dapat diubah.');
            }
            if ($log->needsRevision() && $log->revision_requested_at) {
                if (now()->diffInDays($log->revision_requested_at) >= 7) {
                    return back()->withErrors('Batas waktu revisi 7 hari telah lewat. Log tidak dapat diperbaiki.');
                }
            }
        }

        // Odometer wajib diisi kalau driver mengirim ke admin (submit=1), karena
        // Selesaikan perjalanan (DriverDashboardController::complete) mensyaratkan
        // odometer_start & odometer_finish terisi. Kalau cuma simpan draft (submit=0),
        // boleh kosong dulu.
        $isSubmitting = $request->has('submit') && $request->submit == '1';
        $this->validate($request, [
            'odometer_start' => ($isSubmitting ? 'required' : 'nullable') . '|integer|min:0',
            'odometer_finish' => ($isSubmitting ? 'required' : 'nullable') . '|integer|min:0|gte:odometer_start',
            // Tanpa batas ukuran (max) — foto akan dikompres otomatis oleh
            // ImageHelper::compressAndStore() sebelum disimpan, jadi driver bebas
            // upload foto dari kamera HP berapa pun ukurannya.
            'photo_before' => 'nullable|image',
            'photo_after' => 'nullable|image',
            'notes' => 'nullable|string|max:500',
        ], [
            'odometer_start.required' => 'Odometer Start (km) wajib diisi sebelum mengirim log ke admin.',
            'odometer_finish.required' => 'Odometer Finish (km) wajib diisi sebelum mengirim log ke admin.',
        ]);

        // Cari foto "sesudah" trip terakhir kendaraan yang sama (dipakai untuk
        // auto-fill photo_before) sekaligus untuk cek kelengkapan sebelum submit.
        $previousPhotoLog = null;
        if ($requestData->vehicle_id) {
            $previousPhotoLog = TripLog::whereHas('request', function ($q) use ($requestData, $requestId) {
                    $q->where('vehicle_id', $requestData->vehicle_id)
                      ->where('id', '!=', $requestId);
                })
                ->whereNotNull('photo_after')
                ->orderByDesc('id')
                ->first();
        }

        // Foto wajib diisi kalau driver mengirim ke admin (submit=1). Foto Sebelum
        // dianggap terisi kalau ada upload baru, sudah tersimpan sebelumnya, ATAU
        // bisa di-auto-fill dari foto Sesudah trip sebelumnya. Foto Sesudah tidak
        // punya sumber auto-fill, jadi wajib upload baru atau sudah tersimpan.
        if ($isSubmitting) {
            $willHavePhotoBefore = $request->hasFile('photo_before')
                || ($log->photo_before ?? null)
                || ($previousPhotoLog->photo_after ?? null);
            $willHavePhotoAfter = $request->hasFile('photo_after') || ($log->photo_after ?? null);

            if (!$willHavePhotoBefore || !$willHavePhotoAfter) {
                return back()->withErrors(
                    !$willHavePhotoBefore
                        ? 'Foto Sebelum wajib diisi sebelum mengirim log ke admin.'
                        : 'Foto Sesudah wajib diisi sebelum mengirim log ke admin.'
                )->withInput();
            }
        }

        // Pemeriksaan hasil OCR di server (tidak bisa dilewati dari browser): foto baru yang
        // masih dibaca atau tidak terbaca (buram) tidak boleh dikirim. Angka beda dengan foto
        // dan OCR yang gagal karena sistem tetap boleh, admin melihat tandanya.
        if ($isSubmitting && ($pesanOcr = $this->cekFotoOcr($request))) {
            return back()->withErrors($pesanOcr)->withInput();
        }

        DB::beginTransaction();
        try {
            $log = TripLog::firstOrNew(['request_id' => $requestId]);

            $log->fill($request->only([
                'odometer_start', 'odometer_finish', 'notes'
            ]));

            // Safety net: jika odometer_start belum pernah tersimpan dan tidak dikirim
            // dari form (field Start (km) bersifat readonly di sisi tampilan), ambil
            // otomatis dari odometer_finish trip terakhir kendaraan yang sama.
            if (!$log->odometer_start && !$request->filled('odometer_start')) {
                $previousLog = TripLog::whereHas('request', function ($q) use ($requestData, $requestId) {
                        $q->where('vehicle_id', $requestData->vehicle_id)
                          ->where('id', '!=', $requestId);
                    })
                    ->whereNotNull('odometer_finish')
                    ->orderByDesc('id')
                    ->first();
                if ($previousLog) {
                    $log->odometer_start = $previousLog->odometer_finish;
                }
            }

            if ($request->hasFile('photo_before')) {
                // Hanya hapus file lama jika benar-benar milik log ini (bukan sekadar
                // referensi/parameter ke foto_after log lain), supaya foto trip
                // sebelumnya yang dipinjam tidak ikut terhapus.
                if ($log->photo_before && !$this->isPhotoPathShared($log->photo_before, $log->id)) {
                    ImageHelper::deleteImage($log->photo_before);
                }
                $log->photo_before = ImageHelper::compressAndStore(
                    $request->file('photo_before'),
                    'trip_logs/before'
                );
            } elseif (!$log->photo_before) {
                // Foto Sebelum belum pernah tersimpan dan driver tidak upload foto baru:
                // ambil otomatis dari foto Sesudah trip terakhir kendaraan yang sama
                // (sudah dihitung di atas). Path foto lama dipakai langsung sebagai
                // referensi (parameter), tanpa duplikasi file, sama seperti odometer_start.
                if ($previousPhotoLog) {
                    $log->photo_before = $previousPhotoLog->photo_after;
                }
            }
            if ($request->hasFile('photo_after')) {
                // Sama seperti photo_before: jangan hapus file jika masih dipinjam
                // sebagai photo_before oleh log trip berikutnya (kendaraan yang sama).
                if ($log->photo_after && !$this->isPhotoPathShared($log->photo_after, $log->id)) {
                    ImageHelper::deleteImage($log->photo_after);
                }
                $log->photo_after = ImageHelper::compressAndStore(
                    $request->file('photo_after'),
                    'trip_logs/after'
                );
            }

            if ($request->has('submit') && $request->submit == '1') {
                $log->is_submitted = 1;
                $log->submitted_at = now();
                $log->is_verified = 0;
                $log->verified_by = null;
                $log->verified_at = null;
                $log->verification_notes = null;
                $log->revision_note = null;
                $log->revision_requested_at = null;
            } else {
                $log->is_submitted = 0;
            }

            $log->save();
            DB::commit();

            $message = $log->is_submitted ? 'Log berhasil dikirim ke admin.' : 'Log berhasil disimpan sebagai draft.';
            return redirect()->route('drms.driver.trip.log.create', $requestId)
                ->with('success', $message);

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors('Gagal menyimpan log: ' . $e->getMessage());
        }
    }

    /** Pesan kesalahan bila ada foto baru yang masih dibaca / tidak terbaca OCR, atau null. */
    protected function cekFotoOcr(Request $request): ?string
    {
        foreach (['photo_before' => 'Foto Sebelum', 'photo_after' => 'Foto Sesudah'] as $kolom => $nama) {
            $id = (int) $request->input('ocr_job_' . $kolom);
            if (!$request->hasFile($kolom) || !$id) {
                continue;
            }
            $job = \App\Models\Ocr_Job::where('user_id', Auth::id())->where('kind', 'odometer')->find($id);
            if (!$job) {
                continue;
            }
            if (in_array($job->status, ['pending', 'processing'], true)) {
                return "{$nama} masih dibaca. Tunggu sebentar sampai selesai, lalu kirim lagi.";
            }
            if ($job->status === 'done' && empty(($job->result ?? [])['value'])) {
                return "{$nama} buram atau angka km tidak terbaca. Foto ulang speedometer sampai angkanya jelas, lalu kirim lagi.";
            }
        }
        return null;
    }

    /**
     * Cek apakah path foto masih dipakai/direferensikan oleh trip log lain
     * (baik sebagai photo_before maupun photo_after). Dipakai supaya proses
     * hapus-foto-lama saat re-upload tidak menghapus file yang sebenarnya
     * "dipinjam" antar trip (lihat fitur auto-fill photo_before dari
     * photo_after trip sebelumnya).
     */
    protected function isPhotoPathShared($path, $excludeLogId = null): bool
    {
        if (!$path) {
            return false;
        }

        $query = TripLog::where(function ($q) use ($path) {
            $q->where('photo_before', $path)->orWhere('photo_after', $path);
        });

        if ($excludeLogId) {
            $query->where('id', '!=', $excludeLogId);
        }

        return $query->exists();
    }
}