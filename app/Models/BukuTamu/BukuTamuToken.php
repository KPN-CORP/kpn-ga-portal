<?php

namespace App\Models\BukuTamu;

use Illuminate\Database\Eloquent\Model;

class BukuTamuToken extends Model
{
    protected $table = 'tb_bukutamu_token';

    public const UPDATED_AT = null;

    /** Lama token berlaku setelah QR di-scan. */
    public const MASA_BERLAKU_MENIT = 4;

    /** Form yang dikirim lebih cepat dari ini sejak dibuka dianggap bot. */
    public const MIN_DETIK_ISI = 13;

    protected $fillable = ['token', 'lokasi_id', 'jenis_id', 'session_id', 'ip', 'expires_at', 'used_at'];

    protected $casts = [
        'expires_at' => 'datetime',
        'used_at' => 'datetime',
    ];

    public function jenis()
    {
        return $this->belongsTo(BukuTamuJenis::class, 'jenis_id');
    }

    public function lokasi()
    {
        return $this->belongsTo(BukuTamuLokasi::class, 'lokasi_id');
    }

    /** Token hanya sah untuk browser yang scan, belum dipakai, dan belum lewat waktu. */
    public function sahUntuk(string $sessionId): bool
    {
        return $this->used_at === null
            && $this->expires_at->isFuture()
            && hash_equals($this->session_id, $sessionId);
    }
}
