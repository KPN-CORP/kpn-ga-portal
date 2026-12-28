<?php

namespace App\Models\KN;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class KN_Riwayat extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'KN_riwayat';

    protected $fillable = ['pengajuan_id', 'user_id', 'aksi', 'catatan'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
