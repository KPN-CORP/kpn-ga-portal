<?php

namespace App\Models\OB;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/** Kerja tambahan. */
class OB_Log extends Model
{
    protected $table = 'OB_log';

    protected $fillable = ['user_id', 'tanggal', 'jam_mulai', 'jam_selesai', 'disuruh_oleh', 'lokasi', 'uraian'];

    protected $casts = ['tanggal' => 'date:Y-m-d'];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** OB hanya boleh mengubah log miliknya pada hari log itu dibuat. */
    public function bisaDiubah($user): bool
    {
        // Masih tanggal kerja yang sama (lembur lewat tengah malam tetap boleh mengubah log semalam)
        return (int) $this->user_id === (int) $user->id && $this->created_at
            && OB_Setting::tanggalKerja($this->created_at)->isSameDay(OB_Setting::tanggalKerja());
    }

    public function getJamAttribute(): string
    {
        $mulai   = substr($this->jam_mulai, 0, 5);
        $selesai = $this->jam_selesai ? substr($this->jam_selesai, 0, 5) : null;

        // Selesai lebih kecil dari mulai = lewat tengah malam
        return $mulai . ($selesai ? ' - ' . $selesai . ($selesai < $mulai ? ' (+1 hari)' : '') : '');
    }
}
