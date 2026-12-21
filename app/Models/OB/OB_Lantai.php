<?php

namespace App\Models\OB;

use Illuminate\Database\Eloquent\Model;

class OB_Lantai extends Model
{
    protected $table = 'OB_lantai';

    protected $fillable = ['nomor', 'urutan', 'untuk_shift', 'aktif'];

    protected $casts = ['untuk_shift' => 'boolean', 'aktif' => 'boolean'];

    public function kerjaan()
    {
        return $this->belongsToMany(OB_Kerjaan::class, 'OB_kerjaan_lantai', 'lantai_id', 'kerjaan_id');
    }

    /** "41" -> "Lantai 41"; nama bebas seperti "Lobby" dibiarkan. */
    public function getNamaAttribute(): string
    {
        return is_numeric($this->nomor) ? 'Lantai ' . $this->nomor : $this->nomor;
    }

    public static function pilihan(array $sertakan = [])
    {
        return static::where(fn ($q) => $q->where('aktif', true)->orWhereIn('id', array_filter($sertakan)))
            ->orderBy('urutan')->orderBy('nomor')->get();
    }

    /** Lantai yang diisi OB lewat Laporan Shift. */
    public static function untukShift()
    {
        return static::where('aktif', true)->where('untuk_shift', true)->orderBy('urutan')->orderBy('nomor')->get();
    }
}
