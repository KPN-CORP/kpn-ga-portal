<?php

namespace App\Models\Drms;

use App\Models\BisnisUnit;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Pengajuan reimburse driver (header). Berisi banyak ReimbursementItem yang berasal dari
 * entri pengeluaran (ExpenseReport) dan/atau pengisian BBM/Charging (FuelLog).
 *
 * Alur status:
 *   submitted  -> driver mengajukan, menunggu admin
 *   approved   -> admin selesai memeriksa; minimal 1 item disetujui (item ditolak tidak dicetak)
 *   rejected   -> semua item ditolak
 *   cancelled  -> dibatalkan driver sebelum diperiksa; item dilepas & bisa diajukan ulang
 */
class Reimbursement extends Model
{
    protected $table = 'drms_reimbursements';

    protected $fillable = [
        'reimburse_no', 'driver_id', 'business_unit_id', 'period_start', 'period_end',
        'status', 'total_claimed', 'total_approved', 'notes', 'admin_notes',
        'submitted_at', 'reviewed_by', 'reviewed_at',
    ];

    protected $casts = [
        'period_start'   => 'date',
        'period_end'     => 'date',
        'total_claimed'  => 'decimal:2',
        'total_approved' => 'decimal:2',
        'submitted_at'   => 'datetime',
        'reviewed_at'    => 'datetime',
    ];

    public const STATUSES = [
        'submitted' => 'Menunggu Persetujuan',
        'approved'  => 'Disetujui',
        'rejected'  => 'Ditolak',
        'cancelled' => 'Dibatalkan',
    ];

    /** Kelas Tailwind chip status (dipakai halaman driver & admin). */
    public const STATUS_CHIP = [
        'submitted' => 'bg-amber-50 text-amber-700',
        'approved'  => 'bg-emerald-50 text-emerald-700',
        'rejected'  => 'bg-rose-50 text-rose-700',
        'cancelled' => 'bg-gray-100 text-gray-500',
    ];

    public function items()
    {
        return $this->hasMany(ReimbursementItem::class)->orderBy('item_date')->orderBy('id');
    }

    public function driver()
    {
        return $this->belongsTo(Driver::class);
    }

    public function businessUnit()
    {
        return $this->belongsTo(BisnisUnit::class, 'business_unit_id', 'id_bisnis_unit');
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst($this->status);
    }

    public function getStatusChipAttribute(): string
    {
        return self::STATUS_CHIP[$this->status] ?? 'bg-gray-100 text-gray-500';
    }

    public function isPending(): bool
    {
        return $this->status === 'submitted';
    }

    /** PDF hanya untuk pengajuan yang masih berjalan atau sudah disetujui. */
    public function canPrint(): bool
    {
        return in_array($this->status, ['submitted', 'approved'], true);
    }

    /**
     * Item yang dicetak di PDF: setelah diperiksa hanya item yang disetujui,
     * item yang ditolak langsung keluar dari PDF.
     */
    public function printableItems()
    {
        $items = $this->relationLoaded('items') ? $this->items : $this->items()->get();
        return $this->status === 'approved'
            ? $items->where('status', 'approved')->values()
            : $items->where('status', '!=', 'rejected')->values();
    }

    /**
     * Cakupan pengajuan yang boleh dilihat/diperiksa admin: BU driver (disalin saat diajukan).
     * Superadmin: semua BU.
     */
    public function scopeVisibleTo($query, $user)
    {
        if ($user->isDrmsSuperAdmin()) {
            return $query;
        }
        return $query->where('business_unit_id', optional($user->drmsProfile)->business_unit_id ?? 0);
    }

    /**
     * Nomor berikutnya: RMB-YYMM-0001, urut per bulan. Dipanggil DI DALAM transaksi;
     * lockForUpdate menahan pengajuan lain di bulan yang sama sampai transaksi selesai,
     * dan UNIQUE(reimburse_no) tetap jadi pengaman terakhir.
     */
    public static function nextNumber(): string
    {
        $prefix = 'RMB-' . now()->format('ym') . '-';
        $last = static::where('reimburse_no', 'like', $prefix . '%')
            ->lockForUpdate()
            ->orderByDesc('reimburse_no')
            ->value('reimburse_no');
        $seq = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;

        return $prefix . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }

    /** Hitung ulang total pengajuan dari item-itemnya. */
    public function recalcTotals(): void
    {
        $this->total_claimed = $this->items()->sum('amount');
        $this->total_approved = $this->status === 'approved'
            ? $this->items()->where('status', 'approved')->sum('amount')
            : null;
    }
}
