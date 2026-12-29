<?php

namespace App\Models\SuppliesBu;

use App\Models\StockCtl\AreaKerja;
use App\Models\StockCtl\Permintaan as PermintaanAtk;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class Permintaan extends Model
{
    protected $table = 'supplies_bu_permintaan';
    protected $guarded = ['id'];
    protected $casts = [
        'l1_at' => 'datetime', 'admin_at' => 'datetime', 'ditolak_at' => 'datetime', 'dibatalkan_at' => 'datetime',
    ];

    public const STATUS = [
        'pending_l1'    => 'Pending L1',
        'pending_admin' => 'Pending Admin',
        'disetujui'     => 'Disetujui',
        'ditolak'       => 'Ditolak',
        'dibatalkan'    => 'Dibatalkan',
    ];

    public const WARNA = [
        'pending_l1'    => 'bg-yellow-100 text-yellow-800',
        'pending_admin' => 'bg-orange-100 text-orange-800',
        'disetujui'     => 'bg-green-100 text-green-800',
        'ditolak'       => 'bg-red-100 text-red-800',
        'dibatalkan'    => 'bg-gray-200 text-gray-700',
    ];

    /** Relasi yang dibutuhkan ringkas(). */
    public const RELASI = ['barang', 'areaKerja', 'pemohon.profil.approver', 'penyetujuL1', 'penyetujuAdmin', 'penolak'];

    public function barang()
    {
        return $this->belongsTo(Barang::class, 'id_barang')->withTrashed();
    }

    public function areaKerja()
    {
        return $this->belongsTo(AreaKerja::class, 'id_area_kerja');
    }

    public function pemohon()
    {
        return $this->belongsTo(User::class, 'id_user_pemohon');
    }

    public function penyetujuL1()
    {
        return $this->belongsTo(User::class, 'l1_by');
    }

    public function penyetujuAdmin()
    {
        return $this->belongsTo(User::class, 'admin_by');
    }

    public function penolak()
    {
        return $this->belongsTo(User::class, 'ditolak_by');
    }

    /** Contoh: SUP-PTY-26-12 */
    public function getNoTampilAttribute(): string
    {
        return 'SUP-' . (PermintaanAtk::KODE_UNIT[$this->id_bisnis_unit] ?? 'U' . $this->id_bisnis_unit)
            . '-' . $this->created_at?->format('y') . '-' . $this->id;
    }

    /** Permintaan dari bawahan langsung user ini. */
    public function scopeBawahan(Builder $query, int $idAtasan): Builder
    {
        return $query->whereIn('id_user_pemohon', fn ($q) => $q->select('id_user')
            ->from('stock_ctl_user_profil')->where('id_approver', $idAtasan));
    }

    /** Filter umum: barang, nama pemohon, area, rentang tanggal. */
    public function scopeSaring(Builder $query, Request $r): Builder
    {
        return $query
            ->when($r->filled('search'), fn ($q) => $q->whereHas('barang', fn ($b) => $b->where(fn ($w) => $w
                ->where('nama_barang', 'like', "%{$r->search}%")->orWhere('kode_barang', 'like', "%{$r->search}%"))))
            ->when($r->filled('pemohon'), fn ($q) => $q->whereHas('pemohon', fn ($u) => $u->where('name', 'like', "%{$r->pemohon}%")))
            ->when($r->filled('id_area_kerja'), fn ($q) => $q->where('id_area_kerja', $r->id_area_kerja))
            ->when($r->filled('dari'), fn ($q) => $q->whereDate('created_at', '>=', $r->dari))
            ->when($r->filled('sampai'), fn ($q) => $q->whereDate('created_at', '<=', $r->sampai));
    }

    /** Data untuk panel detail & persetujuan di halaman. */
    public function ringkas(): array
    {
        $satuan = $this->barang->satuan ?? '';
        $waktu  = fn ($t) => $t?->format('d M Y H:i');

        return [
            'id'            => $this->id,
            'no'            => $this->no_tampil,
            'tanggal'       => $waktu($this->created_at),
            'pemohon'       => $this->pemohon->name ?? '-',
            'area'          => $this->areaKerja->nama_area ?? '-',
            'barang'        => ($this->barang->nama_barang ?? '-') . ' (' . ($this->barang->kode_barang ?? '-') . ')',
            'satuan'        => $satuan,
            'jumlah'        => (float) $this->jumlah,
            'diminta'       => (float) $this->jumlah_diminta,
            'keterangan'    => $this->keterangan,
            'status'        => $this->status,
            'label'         => self::STATUS[$this->status] ?? $this->status,
            'warna'         => self::WARNA[$this->status] ?? 'bg-gray-100 text-gray-800',
            'atasan'        => $this->pemohon->profil->approver->name ?? '-',
            'l1'            => $this->l1_by ? ($this->penyetujuL1->name ?? '-') . ', ' . $waktu($this->l1_at) : null,
            'admin'         => $this->admin_by ? ($this->penyetujuAdmin->name ?? '-') . ', ' . $waktu($this->admin_at) : null,
            'catatan'       => $this->catatan_admin,
            'penolak'       => $this->ditolak_by ? ($this->penolak->name ?? '-') . ', ' . $waktu($this->ditolak_at) : null,
            'alasan_tolak'  => $this->alasan_tolak,
        ];
    }
}
