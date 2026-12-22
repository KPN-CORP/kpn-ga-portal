<?php

namespace App\Models\OB;

use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/** Cuti / sakit / izin / libur seorang OB, dengan pengganti opsional untuk tugas khususnya. */
class OB_Izin extends Model
{
    protected $table = 'OB_izin';

    protected $fillable = ['user_id', 'dari', 'sampai', 'jenis', 'pengganti_id', 'keterangan', 'created_by'];

    protected $casts = ['dari' => 'date:Y-m-d', 'sampai' => 'date:Y-m-d'];

    public const JENIS = ['cuti' => 'Cuti', 'sakit' => 'Sakit', 'izin' => 'Izin', 'libur' => 'Libur'];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function pengganti()
    {
        return $this->belongsTo(User::class, 'pengganti_id');
    }

    public function scopeBersinggungan($q, CarbonInterface $dari, CarbonInterface $sampai)
    {
        $q->whereDate('dari', '<=', $sampai->toDateString())->whereDate('sampai', '>=', $dari->toDateString());
    }

    /** Izin yang berlaku pada tanggal itu, dikunci per user_id. */
    public static function pada(CarbonInterface $tanggal): Collection
    {
        return static::with(['user:id,name', 'pengganti:id,name'])->bersinggungan($tanggal, $tanggal)->get()->keyBy('user_id');
    }

    /** id OB yang sedang izin dan digantikan oleh $userId pada tanggal itu. */
    public static function digantikanOleh(int $userId, CarbonInterface $tanggal): array
    {
        return static::bersinggungan($tanggal, $tanggal)->where('pengganti_id', $userId)->pluck('user_id')->all();
    }

    public function berlakuPada(CarbonInterface $tanggal): bool
    {
        return $tanggal->betweenIncluded($this->dari, $this->sampai);
    }
}
