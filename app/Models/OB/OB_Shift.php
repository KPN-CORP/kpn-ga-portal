<?php

namespace App\Models\OB;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/** Laporan shift yang sudah dikirim (satu per tanggal + shift + lantai). */
class OB_Shift extends Model
{
    protected $table = 'OB_shift';

    protected $fillable = ['tanggal', 'shift', 'lantai_id', 'user_id'];

    protected $casts = ['tanggal' => 'date:Y-m-d'];

    public function detail()
    {
        return $this->hasMany(OB_ShiftDetail::class, 'shift_id');
    }

    public function lantai()
    {
        return $this->belongsTo(OB_Lantai::class, 'lantai_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
