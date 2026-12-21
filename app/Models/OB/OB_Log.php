<?php

namespace App\Models\OB;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/** Log suruhan. */
class OB_Log extends Model
{
    protected $table = 'OB_log';

    protected $fillable = ['user_id', 'tanggal', 'jam_mulai', 'jam_selesai', 'disuruh_oleh', 'lokasi', 'uraian'];

    protected $casts = ['tanggal' => 'date:Y-m-d'];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** OB hanya boleh mengubah log miliknya pada hari log itu dibuat. */
    public function bisaDiubah($user): bool
    {
        return (int) $this->user_id === (int) $user->id && $this->created_at?->isToday();
    }

    public function getJamAttribute(): string
    {
        return substr($this->jam_mulai, 0, 5) . ($this->jam_selesai ? ' - ' . substr($this->jam_selesai, 0, 5) : '');
    }
}
