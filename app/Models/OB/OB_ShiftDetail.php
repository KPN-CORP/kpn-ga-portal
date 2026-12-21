<?php

namespace App\Models\OB;

use Illuminate\Database\Eloquent\Model;

class OB_ShiftDetail extends Model
{
    protected $table = 'OB_shift_detail';
    public $timestamps = false;

    protected $fillable = ['shift_id', 'kerjaan_id', 'nama_kerjaan', 'selesai', 'alasan'];

    protected $casts = ['selesai' => 'boolean'];
}
