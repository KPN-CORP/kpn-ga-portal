<?php

namespace App\Models\OB;

use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * Penempatan OB: lantai + shift tempat seorang OB bertugas (tetap, bisa diubah supervisor).
 * Penempatan efektif pada suatu tanggal: OB yang izin dikeluarkan; bila punya pengganti,
 * penggantinya mendapat lantai + shift itu selama izin.
 */
class OB_Penempatan extends Model
{
    protected $table = 'OB_penempatan';
    public $timestamps = false;
    public $incrementing = false;

    protected $fillable = ['user_id', 'lantai_id', 'shift'];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** Semua baris penempatan (array sederhana, ringan untuk dihitung berulang). */
    public static function semua(): Collection
    {
        return static::query()->get(['user_id', 'lantai_id', 'shift'])
            ->map(fn ($p) => ['user_id' => (int) $p->user_id, 'lantai_id' => (int) $p->lantai_id, 'shift' => $p->shift]);
    }

    /**
     * Penempatan efektif dari $baris (hasil semua()) dengan $izinHari (izin yang berlaku hari itu, dikunci user_id).
     * Hasil: [user_id, lantai_id, shift, ganti_id (OB yang digantikan | null)]
     */
    public static function efektif(Collection $baris, Collection $izinHari): Collection
    {
        return $baris->flatMap(function ($p) use ($izinHari) {
            $izin = $izinHari->get($p['user_id']);
            if (!$izin) {
                return [$p + ['ganti_id' => null]];
            }

            return $izin->pengganti_id ? [['user_id' => (int) $izin->pengganti_id, 'ganti_id' => $p['user_id']] + $p] : [];
        })->unique(fn ($p) => $p['user_id'] . '|' . $p['lantai_id'] . '|' . $p['shift'])->values();
    }

    /** Penempatan efektif pada satu tanggal. */
    public static function pada(CarbonInterface $tanggal): Collection
    {
        return static::efektif(static::semua(), OB_Izin::pada($tanggal));
    }

    /**
     * Apakah $userId bertanggung jawab atas tugas khususnya di lantai + shift itu?
     * OB tanpa penempatan sama sekali: ya di semua lantai kerjaannya (aturan lama).
     */
    public static function bertugas(Collection $baris, int $userId, int $lantaiId, string $shift): bool
    {
        $milik = $baris->where('user_id', $userId);

        return $milik->isEmpty() || $milik->contains(fn ($p) => $p['lantai_id'] === $lantaiId && $p['shift'] === $shift);
    }
}
