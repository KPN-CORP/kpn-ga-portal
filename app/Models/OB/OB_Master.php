<?php

namespace App\Models\OB;

use Illuminate\Database\Eloquent\Model;

/** Pilihan yang diinput superadmin (kategori, metode, alasan, area, jenis khusus). */
class OB_Master extends Model
{
    protected $table = 'OB_master';

    protected $fillable = ['jenis', 'nama', 'urutan', 'aktif'];

    protected $casts = ['aktif' => 'boolean'];

    public const JENIS = [
        'kategori'     => 'Kategori',
        'metode'       => 'Metode',
        'alasan'       => 'Alasan',
        'area'         => 'Area',
        'jenis_khusus' => 'Jenis khusus',
    ];

    /** Pilihan aktif satu jenis; $sertakan = id yang sedang dipakai data lama walau sudah nonaktif. */
    public static function pilihan(string $jenis, array $sertakan = [])
    {
        return static::where('jenis', $jenis)
            ->where(fn ($q) => $q->where('aktif', true)->orWhereIn('id', array_filter($sertakan)))
            ->orderBy('urutan')->orderBy('nama')->get();
    }
}
