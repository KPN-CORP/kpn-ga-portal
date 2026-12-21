<?php

namespace App\Models\OB;

use Illuminate\Database\Eloquent\Model;

class OB_Sabtu extends Model
{
    protected $table = 'OB_sabtu';

    protected $fillable = [
        'tanggal', 'area', 'nama_supervisor', 'mp_shift1', 'mp_shift2', 'foto_pagi', 'foto_siang',
        'rencana', 'status', 'submitted_at', 'created_by',
    ];

    protected $casts = ['tanggal' => 'date:Y-m-d', 'submitted_at' => 'datetime'];

    public function pekerjaan()
    {
        return $this->hasMany(OB_SabtuPekerjaan::class, 'sabtu_id')->orderBy('id');
    }

    public function sudahSubmit(): bool
    {
        return $this->status === 'submit';
    }

    /** Semua path foto laporan ini. */
    public function semuaFoto()
    {
        return $this->pekerjaan
            ->flatMap(fn ($p) => [$p->foto_before, $p->foto_progress, $p->foto_after])
            ->push($this->foto_pagi, $this->foto_siang)
            ->filter()->values();
    }
}
