<?php

namespace App\Models\budget_m;

use Illuminate\Database\Eloquent\Model;

/**
 * Tabel referensi HCIS (hanya dibaca, tidak pernah diubah).
 * group_company = BU, company_name = PT.
 */
class HcisPegawai extends Model
{
    protected $table = 'api_emp_hcis';
    public $timestamps = false;

    public static function daftarBu(): array
    {
        return static::query()
            ->whereNotNull('group_company')->where('group_company', '<>', '')
            ->distinct()->orderBy('group_company')->pluck('group_company')->all();
    }

    public static function daftarPt(?string $bu = null): array
    {
        return static::query()
            ->whereNotNull('company_name')->where('company_name', '<>', '')
            ->when($bu, fn ($q) => $q->where('group_company', $bu))
            ->distinct()->orderBy('company_name')->pluck('company_name')->all();
    }

    /** Cari karyawan dari nama atau NIK. */
    public static function cari(string $q, int $batas = 30)
    {
        $v = '%' . addcslashes($q, '%_\\') . '%';
        return static::query()
            ->where(fn ($x) => $x->where('fullname', 'like', $v)->orWhere('employee_id', 'like', $v))
            ->orderBy('fullname')->orderBy('employee_id')->limit($batas)
            ->get(['employee_id', 'fullname', 'office_area', 'unit']);
    }

    public static function buAda(?string $bu): bool
    {
        return static::query()->where('group_company', $bu)->exists();
    }

    public static function ptAda(?string $pt): bool
    {
        return static::query()->where('company_name', $pt)->exists();
    }
}
