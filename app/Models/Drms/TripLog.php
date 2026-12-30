<?php

namespace App\Models\Drms;

use Illuminate\Database\Eloquent\Model;
use App\Models\User;

class TripLog extends Model
{
    protected $table = 'drms_trip_logs';
    protected $dates = ['revision_requested_at'];
    
    protected $fillable = [
        'request_id',
        'odometer_start', 'odometer_finish',
        'photo_before', 'photo_after',
        'is_submitted', 'submitted_at',
        'is_verified', 'verified_by', 'verified_at', 'verification_notes',
        'rejected_at', 'rejected_by',
        'notes',
        'revision_note',
    ];

    protected $casts = [
        'odometer_start' => 'integer',
        'odometer_finish' => 'integer',
        'is_submitted' => 'boolean',
        'is_verified' => 'boolean',
        'submitted_at' => 'datetime',
        'verified_at' => 'datetime',
        'rejected_at' => 'datetime',
    ];

    public function request()
    {
        return $this->belongsTo(DriverRequest::class, 'request_id');
    }

    public function verifier()
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function getDistanceAttribute()
    {
        if ($this->odometer_start && $this->odometer_finish) {
            return $this->odometer_finish - $this->odometer_start;
        }
        return null;
    }

    public function isRevisionExpired(): bool
    {
        if (!$this->revision_requested_at) {
            return false;
        }
        return \Carbon\Carbon::now()->diffInDays($this->revision_requested_at) >= 7;
    }

    /**
     * Hasil baca OCR tiap foto, untuk admin. Isi properti $log->ocrHasil = ['start' => ..., 'finish' => ...],
     * masing-masing null (tidak ada foto) atau ['kode', 'terbaca', 'isian', 'job']:
     *   cocok | beda (driver mengisi angka lain) | tidak_terbaca | tidak_diperiksa (OCR mati / tanpa OCR)
     *   | sebelum_ocr (foto dikirim sebelum hasil OCR dicatat ke log, bukan gangguan)
     *   | trip_sebelumnya (Foto Sebelum diambil otomatis dari foto Sesudah trip sebelumnya).
     *
     * @param  \Illuminate\Support\Collection<int, self>  $logs
     */
    public static function muatOcr($logs): void
    {
        $ids = $logs->pluck('id')->filter()->values()->all();
        if (!$ids) return;

        $jobs = \App\Models\Ocr_Job::where('context->isian->log', 'trip')
            ->whereIn('context->isian->id', $ids)
            ->orderBy('id')->get();
        \App\Models\Ocr_Job::muatLog($jobs);
        $per = [];
        foreach ($jobs as $j) {
            $i = $j->context['isian'];
            $per[$i['id']][$i['peran']] = $j;            // job terbaru menimpa yang lama
        }

        // Foto Sebelum yang sama dengan foto Sesudah log lain = diambil otomatis dari trip sebelumnya
        $pinjam = self::whereIn('photo_after', $logs->pluck('photo_before')->filter()->unique()->all())
            ->pluck('photo_after')->flip();

        foreach ($logs as $log) {
            $hasil = [];
            foreach (['start' => 'photo_before', 'finish' => 'photo_after'] as $peran => $kolom) {
                $foto = $log->{$kolom};
                $job  = $per[$log->id][$peran] ?? null;
                if (!$foto) { $hasil[$peran] = null; continue; }
                if ($job && ($job->context['isian']['foto'] ?? null) === $foto) {
                    $p = $job->penilaian();
                    $kode = ['benar' => 'cocok', 'beda' => 'beda', 'kosong' => 'tidak_terbaca'][$p['kode']] ?? 'tidak_diperiksa';
                    $hasil[$peran] = ['kode' => $kode, 'terbaca' => $job->result['value'] ?? null,
                        'isian' => $peran === 'start' ? $log->odometer_start : $log->odometer_finish, 'job' => $job->id];
                    continue;
                }
                $kode = match (true) {
                    $peran === 'start' && isset($pinjam[$foto]) && !$job => 'trip_sebelumnya',
                    !$job && $log->waktuFoto($foto)->lt(\App\Models\Ocr_Job::MULAI_DICATAT) => 'sebelum_ocr',
                    default => 'tidak_diperiksa',
                };
                $hasil[$peran] = ['kode' => $kode, 'terbaca' => null, 'isian' => null, 'job' => null];
            }
            $log->ocrHasil = $hasil;
        }
    }

    /** Waktu foto disimpan, dari nama filenya (..._<unix>.jpg); nama lain: waktu log dikirim / dibuat. */
    private function waktuFoto(string $foto): \Carbon\Carbon
    {
        return preg_match('/_(\d{10})\.\w+$/', $foto, $m)
            ? \Carbon\Carbon::createFromTimestamp((int) $m[1], config('app.timezone'))
            : \Carbon\Carbon::parse($this->submitted_at ?? $this->created_at);
    }

    /** Ditolak admin (final): driver tidak bisa mengubah atau mengirim ulang. */
    public function isRejected(): bool
    {
        return !empty($this->rejected_at);
    }

    /** Sudah dikirim driver dan belum diputuskan admin. */
    public function isPending(): bool
    {
        return $this->is_submitted && !$this->is_verified && !$this->isRejected();
    }

    /**
     * Alur revisi lama (admin mengembalikan log ke driver). Sejak 28-12-2026 admin tidak lagi
     * mengembalikan log, hanya Setujui atau Tolak; ini tetap dipakai untuk log yang sudah
     * terlanjur dikembalikan sebelumnya.
     */
    public function needsRevision(): bool
    {
        return $this->is_submitted == 0 && $this->is_verified == 0 && !empty($this->verification_notes);
    }
}