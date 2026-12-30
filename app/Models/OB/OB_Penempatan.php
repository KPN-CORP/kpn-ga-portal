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
     * Penempatan dari $baris (hasil semua()) yang tidak punya satu pun kerjaan aktif untuk OB itu.
     * Hasil per lantai + shift + sebab: [lantai_id, shift, ada (lantainya punya kerjaan, tapi khusus OB lain), user_ids]
     */
    public static function tanpaKerjaan(Collection $baris): Collection
    {
        $kerjaan = OB_Kerjaan::with(['lantai', 'petugas'])->where('aktif', true)->get()->map(fn ($k) => [
            'shift' => $k->shift, 'lantai' => $k->lantai->pluck('id')->all(), 'petugas' => $k->petugas->pluck('id')->all(),
        ]);

        return $baris->map(function ($p) use ($kerjaan) {
            $disini = $kerjaan->filter(fn ($k) => in_array($k['shift'], [$p['shift'], 'keduanya'], true) && in_array($p['lantai_id'], $k['lantai'], true));
            $dapat  = $disini->contains(fn ($k) => !$k['petugas'] || in_array($p['user_id'], $k['petugas'], true));

            return $dapat ? null : $p + ['ada' => $disini->isNotEmpty()];
        })->filter()->groupBy(fn ($p) => $p['lantai_id'] . '|' . $p['shift'])
            ->map(fn ($g) => ['lantai_id' => $g[0]['lantai_id'], 'shift' => $g[0]['shift'], 'ada' => $g[0]['ada'], 'user_ids' => $g->pluck('user_id')->all()])
            ->values();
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
