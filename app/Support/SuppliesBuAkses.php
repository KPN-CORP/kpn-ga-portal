<?php

namespace App\Support;

use App\Models\AccessMenu;
use App\Models\StockCtl\UserProfil;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Hak akses E-Supplies Bisnis Unit (terpisah dari supplies_user / supplies_admin milik E-Supplies GA).
 *
 *  pusat      : tb_access_menu.supplies_bu_pusat, melihat semua unit dan menunjuk superadmin unit
 *  unitSuper  : supplies_bu_superadmin, mengelola barang, admin area, dan semua area di unitnya
 *  areaAdmin  : supplies_bu_admin_area, memproses permintaan dan stok di area yang ditugaskan
 *  atasan     : otomatis dari stock_ctl_user_profil.id_approver
 *  pemohon    : tb_access_menu.supplies_bu_user
 */
class SuppliesBuAkses
{
    private static array $memo = [];

    public bool $pusat = false;
    public bool $pemohon = false;
    public bool $atasan = false;
    /** @var int[] bisnis unit yang dipegang sebagai superadmin */
    public array $unitSuper = [];
    /** @var int[] semua area yang boleh diproses (admin area + seluruh area di unitSuper) */
    public array $areaKelola = [];
    /** @var int[] bisnis unit dari areaKelola */
    public array $unitKelola = [];

    /** Tabel & kolomnya sudah dibuat? Selama belum, modul ini tidak terlihat sama sekali. */
    public static function siap(): bool
    {
        static $siap = null;

        return $siap ??= Schema::hasTable('supplies_bu_admin_area') && Schema::hasColumn('tb_access_menu', 'supplies_bu_pusat');
    }

    public static function untuk(User $user): self
    {
        return self::$memo[$user->id] ??= new self($user);
    }

    public static function lupakan(): void
    {
        self::$memo = [];
    }

    private function __construct(User $user)
    {
        if (! self::siap()) {
            return;
        }

        $menu = AccessMenu::where('username', $user->username)->first();
        $this->pusat     = (bool) ($menu->supplies_bu_pusat ?? false);
        $this->pemohon   = (bool) ($menu->supplies_bu_user ?? false);
        $this->unitSuper = DB::table('supplies_bu_superadmin')->where('id_user', $user->id)
            ->pluck('id_bisnis_unit')->map(fn ($v) => (int) $v)->all();

        $ditugaskan = DB::table('supplies_bu_admin_area')->where('id_user', $user->id)->pluck('id_area_kerja');
        $area = DB::table('stock_ctl_area_kerja')
            ->where(fn ($q) => $q->whereIn('id_area_kerja', $ditugaskan)->orWhereIn('id_bisnis_unit', $this->unitSuper))
            ->get(['id_area_kerja', 'id_bisnis_unit']);
        $this->areaKelola = $area->pluck('id_area_kerja')->map(fn ($v) => (int) $v)->all();
        $this->unitKelola = $area->pluck('id_bisnis_unit')->map(fn ($v) => (int) $v)
            ->merge($this->unitSuper)->unique()->values()->all();

        // Dianggap atasan hanya bila bawahannya memang memakai modul ini
        $this->atasan = DB::table('supplies_bu_permintaan as p')
            ->join('stock_ctl_user_profil as f', 'f.id_user', '=', 'p.id_user_pemohon')
            ->where('f.id_approver', $user->id)->exists();
    }

    public function pengelola(): bool
    {
        return $this->pusat || $this->unitKelola !== [];
    }

    public function ada(): bool
    {
        return $this->pemohon || $this->atasan || $this->pengelola();
    }

    /** Boleh memproses (bukan sekadar melihat) data di area ini? */
    public function kelolaArea($idArea): bool
    {
        return in_array((int) $idArea, $this->areaKelola, true);
    }

    public function kelolaUnit($idUnit): bool
    {
        return in_array((int) $idUnit, $this->unitSuper, true);
    }

    /** Batasi query ke area yang boleh dilihat. Superadmin GA melihat semuanya. */
    public function batasiArea($query, string $kolom = 'id_area_kerja')
    {
        return $this->pusat ? $query : $query->whereIn($kolom, $this->areaKelola);
    }

    public function batasiUnit($query, string $kolom = 'id_bisnis_unit')
    {
        return $this->pusat ? $query : $query->whereIn($kolom, $this->unitKelola);
    }

    /** Nama untuk ditampilkan, mis. "E-Supplies Property". */
    public static function judul(User $user): string
    {
        $a    = self::untuk($user);
        $unit = $a->unitKelola ?: array_filter([UserProfil::where('id_user', $user->id)->value('id_bisnis_unit')]);
        if ($a->pusat || count($unit) !== 1) {
            return 'E-Supplies Bisnis Unit';
        }

        return 'E-Supplies ' . DB::table('tb_bisnis_unit')->where('id_bisnis_unit', reset($unit))->value('nama_bisnis_unit');
    }

    /** User yang memproses permintaan di sebuah area: admin areanya, atau superadmin unit bila belum ada admin. */
    public static function pemroses(int $idArea, int $idUnit)
    {
        $id = DB::table('supplies_bu_admin_area')->where('id_area_kerja', $idArea)->pluck('id_user');
        if ($id->isEmpty()) {
            $id = DB::table('supplies_bu_superadmin')->where('id_bisnis_unit', $idUnit)->pluck('id_user');
        }

        return User::whereIn('id', $id)->get();
    }
}
