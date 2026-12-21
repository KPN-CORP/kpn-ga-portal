<?php

namespace App\Models\OB;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;

class OB_Kerjaan extends Model
{
    protected $table = 'OB_kerjaan';

    protected $fillable = ['nama', 'kategori_id', 'metode_id', 'jenis_id', 'shift', 'frekuensi', 'aktif', 'created_by'];

    protected $casts = ['aktif' => 'boolean'];

    public const SHIFT = ['pagi' => 'Pagi', 'siang' => 'Siang'];

    public function lantai()
    {
        return $this->belongsToMany(OB_Lantai::class, 'OB_kerjaan_lantai', 'kerjaan_id', 'lantai_id');
    }

    public function kategori()
    {
        return $this->belongsTo(OB_Master::class, 'kategori_id');
    }

    public function metode()
    {
        return $this->belongsTo(OB_Master::class, 'metode_id');
    }

    public function jenis()
    {
        return $this->belongsTo(OB_Master::class, 'jenis_id');
    }

    /** Kerjaan aktif pada tanggal itu. Mingguan hanya muncul hari Sabtu. */
    public function scopeBerlaku($q, CarbonInterface $tanggal)
    {
        $q->where('aktif', true);
        if (!$tanggal->isSaturday()) {
            $q->where('frekuensi', 'harian');
        }
    }

    public function scopeUntukShift($q, string $shift)
    {
        $q->whereIn('shift', [$shift, 'keduanya']);
    }
}
