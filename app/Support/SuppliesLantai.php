<?php

namespace App\Support;

use App\Models\OB\OB_Lantai;
use App\Models\Supplies\SuppliesPermintaan;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Lantai permintaan Supplies. Urutan sumber:
 *  1. kolom supplies_permintaan.lantai (dipilih di form)
 *  2. lantai yang disebut di catatan ("Lantai 42 habis")
 *  3. posisi pemohon (tabel supplies_lantai_pemohon) - sementara, untuk data lama sebelum form punya pilihan lantai
 */
class SuppliesLantai
{
    public const TABEL_PEMOHON = 'supplies_lantai_pemohon';

    /** Nama lantai aktif, urut seperti master lantai Monitoring OB. */
    public static function pilihan(): array
    {
        return OB_Lantai::pilihan()->map(fn ($l) => $l->nama)->values()->all();
    }

    public static function siap(): bool
    {
        return Schema::hasTable(self::TABEL_PEMOHON);
    }

    /** [user_id => nama lantai] */
    public static function petaPemohon(): Collection
    {
        return self::siap() ? DB::table(self::TABEL_PEMOHON)->pluck('lantai', 'user_id') : collect();
    }

    public static function untuk(SuppliesPermintaan $p, Collection $peta): ?string
    {
        return $p->lantai ?: self::dariCatatan($p->keterangan) ?: $peta->get($p->id_user_pemohon);
    }

    /**
     * "Lantai 42 habis", "Lt42 abis", "46 habis", atau nomor unit Arandra ("v 2515 A").
     * Tanggal dibuang dulu. Null bila tidak disebut.
     */
    public static function dariCatatan(?string $catatan): ?string
    {
        $teks = preg_replace('~\b(tgl|tanggal)\s*\d+|\d+\s*/\s*\d+(\s*/\s*\d+)?~i', ' ', (string) $catatan);

        if (preg_match('/\b(?:lantai|lt)\.?\s*(\d{1,2})(?!\d)/i', $teks, $m) || preg_match('/(?<!\d)(4[1-8])(?!\d)/', $teks, $m)) {
            return (int) $m[1] === 25 ? 'Arandra' : 'Lantai ' . (int) $m[1];
        }

        return preg_match('/(?<!\d)25\d{2}(?!\d)/', $teks) ? 'Arandra' : null;
    }
}
