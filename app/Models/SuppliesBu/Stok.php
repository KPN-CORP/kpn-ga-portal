<?php

namespace App\Models\SuppliesBu;

use App\Models\StockCtl\AreaKerja;
use Illuminate\Database\Eloquent\Model;

class Stok extends Model
{
    protected $table = 'supplies_bu_stok';
    protected $fillable = ['id_barang', 'id_area_kerja', 'jumlah', 'stok_minimum'];

    public function barang()
    {
        return $this->belongsTo(Barang::class, 'id_barang')->withTrashed();
    }

    public function areaKerja()
    {
        return $this->belongsTo(AreaKerja::class, 'id_area_kerja');
    }

    /** Baris stok terkunci untuk diubah; dibuat bila belum ada. Panggil di dalam DB::transaction(..., 3). */
    public static function kunci(int $idBarang, int $idArea): self
    {
        $baris = fn () => static::where('id_barang', $idBarang)->where('id_area_kerja', $idArea)->lockForUpdate();

        // Kunci dulu, insert hanya bila kosong: INSERT IGNORE pada baris yang ada memasang kunci baca
        // dan membuat dua proses bersamaan deadlock.
        if ($stok = $baris()->first()) {
            return $stok;
        }

        static::query()->insertOrIgnore([
            'id_barang' => $idBarang, 'id_area_kerja' => $idArea, 'created_at' => now(), 'updated_at' => now(),
        ]);

        return $baris()->firstOrFail();
    }
}
