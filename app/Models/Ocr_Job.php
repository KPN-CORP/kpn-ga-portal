<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Ocr_Job extends Model
{
    /** Kunci cache: waktu terakhir worker menghubungi server ini. */
    public const SINYAL_WORKER = 'ocr_worker_terakhir';

    protected $table = 'ocr_jobs';

    protected $fillable = [
        'kind', 'origin', 'user_id', 'vehicle_id', 'context', 'disk', 'image_path',
        'status', 'attempts', 'lease_until', 'result', 'score', 'error',
    ];

    protected $casts = [
        'context'     => 'array',
        'result'      => 'array',
        'lease_until' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function vehicle()
    {
        return $this->belongsTo(Drms\Vehicle::class, 'vehicle_id');
    }

    /**
     * Alasan job ini perlu dicek (kosong = baik). Status "done" hanya berarti foto selesai diproses,
     * jadi hasil yang kosong atau tidak wajar ikut ditandai.
     *
     * @return string[]
     */
    public function masalah(): array
    {
        if ($this->status === 'failed') {
            return ['Gagal diproses'];
        }
        if ($this->status !== 'done') {
            return $this->created_at->lt(now()->subMinutes(2)) ? ['Belum selesai lebih dari 2 menit'] : [];
        }

        $r = $this->result ?? [];

        if ($this->kind === 'odometer') {
            if (($r['value'] ?? null) === null) {
                return ['Angka km tidak terbaca'];
            }
            return ($r['plausible'] ?? true) === false ? ['Km tidak sesuai km terakhir'] : [];
        }

        $masalah = [];
        $total = $r['total'] ?? null;
        $liter = $r['liters'] ?? null;
        $kwh   = $r['kwh'] ?? null;

        if ($total === null) {
            $masalah[] = 'Total tidak terbaca';
        }
        if ($liter === null && $kwh === null) {
            $masalah[] = 'Liter/kWh tidak terbaca';
        }
        // Harga satuan di luar kisaran umum = kemungkinan salah baca liter, kWh, atau total
        if ($total && $liter && ($total / $liter < 5000 || $total / $liter > 40000)) {
            $masalah[] = 'Harga per liter tidak wajar (Rp ' . number_format($total / $liter, 0, ',', '.') . ')';
        }
        if ($total && $kwh && ($total / $kwh < 1000 || $total / $kwh > 10000)) {
            $masalah[] = 'Harga per kWh tidak wajar (Rp ' . number_format($total / $kwh, 0, ',', '.') . ')';
        }

        return $masalah;
    }

    // origin otomatis diisi dari OCR_ORIGIN di .env (local / cloud)
    protected static function booted(): void
    {
        static::creating(function ($m) {
            if (empty($m->origin)) {
                $m->origin = config('ocr.origin', 'cloud');
            }
        });
    }
}
