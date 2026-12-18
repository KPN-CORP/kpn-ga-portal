<?php

namespace App\Models\Drms;

use Illuminate\Database\Eloquent\Model;

/**
 * Satu baris di pengajuan reimburse. Datanya SALINAN dari sumbernya (ExpenseReport / FuelLog)
 * pada saat diajukan, supaya PDF tidak berubah walaupun sumbernya diedit belakangan.
 * UNIQUE(source_type, source_id) di DB menjamin satu sumber hanya masuk satu pengajuan.
 */
class ReimbursementItem extends Model
{
    protected $table = 'drms_reimbursement_items';

    protected $fillable = [
        'reimbursement_id', 'source_type', 'source_id', 'item_date', 'category', 'description',
        'request_id', 'vehicle_id', 'quantity', 'unit_price', 'amount', 'receipt_file',
        'status', 'reject_reason',
    ];

    protected $casts = [
        'item_date'  => 'date',
        'quantity'   => 'decimal:2',
        'unit_price' => 'decimal:2',
        'amount'     => 'decimal:2',
    ];

    public const SOURCE_EXPENSE = 'expense';
    public const SOURCE_FUEL = 'fuel';

    /** Semua kategori yang bisa muncul di pengajuan (pengeluaran + BBM/Charging dari Fuel Log). */
    public const CATEGORIES = [
        'toll'       => 'Tol',
        'parkir'     => 'Parkir',
        'cuci_mobil' => 'Cuci Mobil',
        'lainnya'    => 'Lainnya',
        'bbm'        => 'BBM',
        'charging'   => 'Charging',
    ];

    public const ITEM_STATUSES = [
        'pending'  => 'Menunggu',
        'approved' => 'Disetujui',
        'rejected' => 'Ditolak',
    ];

    public function reimbursement()
    {
        return $this->belongsTo(Reimbursement::class);
    }

    public function request()
    {
        return $this->belongsTo(DriverRequest::class, 'request_id');
    }

    public function vehicle()
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function isFuel(): bool
    {
        return $this->source_type === self::SOURCE_FUEL;
    }

    public function getCategoryLabelAttribute(): string
    {
        return self::CATEGORIES[$this->category] ?? ucfirst($this->category);
    }

    public function getUnitLabelAttribute(): string
    {
        return $this->category === 'charging' ? 'kWh' : 'L';
    }

    /**
     * Item baru dari entri pengeluaran.
     */
    public static function fromExpense(ExpenseReport $e): array
    {
        return [
            'source_type'  => self::SOURCE_EXPENSE,
            'source_id'    => $e->id,
            'item_date'    => $e->report_date->toDateString(),
            'category'     => $e->category,
            'description'  => $e->description,
            'request_id'   => $e->request_id,
            'vehicle_id'   => optional($e->request)->vehicle_id,
            'amount'       => $e->amount,
            'receipt_file' => $e->receipt_file,
        ];
    }

    /**
     * Item baru dari pengisian BBM/Charging (Fuel Log). Kategori mengikuti jenis kendaraan.
     */
    public static function fromFuelLog(FuelLog $f): array
    {
        $isEv = strcasecmp((string) optional($f->vehicle)->fuel_type, 'Listrik') === 0;
        return [
            'source_type'  => self::SOURCE_FUEL,
            'source_id'    => $f->id,
            'item_date'    => $f->filling_date->toDateString(),
            'category'     => $isEv ? 'charging' : 'bbm',
            'description'  => optional($f->vehicle)->plate_number,
            'request_id'   => null,
            'vehicle_id'   => $f->vehicle_id,
            'quantity'     => $f->fuel_liters,
            'unit_price'   => $f->fuel_price_per_liter,
            'amount'       => $f->total_cost,
            'receipt_file' => $f->receipt_file,
        ];
    }
}
