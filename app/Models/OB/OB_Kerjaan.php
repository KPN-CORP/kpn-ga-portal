<?php

namespace App\Models\OB;

use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Model;

class OB_Kerjaan extends Model
{
    protected $table = 'OB_kerjaan';

    protected $fillable = ['nama', 'kategori_id', 'metode_id', 'jenis_id', 'shift', 'frekuensi', 'aktif', 'created_by'];

    protected $casts = ['aktif' => 'boolean'];

    public const SHIFT = ['pagi' => 'Pagi', 'siang' => 'Siang'];

    public const FREKUENSI = ['senin_jumat' => 'Senin–Jumat', 'harian' => 'Harian (termasuk Sabtu)', 'mingguan' => 'Mingguan (Sabtu)'];

    public function lantai()
    {
        return $this->belongsToMany(OB_Lantai::class, 'OB_kerjaan_lantai', 'kerjaan_id', 'lantai_id');
    }

    /** OB yang ditugaskan khusus. Kosong = kerjaan bersama untuk semua OB di lantainya. */
    public function petugas()
    {
        return $this->belongsToMany(User::class, 'OB_kerjaan_user', 'kerjaan_id', 'user_id');
    }

    /** Akun ber-akses OB_user, ditambah $tetap (petugas lama yang aksesnya sudah dicabut). */
    public static function daftarOb(array $tetap = []): Collection
    {
        // Dua query, bukan JOIN: collation users.username dan tb_access_menu.username berbeda
        $username = DB::table('tb_access_menu')->where('OB_user', 1)->pluck('username');

        return User::where(fn ($q) => $q->whereIn('username', $username)->orWhereIn('id', $tetap))
            ->orderBy('name')->get(['id', 'name', 'username']);
    }

    public function kategori()
    {
        return $this->belongsTo(OB_Master::class, 'kategori_id');
    }

    public function metode()
    {
        return $this->belongsTo(OB_Master::class, 'metode_id');
    }

    public function jenis()
    {
        return $this->belongsTo(OB_Master::class, 'jenis_id');
    }

    /** Kerjaan aktif pada tanggal itu. Mingguan hanya hari Sabtu, Senin–Jumat hanya hari kerja, harian selalu. */
    public function scopeBerlaku($q, CarbonInterface $tanggal)
    {
        $frekuensi = ['harian'];
        if ($tanggal->isSaturday()) {
            $frekuensi[] = 'mingguan';
        } elseif (!$tanggal->isSunday()) {
            $frekuensi[] = 'senin_jumat';
        }
        $q->where('aktif', true)->whereIn('frekuensi', $frekuensi);
    }

    public function scopeUntukShift($q, string $shift)
    {
        $q->whereIn('shift', [$shift, 'keduanya']);
    }

    /** Kerjaan bersama + kerjaan yang ditugaskan khusus ke user ini atau ke salah satu $gantikan (OB yang ia gantikan). */
    public function scopeUntukUser($q, int $userId, array $gantikan = [])
    {
        $ids = array_values(array_unique(array_map('intval', array_merge([$userId], $gantikan))));
        $in  = implode(',', array_fill(0, count($ids), '?'));
        // Tanpa baris petugas -> NULL -> 1 (bersama); ada baris -> 1 hanya bila salah satu id ada di daftar
        $q->whereRaw("COALESCE((SELECT MAX(ku.user_id IN ($in)) FROM OB_kerjaan_user ku WHERE ku.kerjaan_id = OB_kerjaan.id), 1) = 1", $ids);
    }
}
