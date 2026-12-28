<?php

namespace App\Models\OB;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/** Laporan shift yang sudah dikirim (satu per tanggal + shift + lantai + OB). */
class OB_Shift extends Model
{
    protected $table = 'OB_shift';

    protected $fillable = ['tanggal', 'shift', 'lantai_id', 'user_id'];

    protected $casts = ['tanggal' => 'date:Y-m-d'];

    /** Dikirim lewat tengah malam (lembur shift Siang). */
    public function lewatTengahMalam(): bool
    {
        return $this->created_at && $this->created_at->toDateString() > $this->tanggal->toDateString();
    }

    /** Lembur: dikirim setelah jam kerja OB itu selesai, atau lewat tengah malam. */
    public function lembur(): bool
    {
        if (!$this->created_at) {
            return false;
        }

        return $this->lewatTengahMalam()
            || OB_JamKerja::lewatSelesai((int) $this->user_id, $this->shift, $this->tanggal, $this->created_at);
    }

    public function detail()
    {
        return $this->hasMany(OB_ShiftDetail::class, 'shift_id');
    }

    public function lantai()
    {
        return $this->belongsTo(OB_Lantai::class, 'lantai_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
