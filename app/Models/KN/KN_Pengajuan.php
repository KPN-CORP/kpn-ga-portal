<?php

namespace App\Models\KN;

use App\Models\BisnisUnit;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class KN_Pengajuan extends Model
{
    /** status => [label, kelas chip] */
    public const STATUS = [
        'menunggu_l1'    => ['Menunggu atasan', 'w'],
        'menunggu_admin' => ['Menunggu admin', 'dikirim'],
        'revisi'         => ['Perlu revisi', 'w'],
        'ditolak'        => ['Ditolak', 'kadaluarsa'],
        'disetujui'      => ['Disetujui', ''],
        'dicetak'        => ['Dicetak', 'diserahkan'],
        'siap'           => ['Siap diambil', 'dikirim'],
        'selesai'        => ['Selesai', ''],
        'batal'          => ['Dibatalkan', 'kn-abu'],
    ];

    protected $table = 'KN_pengajuan';

    protected $fillable = [
        'user_id', 'bisnis_unit_id', 'draf_id', 'desain', 'isi', 'jumlah', 'catatan', 'status',
        'approver_id', 'alasan', 'lokasi_ambil', 'status_at', 'email_status',
    ];

    protected $casts = ['desain' => 'array', 'isi' => 'array', 'jumlah' => 'integer', 'status_at' => 'datetime'];

    public function pemohon()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approver_id');
    }

    public function bu()
    {
        return $this->belongsTo(BisnisUnit::class, 'bisnis_unit_id', 'id_bisnis_unit');
    }

    public function riwayat()
    {
        return $this->hasMany(KN_Riwayat::class, 'pengajuan_id')->orderBy('id');
    }

    public function nomor(): string
    {
        return 'KN-' . str_pad((string) $this->id, 5, '0', STR_PAD_LEFT);
    }
}
