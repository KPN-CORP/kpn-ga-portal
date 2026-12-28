<?php

namespace App\Models\OB;

use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Jam kerja (mis. "Pagi 07-15", "Siang 13-21") dan jam kerja tiap OB.
 * Laporan tetap dikelompokkan Pagi / Siang; jam ini dipakai untuk "sekarang", lembur, status Monitor & ketepatan KPI.
 * OB tanpa jam kerja memakai jam bawaan di OB_setting (Pagi: mulai pagi - mulai siang; Siang: mulai siang - akhir lembur).
 */
class OB_JamKerja extends Model
{
    protected $table = 'OB_jam_kerja';

    protected $fillable = ['nama', 'shift', 'mulai', 'selesai', 'batas', 'aktif'];

    protected $casts = ['aktif' => 'boolean'];

    /** OB yang memakai jam ini. */
    public function ob()
    {
        return $this->belongsToMany(\App\Models\User::class, 'OB_jam_ob', 'jam_id', 'user_id');
    }

    /** [user_id => [shift => ['mulai','selesai','batas','nama']]] */
    private static ?array $peta = null;

    public static function lupa(): void
    {
        self::$peta = null;
    }

    /** Jam kerja OB per shift yang dipilih supervisor. */
    public static function peta(): array
    {
        if (self::$peta !== null) {
            return self::$peta;
        }
        $peta = [];
        foreach (DB::table('OB_jam_ob as o')->join('OB_jam_kerja as j', 'j.id', '=', 'o.jam_id')
                     ->get(['o.user_id', 'o.shift', 'o.jam_id', 'j.nama', 'j.mulai', 'j.selesai', 'j.batas']) as $r) {
            $peta[(int) $r->user_id][$r->shift] = [
                'id' => (int) $r->jam_id, 'nama' => $r->nama, 'mulai' => $r->mulai, 'selesai' => $r->selesai, 'batas' => $r->batas ?: null,
            ];
        }

        return self::$peta = $peta;
    }

    /** Jam bawaan satu shift dari OB_setting. selesai null = Siang sampai akhir lembur esok hari. */
    public static function bawaan(string $shift): array
    {
        $jam = OB_Setting::jamShift();

        return [
            'id' => null, 'nama' => null,
            'mulai'   => $jam[$shift]['mulai'],
            'selesai' => $shift === 'pagi' ? $jam['siang']['mulai'] : null,
            'batas'   => $jam[$shift]['batas'],
        ];
    }

    /** Jam kerja OB untuk shift itu (pilihan supervisor, atau bawaan). */
    public static function untuk(?int $userId, string $shift): array
    {
        return ($userId ? (static::peta()[$userId][$shift] ?? null) : null) ?? static::bawaan($shift);
    }

    /** Tanggal kerja + jam; jam lebih kecil dari jam mulai = esok hari. */
    public static function waktu(CarbonInterface $tanggal, string $jam, string $mulai): Carbon
    {
        $t = Carbon::parse($tanggal->toDateString() . ' ' . $jam);

        return $jam < $mulai ? $t->addDay() : $t;
    }

    public static function mulai(?int $userId, string $shift, CarbonInterface $tanggal): Carbon
    {
        $j = static::untuk($userId, $shift);

        return static::waktu($tanggal, $j['mulai'], $j['mulai']);
    }

    public static function selesai(?int $userId, string $shift, CarbonInterface $tanggal): Carbon
    {
        $j = static::untuk($userId, $shift);

        return $j['selesai']
            ? static::waktu($tanggal, $j['selesai'], $j['mulai'])
            : Carbon::parse($tanggal->toDateString() . ' ' . OB_Setting::jamAkhirSiang())->addDay();
    }

    /** Batas kirim; null bila tidak diatur. */
    public static function batas(?int $userId, string $shift, CarbonInterface $tanggal): ?Carbon
    {
        $j = static::untuk($userId, $shift);

        return $j['batas'] ? static::waktu($tanggal, $j['batas'], $j['mulai']) : null;
    }

    public static function sudahMulai(?int $userId, string $shift, CarbonInterface $tanggal): bool
    {
        return now()->gte(static::mulai($userId, $shift, $tanggal));
    }

    /** Laporan sudah wajib masuk: batas kirim lewat, atau tanpa batas: jam kerjanya selesai. */
    public static function jatuhTempo(?int $userId, string $shift, CarbonInterface $tanggal): bool
    {
        return now()->gte(static::batas($userId, $shift, $tanggal) ?? static::selesai($userId, $shift, $tanggal));
    }

    /** Waktu itu sudah lewat jam selesai shift (lembur). */
    public static function lewatSelesai(?int $userId, string $shift, CarbonInterface $tanggal, ?CarbonInterface $waktu = null): bool
    {
        return ($waktu ?? now())->gt(static::selesai($userId, $shift, $tanggal));
    }

    /** Shift yang sedang berjalan untuk OB ini: jam kerjanya sendiri dulu, lalu jam bawaan. */
    public static function sekarang(?int $userId): string
    {
        $tanggal = OB_Setting::tanggalKerja();
        foreach ($userId ? (static::peta()[$userId] ?? []) : [] as $shift => $j) {
            if (now()->gte(static::mulai($userId, $shift, $tanggal)) && now()->lt(static::selesai($userId, $shift, $tanggal))) {
                return $shift;
            }
        }

        return OB_Setting::shiftSekarang();
    }

    /** Teks jam, mis. "07:00 - 15:00" atau "mulai 14:00". */
    public static function rentang(?int $userId, string $shift): string
    {
        $j = static::untuk($userId, $shift);

        return $j['selesai'] ? $j['mulai'] . ' - ' . $j['selesai'] : 'mulai ' . $j['mulai'];
    }
}
