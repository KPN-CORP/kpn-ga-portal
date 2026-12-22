<?php

namespace App\Models\OB;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;

/** Hari libur nasional / kantor: tidak dihitung untuk kepatuhan lapor. */
class OB_Libur extends Model
{
    protected $table = 'OB_libur';
    protected $primaryKey = 'tanggal';
    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = ['tanggal', 'nama'];

    protected $casts = ['tanggal' => 'date:Y-m-d'];

    /** ['Y-m-d' => nama] dalam rentang itu. */
    public static function dalam(CarbonInterface $dari, CarbonInterface $sampai): array
    {
        return static::whereBetween('tanggal', [$dari->toDateString(), $sampai->toDateString()])
            ->get()->mapWithKeys(fn ($l) => [$l->tanggal->toDateString() => $l->nama])->all();
    }
}
