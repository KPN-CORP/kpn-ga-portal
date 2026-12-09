<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Ocr_Job extends Model
{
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
