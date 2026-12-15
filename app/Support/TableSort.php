<?php

namespace App\Support;

use Closure;
use Illuminate\Database\Eloquent\Builder;

/**
 * Urutkan SELURUH data (sebelum paginate) berdasarkan ?sort=kunci&dir=asc|desc.
 * Hanya kunci yang terdaftar di $kolom yang dipakai; tanpa ?sort urutan bawaan tidak berubah.
 *
 * Isi $kolom: 'nama_kolom', 'relasi.kolom' (belongsTo), atau closure($query, $arah).
 */
class TableSort
{
    public static function terapkan(Builder $query, array $kolom): Builder
    {
        $kunci = request()->query('sort');
        if (!is_string($kunci) || !isset($kolom[$kunci])) {
            return $query;
        }

        $arah  = request()->query('dir') === 'desc' ? 'desc' : 'asc';
        $model = $query->getModel();
        $spec  = $kolom[$kunci];

        $query->reorder(); // ganti urutan bawaan halaman

        if ($spec instanceof Closure) {
            $spec($query, $arah);
        } elseif (str_contains($spec, '.')) {
            [$relasi, $namaKolom] = explode('.', $spec, 2);
            $rel = $model->{$relasi}();
            // tanpa global scope: data yang sudah soft delete tetap punya nama untuk diurutkan
            $query->orderBy(
                $rel->getRelated()->newQueryWithoutScopes()
                    ->select($namaKolom)
                    ->whereColumn($rel->getQualifiedOwnerKeyName(), $rel->getQualifiedForeignKeyName())
                    ->limit(1),
                $arah
            );
        } else {
            $query->orderBy($model->qualifyColumn($spec), $arah);
        }

        // penentu terakhir supaya baris tidak loncat antar halaman
        return $query->orderBy($model->getQualifiedKeyName(), $arah);
    }
}
