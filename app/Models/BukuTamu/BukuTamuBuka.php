<?php

namespace App\Models\BukuTamu;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * QR yang sedang dibuka admin: satu baris per lokasi + jenis, berlaku sampai kolom `sampai`.
 * Kunci gabungan, jadi ditulis lewat query builder (bukan Eloquent).
 */
class BukuTamuBuka
{
    public const TABEL = 'tb_bukutamu_buka';

    /** Lama QR terbuka setiap kali admin menekan Buka. */
    public const MENIT = 15;

    public static function buka(int $lokasiId, int $jenisId, string $oleh): void
    {
        DB::table(self::TABEL)->updateOrInsert(
            ['lokasi_id' => $lokasiId, 'jenis_id' => $jenisId],
            ['sampai' => now()->addMinutes(self::MENIT), 'dibuka_oleh' => $oleh, 'created_at' => now(), 'updated_at' => now()]
        );
    }

    public static function tutup(int $lokasiId, int $jenisId): void
    {
        DB::table(self::TABEL)->where(['lokasi_id' => $lokasiId, 'jenis_id' => $jenisId])->delete();
    }

    /** [lokasi_id => [jenis_id => baris]] yang masih terbuka. */
    public static function terbuka(): Collection
    {
        return DB::table(self::TABEL)->where('sampai', '>', now())->get()
            ->groupBy('lokasi_id')
            ->map(fn ($g) => $g->keyBy('jenis_id'));
    }

    /** Jenis aktif yang sedang terbuka di satu lokasi. */
    public static function jenisTerbuka(int $lokasiId): Collection
    {
        $id = DB::table(self::TABEL)->where('lokasi_id', $lokasiId)->where('sampai', '>', now())->pluck('jenis_id');

        return BukuTamuJenis::aktif()->whereIn('id', $id)->get();
    }
}
