<?php

namespace App\Models\OB;

use App\Models\Work\WorkReport;
use Illuminate\Database\Eloquent\Model;

class OB_SabtuPekerjaan extends Model
{
    protected $table = 'OB_sabtu_pekerjaan';

    protected $fillable = [
        'sabtu_id', 'nama', 'lantai_id', 'jenis_id', 'lokasi', 'jam_mulai', 'jam_selesai',
        'foto_before', 'foto_progress', 'foto_after', 'sync_status', 'sync_pesan', 'sync_pada',
    ];

    protected $casts = ['sync_pada' => 'datetime'];

    public function sabtu()
    {
        return $this->belongsTo(OB_Sabtu::class, 'sabtu_id');
    }

    public function lantai()
    {
        return $this->belongsTo(OB_Lantai::class, 'lantai_id');
    }

    public function jenis()
    {
        return $this->belongsTo(OB_Master::class, 'jenis_id');
    }

    public function gaReport()
    {
        return $this->hasOne(WorkReport::class, 'OB_pekerjaan_id');
    }

    public function getNamaLantaiAttribute(): string
    {
        return $this->lantai ? $this->lantai->nama : 'Semua lantai';
    }
}
