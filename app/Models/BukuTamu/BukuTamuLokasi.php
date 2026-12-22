<?php

namespace App\Models\BukuTamu;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class BukuTamuLokasi extends Model
{
    protected $table = 'tb_bukutamu_lokasi';

    protected $fillable = ['kode', 'nama', 'keterangan', 'is_active', 'batas_harian', 'created_by'];

    protected $casts = ['is_active' => 'boolean', 'batas_harian' => 'integer'];

    public const BATAS_HARIAN_DEFAULT = 300;

    /** Kode acak untuk URL QR, supaya lokasi lain tidak bisa ditebak dari urutan id. */
    public static function kodeBaru(): string
    {
        do {
            $kode = Str::lower(Str::random(10));
        } while (self::where('kode', $kode)->exists());

        return $kode;
    }

    /** Jumlah tamu hari ini lewat QR di lokasi ini (input admin tidak dihitung ke batas). */
    public function tamuHariIni(): int
    {
        return BukuTamu::lewatQr()->where('lokasi_id', $this->id)
            ->whereBetween('jam_masuk', [today(), today()->endOfDay()])
            ->count();
    }

    public function kuotaPenuh(): bool
    {
        return $this->tamuHariIni() >= $this->batas_harian;
    }

    public function urlScan(): string
    {
        return route('bukutamu.public.scan', $this->kode);
    }
}
