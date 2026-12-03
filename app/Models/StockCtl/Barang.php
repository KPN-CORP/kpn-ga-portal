<?php
namespace App\Models\StockCtl;

use App\Models\BisnisUnit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class Barang extends Model
{
    use SoftDeletes; // hapus barang = isi deleted_at, history tetap utuh

    protected $table = 'stock_ctl_barang';
    protected $primaryKey = 'id_barang';
    public $timestamps = false;

    protected $fillable = [
        'kode_barang',
        'nama_barang',
        'satuan',
        'harga',
        'deskripsi',
        'gambar',
        'is_msl_only',
        'id_bisnis_unit',
    ];

    // gambar_url ikut ke JSON (dipakai modal edit dan form permintaan)
    protected $appends = ['gambar_url'];

    /** URL foto barang, atau null bila belum ada foto (tampilan memakai placeholder). */
    public function getGambarUrlAttribute(): ?string
    {
        return $this->gambar ? asset('storage/' . $this->gambar) : null;
    }

    /**
     * Hapus file foto dari disk bila sudah tidak dipakai barang mana pun
     * (barang salinan antar Bisnis Unit memakai file yang sama).
     */
    public static function bersihkanFileGambar(?string $path): void
    {
        if (!$path) {
            return;
        }
        if (!static::withTrashed()->where('gambar', $path)->exists()) {
            Storage::disk('public')->delete($path);
        }
    }

    // RELASI KE STOK (WAJIB ADA)
    public function stok()
    {
        return $this->hasMany(Stok::class, 'id_barang');
    }

    public function transaksi()
    {
        return $this->hasMany(Transaksi::class, 'id_barang');
    }

    public function bisnisUnit()
    {
        return $this->belongsTo(BisnisUnit::class, 'id_bisnis_unit', 'id_bisnis_unit');
    }

    /**
     * Batasi barang sesuai akses: superadmin melihat semua BU,
     * admin hanya barang milik Bisnis Unit-nya.
     */
    public function scopeUntukAkses($query, $access)
    {
        if (!empty($access['is_super'])) {
            return $query;
        }
        return $query->where($this->getTable() . '.id_bisnis_unit', (int) ($access['id_bisnis_unit'] ?? 0));
    }

    /**
     * Daftar barang untuk dropdown/datalist form admin.
     * Superadmin melihat semua BU, jadi nama diberi label BU supaya tidak tertukar.
     */
    public static function untukDropdown($access)
    {
        $list = static::with('bisnisUnit')->untukAkses($access)->orderBy('nama_barang')->get();
        if (!empty($access['is_super'])) {
            foreach ($list as $b) {
                $b->nama_barang = $b->nama_barang . ' [' . ($b->bisnisUnit->nama_bisnis_unit ?? 'tanpa BU') . ']';
            }
        }
        return $list;
    }

    /** Aturan validasi: id_barang harus ada dan belum dihapus. */
    public static function aturanAda()
    {
        return Rule::exists('stock_ctl_barang', 'id_barang')->whereNull('deleted_at');
    }

    /** Barang aktif dan milik BU yang sama dengan BU area kerja? */
    public static function sesuaiArea($idBarang, $idArea): bool
    {
        $barang = static::find($idBarang);   // otomatis tanpa barang yang sudah dihapus
        $area   = AreaKerja::find($idArea);

        return $barang && $area
            && $barang->id_bisnis_unit !== null
            && (int) $barang->id_bisnis_unit === (int) $area->id_bisnis_unit;
    }

    /**
     * Padanan barang ini di BU lain (kode barang yang sama).
     * $buat = true: dibuatkan otomatis bila belum ada (dipakai transfer Antar Unit).
     */
    public function salinanDiBu($idBu, bool $buat = false)
    {
        $ada = static::where('kode_barang', $this->kode_barang)
            ->where('id_bisnis_unit', $idBu)
            ->first();

        if ($ada || !$buat) {
            return $ada;
        }

        return static::create([
            'kode_barang'    => $this->kode_barang,
            'nama_barang'    => $this->nama_barang,
            'satuan'         => $this->satuan,
            'harga'          => $this->harga,
            'deskripsi'      => $this->deskripsi,
            'gambar'         => $this->gambar,
            'is_msl_only'    => $this->is_msl_only,
            'id_bisnis_unit' => $idBu,
        ]);
    }

    /** Masih ada stok > 0 di area mana pun? */
    public function masihAdaStok(): bool
    {
        return DB::table('stock_ctl_stok')->where('id_barang', $this->getKey())->where('jumlah', '>', 0)->exists();
    }

    /** Permintaan yang masih berjalan (menunggu L1 / admin) untuk barang ini? */
    public function adaPermintaanBerjalan(): bool
    {
        return DB::table('stock_ctl_permintaan')
            ->where('id_barang', $this->getKey())
            ->whereIn('status', ['pending_l1', 'pending_admin'])
            ->exists();
    }

    /** Pernah dipakai di permintaan/transaksi/opname/substitusi/antar-unit? (stok kosong tidak dihitung) */
    public function punyaRiwayat(): bool
    {
        $id = $this->getKey();
        $cek = [
            ['stock_ctl_permintaan', 'id_barang'],
            ['stock_ctl_transaksi', 'id_barang'],
            ['stock_ctl_detail_opname', 'id_barang'],
            ['stock_ctl_substitusi', 'id_barang_asli'],
            ['stock_ctl_substitusi', 'id_barang_pengganti'],
            ['stock_ctl_antar_unit_requests', 'id_barang'],
        ];
        foreach ($cek as [$tabel, $kolom]) {
            if (Schema::hasTable($tabel) && DB::table($tabel)->where($kolom, $id)->exists()) {
                return true;
            }
        }
        return false;
    }
}
