<?php

namespace App\Models\Drms;

use Illuminate\Database\Eloquent\Model;

/**
 * Satu entri pengeluaran driver (tol, parkir, cuci mobil, lainnya), boleh dengan atau tanpa
 * perjalanan. Entri yang belum diklaim bisa diedit/dihapus driver; begitu masuk pengajuan
 * reimburse (ReimbursementItem), entri terkunci.
 *
 * BBM/Charging TIDAK diinput di sini lagi: diambil langsung dari Fuel Log saat mengajukan
 * reimburse, supaya tidak input dua kali. Kategori 'bbm' tetap ada untuk data lama.
 */
class ExpenseReport extends Model
{
    protected $table = 'drms_expense_reports';

    protected $fillable = [
        'driver_id',
        'request_id',
        'report_date',
        'category',
        'description',
        'amount',
        'receipt_file',
    ];

    protected $casts = [
        'report_date' => 'date',
        'amount'      => 'decimal:2',
    ];

    /** Semua kategori (termasuk 'bbm' untuk data lama sebelum BBM diambil dari Fuel Log). */
    public const CATEGORIES = [
        'toll'       => 'Tol',
        'parkir'     => 'Parkir',
        'cuci_mobil' => 'Cuci Mobil',
        'lainnya'    => 'Lainnya',
        'bbm'        => 'BBM (input manual lama)',
    ];

    /** Kategori yang bisa dipilih driver saat mencatat pengeluaran baru. */
    public const INPUT_CATEGORIES = [
        'toll'       => ['label' => 'Tol',        'icon' => 'fa-road'],
        'parkir'     => ['label' => 'Parkir',     'icon' => 'fa-square-parking'],
        'cuci_mobil' => ['label' => 'Cuci Mobil', 'icon' => 'fa-soap'],
        'lainnya'    => ['label' => 'Lainnya',    'icon' => 'fa-box'],
    ];

    public function driver()
    {
        return $this->belongsTo(Driver::class);
    }

    public function request()
    {
        return $this->belongsTo(DriverRequest::class, 'request_id');
    }

    /** Baris pengajuan reimburse yang memuat entri ini (null = belum diklaim). */
    public function claimItem()
    {
        return $this->hasOne(ReimbursementItem::class, 'source_id')
            ->where('source_type', ReimbursementItem::SOURCE_EXPENSE);
    }

    public function scopeUnclaimed($query)
    {
        return $query->whereDoesntHave('claimItem');
    }

    public function getCategoryLabelAttribute(): string
    {
        return self::CATEGORIES[$this->category] ?? ucfirst($this->category);
    }

    public function getCategoryIconAttribute(): string
    {
        return self::INPUT_CATEGORIES[$this->category]['icon'] ?? 'fa-gas-pump';
    }

    /** Data sebelum fitur Reimburse berlaku (config drms.reimburse_since): hanya bisa dilihat. */
    public function getIsLegacyAttribute(): bool
    {
        $since = \App\Services\Drms\ReimbursementService::claimableSince();
        return $since !== null && $this->report_date && $this->report_date->lt(\Carbon\Carbon::parse($since));
    }

    /** Bisa diedit/dihapus selama bukan data lama dan belum masuk pengajuan reimburse. */
    public function getIsEditableAttribute(): bool
    {
        if ($this->is_legacy) {
            return false;
        }
        $item = $this->relationLoaded('claimItem') ? $this->claimItem : $this->claimItem()->first();
        return $item === null;
    }
}
