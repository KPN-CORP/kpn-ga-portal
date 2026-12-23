<?php

namespace App\Models\OB;

use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;

/** Pengaturan modul OB, disimpan sebagai pasangan kunci-nilai. */
class OB_Setting extends Model
{
    protected $table = 'OB_setting';
    protected $primaryKey = 'kunci';
    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = ['kunci', 'nilai'];

    /** Pengaturan KPI & jam shift beserta nilai bawaannya. Jam batas kosong = ketepatan waktu tidak dihitung. */
    public const KPI = [
        'kpi_bobot_kepatuhan' => 30,
        'kpi_bobot_selesai'   => 40,
        'kpi_bobot_waktu'     => 30,
        'kpi_bobot_sabtu'     => 0,
        'kpi_target'          => 90,
        'kpi_cukup'           => 75,
        'kpi_hari'            => '1,2,3,4,5,6', // ISO: 1 = Senin ... 7 = Minggu
        'jam_pagi_mulai'      => '06:00',
        'jam_pagi_batas'      => '',
        'jam_siang_mulai'     => '14:00',
        'jam_siang_batas'     => '',
        'jam_siang_akhir'     => '06:00', // lembur shift Siang sampai jam ini (esok hari) tetap tercatat di tanggal kerja kemarin
    ];

    /** Identitas vendor outsourcing untuk sampul & tanda tangan PDF Laporan Sabtu. Kosong = baris tidak dicetak. */
    public const VENDOR = [
        'vendor_nama'       => '', // judul sampul, dicetak apa adanya
        'vendor_gm'         => '',
        'vendor_om'         => '',
        'vendor_supervisor' => '', // nama supervisor bawaan saat membuat laporan baru
        'vendor_pelapor'    => '', // "Dilaporkan Oleh" & nama tanda tangan; kosong = nama supervisor laporan
        'vendor_jabatan'    => '', // jabatan di bawah tanda tangan; kosong = "Supervisor - {nama vendor}"
    ];

    private static ?array $cache = null;

    public static function vendor(): array
    {
        return array_merge(self::VENDOR, static::whereIn('kunci', array_keys(self::VENDOR))->pluck('nilai', 'kunci')->map(fn ($v) => $v ?? '')->all());
    }

    public static function simpanVendor(array $data): void
    {
        foreach (array_intersect_key($data, self::VENDOR) as $k => $v) {
            static::updateOrCreate(['kunci' => $k], ['nilai' => trim((string) $v)]);
        }
    }

    /** Kategori GA Report tujuan sinkron, null bila belum dipilih. */
    public static function gaKategoriId(): ?int
    {
        return ((int) static::whereKey('ga_category_id')->value('nilai')) ?: null;
    }

    /** Semua pengaturan KPI (nilai tersimpan menimpa bawaan). */
    public static function kpi(): array
    {
        return static::$cache ??= array_merge(
            self::KPI,
            static::whereIn('kunci', array_keys(self::KPI))->pluck('nilai', 'kunci')->map(fn ($v) => $v ?? '')->all()
        );
    }

    public static function simpanKpi(array $data): void
    {
        foreach (array_intersect_key($data, self::KPI) as $k => $v) {
            static::updateOrCreate(['kunci' => $k], ['nilai' => $v === null ? '' : (string) $v]);
        }
        static::$cache = null;
    }

    /** ['pagi' => ['mulai' => '06:00', 'batas' => '12:00' | null], 'siang' => ...] */
    public static function jamShift(): array
    {
        $s = static::kpi();
        $jam = [];
        foreach (array_keys(OB_Kerjaan::SHIFT) as $shift) {
            $jam[$shift] = ['mulai' => $s["jam_{$shift}_mulai"] ?: self::KPI["jam_{$shift}_mulai"], 'batas' => $s["jam_{$shift}_batas"] ?: null];
        }

        return $jam;
    }

    /** Jam akhir lembur shift Siang (esok hari). '00:00' = tanpa lembur lewat tengah malam. */
    public static function jamAkhirSiang(): string
    {
        return static::kpi()['jam_siang_akhir'] ?: '00:00';
    }

    /**
     * Tanggal kerja: sebelum jam akhir shift Siang (misal 00:00-05:59) masih dihitung hari kemarin,
     * supaya OB yang lembur lewat tengah malam tercatat di tanggal & shift yang benar.
     */
    public static function tanggalKerja(?CarbonInterface $waktu = null): Carbon
    {
        $waktu = Carbon::instance($waktu ?? now());

        return $waktu->format('H:i') < static::jamAkhirSiang() ? $waktu->copy()->subDay()->startOfDay() : $waktu->copy()->startOfDay();
    }

    /** Sedang lembur lewat tengah malam (tanggal kalender sudah berganti, tanggal kerja belum). */
    public static function lewatTengahMalam(?CarbonInterface $waktu = null): bool
    {
        $waktu = $waktu ?? now();

        return !static::tanggalKerja($waktu)->isSameDay($waktu);
    }

    /** Shift yang sedang berjalan. Lewat tengah malam = masih shift Siang. */
    public static function shiftSekarang(?CarbonInterface $waktu = null): string
    {
        $waktu = $waktu ?? now();
        if (static::lewatTengahMalam($waktu)) {
            return 'siang';
        }

        return $waktu->format('H:i') >= static::jamShift()['siang']['mulai'] ? 'siang' : 'pagi';
    }

    /** Waktu (tanggal + jam) pada tanggal kerja itu; jam lebih kecil dari jam mulai shift = esok hari. */
    public static function waktu(CarbonInterface $tanggal, string $jam, string $shift): Carbon
    {
        $t = Carbon::parse($tanggal->toDateString() . ' ' . $jam);

        return $jam < static::jamShift()[$shift]['mulai'] ? $t->addDay() : $t;
    }

    public static function mulaiShift(string $shift, CarbonInterface $tanggal): Carbon
    {
        return static::waktu($tanggal, static::jamShift()[$shift]['mulai'], $shift);
    }

    /** Batas kirim shift; null bila tidak diatur. */
    public static function batasShift(string $shift, CarbonInterface $tanggal): ?Carbon
    {
        $batas = static::jamShift()[$shift]['batas'];

        return $batas ? static::waktu($tanggal, $batas, $shift) : null;
    }

    /** Akhir shift: Pagi = Siang mulai; Siang = jam akhir lembur esok hari. */
    public static function akhirShift(string $shift, CarbonInterface $tanggal): Carbon
    {
        return $shift === 'pagi'
            ? static::mulaiShift('siang', $tanggal)
            : Carbon::parse($tanggal->toDateString() . ' ' . static::jamAkhirSiang())->addDay();
    }

    /** Shift pada tanggal kerja itu sudah dimulai? */
    public static function shiftSudahMulai(string $shift, CarbonInterface $tanggal): bool
    {
        return now()->gte(static::mulaiShift($shift, $tanggal));
    }

    /** Laporan shift ini sudah wajib masuk? (batas kirim lewat; tanpa batas: shift sudah berakhir) */
    public static function shiftJatuhTempo(string $shift, CarbonInterface $tanggal): bool
    {
        return now()->gte(static::batasShift($shift, $tanggal) ?? static::akhirShift($shift, $tanggal));
    }

    /** Teks rentang jam, misal "06:00 - 14:00". */
    public static function rentangShift(string $shift): string
    {
        $jam = static::jamShift();

        return $shift === 'pagi'
            ? $jam['pagi']['mulai'] . ' - ' . $jam['siang']['mulai']
            : 'mulai ' . $jam['siang']['mulai'];
    }
}
