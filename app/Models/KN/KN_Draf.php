<?php

namespace App\Models\KN;

use App\Models\BisnisUnit;
use App\Models\User;
use App\Support\KN\KN_Akses;
use Illuminate\Database\Eloquent\Model;

class KN_Draf extends Model
{
    /** Gambar milik draf: kolom => label. */
    public const GAMBAR = [
        'contoh_depan'    => 'Contoh jadi, depan',
        'contoh_belakang' => 'Contoh jadi, belakang',
        'kosong_depan'    => 'Desain kosong, depan',
        'kosong_belakang' => 'Desain kosong, belakang',
    ];

    protected $table = 'KN_draf';

    protected $fillable = [
        'bisnis_unit_id', 'nama', 'keterangan', 'status', 'lebar_mm', 'tinggi_mm',
        'contoh_depan', 'contoh_belakang', 'kosong_depan', 'kosong_belakang',
        'fields', 'versi', 'created_by', 'updated_by',
    ];

    protected $casts = ['fields' => 'array', 'lebar_mm' => 'float', 'tinggi_mm' => 'float', 'versi' => 'integer', 'created_by' => 'integer'];

    public function bu()
    {
        return $this->belongsTo(BisnisUnit::class, 'bisnis_unit_id', 'id_bisnis_unit');
    }

    /** Admin menghapus draf buatannya sendiri; superadmin semua draf. Hak atas BU dicek terpisah. */
    public function bolehDihapus(User $user): bool
    {
        return $this->created_by === $user->id || KN_Akses::superadmin($user);
    }

    /** Yang masih kurang sebelum draf boleh diaktifkan. */
    public function kekurangan(): array
    {
        $kurang = [];
        foreach (self::GAMBAR as $kolom => $label) {
            if (!$this->$kolom) {
                $kurang[] = 'gambar "' . $label . '"';
            }
        }
        if (!$this->fields) {
            $kurang[] = 'minimal satu field';
        }

        return $kurang;
    }

    /** Salinan yang dibekukan di pengajuan, supaya perubahan draf tidak mengubah pengajuan lama. */
    public function salinan(): array
    {
        return [
            'nama'            => $this->nama,
            'lebar'           => $this->lebar_mm,
            'tinggi'          => $this->tinggi_mm,
            'kosong_depan'    => $this->kosong_depan,
            'kosong_belakang' => $this->kosong_belakang,
            'fields'          => $this->fields ?? [],
        ];
    }
}
