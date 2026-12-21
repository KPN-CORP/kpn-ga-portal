<?php

namespace App\Models\OB;

use Illuminate\Database\Eloquent\Model;

class OB_Setting extends Model
{
    protected $table = 'OB_setting';
    protected $primaryKey = 'kunci';
    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = ['kunci', 'nilai'];

    /** Kategori GA Report tujuan sinkron, null bila belum dipilih. */
    public static function gaKategoriId(): ?int
    {
        return ((int) static::whereKey('ga_category_id')->value('nilai')) ?: null;
    }
}
