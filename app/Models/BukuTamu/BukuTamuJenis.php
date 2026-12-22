<?php

namespace App\Models\BukuTamu;

use Illuminate\Database\Eloquent\Model;

/**
 * Jenis kunjungan (Tamu, Interview, ...), dibuat admin.
 * Tiap jenis mengatur isian form: label, teks bantu, tampil, wajib. Nama & nomor HP selalu wajib.
 */
class BukuTamuJenis extends Model
{
    protected $table = 'tb_bukutamu_jenis';

    protected $fillable = ['nama', 'keterangan', 'isian', 'is_active', 'urutan', 'created_by'];

    protected $casts = ['isian' => 'array', 'is_active' => 'boolean', 'urutan' => 'integer'];

    /** Isian yang bisa diatur per jenis, dengan nilai bawaan. */
    public const ISIAN = [
        'instansi'     => ['label' => 'Instansi / perusahaan', 'bantu' => '', 'tampil' => true, 'wajib' => true],
        'bertemu'      => ['label' => 'Bertemu dengan', 'bantu' => 'nama karyawan / divisi', 'tampil' => true, 'wajib' => true],
        'keperluan'    => ['label' => 'Keperluan', 'bantu' => '', 'tampil' => true, 'wajib' => true],
        'jumlah_orang' => ['label' => 'Jumlah orang', 'bantu' => 'termasuk Anda', 'tampil' => true, 'wajib' => true],
    ];

    public const NAMA_ISIAN = [
        'instansi' => 'Isian 1 (asal)', 'bertemu' => 'Isian 2 (tujuan)', 'keperluan' => 'Isian 3 (keterangan)', 'jumlah_orang' => 'Jumlah orang',
    ];

    public function scopeAktif($q)
    {
        return $q->where('is_active', true)->orderBy('urutan')->orderBy('nama');
    }

    /** Pengaturan satu isian, digabung dengan nilai bawaan. */
    public function isian(string $kunci): array
    {
        $atur = array_merge(self::ISIAN[$kunci], (array) (($this->isian ?? [])[$kunci] ?? []));
        $atur['tampil'] = (bool) $atur['tampil'];
        $atur['wajib'] = $atur['tampil'] && (bool) $atur['wajib'];
        $atur['label'] = trim((string) $atur['label']) !== '' ? $atur['label'] : self::ISIAN[$kunci]['label'];

        return $atur;
    }

    /** Semua isian [kunci => pengaturan]. */
    public function semuaIsian(): array
    {
        $hasil = [];
        foreach (array_keys(self::ISIAN) as $k) {
            $hasil[$k] = $this->isian($k);
        }

        return $hasil;
    }

    public function tamu()
    {
        return $this->hasMany(BukuTamu::class, 'jenis_id');
    }
}
