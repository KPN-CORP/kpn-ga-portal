<?php

namespace App\Services\Drms;

use App\Models\Drms\Driver;
use App\Models\Drms\ExpenseReport;
use App\Models\Drms\FuelLog;
use App\Models\Drms\Reimbursement;
use App\Models\Drms\ReimbursementItem;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Logika pengajuan reimburse driver, dipakai controller driver & admin.
 */
class ReimbursementService
{
    /**
     * Tanggal paling awal item boleh diklaim (DRMS_REIMBURSE_SINCE di .env, format Y-m-d).
     * Dipakai supaya pengeluaran/BBM lama yang sudah dibayar di luar sistem tidak ikut terklaim.
     */
    public static function claimableSince(): ?string
    {
        $since = config('drms.reimburse_since');
        return $since && preg_match('/^\d{4}-\d{2}-\d{2}$/', $since) ? $since : null;
    }

    /** Pengeluaran milik driver yang belum diklaim. */
    public function claimableExpenses(Driver $driver, ?string $from = null, ?string $to = null): Collection
    {
        return ExpenseReport::with('request')
            ->where('driver_id', $driver->id)
            ->unclaimed()
            ->when(self::claimableSince(), fn ($q, $s) => $q->whereDate('report_date', '>=', $s))
            ->when($from, fn ($q) => $q->whereDate('report_date', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('report_date', '<=', $to))
            ->orderBy('report_date')->orderBy('id')
            ->get();
    }

    /**
     * Pengisian BBM/Charging milik driver yang sudah final (bukan draft), punya nominal,
     * dan belum diklaim.
     */
    public function claimableFuelLogs(Driver $driver, ?string $from = null, ?string $to = null): Collection
    {
        return FuelLog::with('vehicle')
            ->where('driver_id', $driver->id)
            ->submitted()
            ->where('total_cost', '>', 0)
            ->whereNotExists(function ($q) {
                $q->select(DB::raw(1))
                  ->from('drms_reimbursement_items as ri')
                  ->whereColumn('ri.source_id', 'drms_fuel_logs.id')
                  ->where('ri.source_type', ReimbursementItem::SOURCE_FUEL);
            })
            ->when(self::claimableSince(), fn ($q, $s) => $q->whereDate('filling_date', '>=', $s))
            ->when($from, fn ($q) => $q->whereDate('filling_date', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('filling_date', '<=', $to))
            ->orderBy('filling_date')->orderBy('id')
            ->get();
    }

    /** Ringkasan item belum diklaim (badge sidebar / kartu di halaman). */
    public function unclaimedSummary(Driver $driver): array
    {
        $expenses = $this->claimableExpenses($driver);
        $fuels = $this->claimableFuelLogs($driver);

        return [
            'count' => $expenses->count() + $fuels->count(),
            'total' => (float) $expenses->sum('amount') + (float) $fuels->sum('total_cost'),
        ];
    }

    /**
     * Buat pengajuan dari item yang dicentang driver. Semua pengecekan diulang di server:
     * item harus milik driver, belum diklaim, dan memenuhi syarat. Kalau ada item yang
     * keburu diklaim pengajuan lain (dobel klik / dua tab), UNIQUE di DB menolak dan
     * seluruh pengajuan dibatalkan.
     */
    public function submit(Driver $driver, array $expenseIds, array $fuelIds, ?string $notes): Reimbursement
    {
        $expenseIds = array_values(array_unique(array_map('intval', $expenseIds)));
        $fuelIds = array_values(array_unique(array_map('intval', $fuelIds)));

        $expenses = $this->claimableExpenses($driver)->whereIn('id', $expenseIds);
        $fuels = $this->claimableFuelLogs($driver)->whereIn('id', $fuelIds);

        if ($expenses->count() !== count($expenseIds) || $fuels->count() !== count($fuelIds)) {
            throw ValidationException::withMessages([
                'items' => 'Sebagian item sudah diajukan atau tidak valid. Muat ulang halaman lalu pilih lagi.',
            ]);
        }
        if ($expenses->isEmpty() && $fuels->isEmpty()) {
            throw ValidationException::withMessages(['items' => 'Pilih minimal satu item untuk diajukan.']);
        }

        $rows = $expenses->map(fn ($e) => ReimbursementItem::fromExpense($e))
            ->concat($fuels->map(fn ($f) => ReimbursementItem::fromFuelLog($f)))
            ->sortBy('item_date')->values();

        try {
            return DB::transaction(function () use ($driver, $rows, $notes) {
                $reimb = Reimbursement::create([
                    'reimburse_no'     => Reimbursement::nextNumber(),
                    'driver_id'        => $driver->id,
                    'business_unit_id' => $driver->business_unit_id,
                    'period_start'     => $rows->min('item_date'),
                    'period_end'       => $rows->max('item_date'),
                    'status'           => 'submitted',
                    'total_claimed'    => $rows->sum(fn ($r) => (float) $r['amount']),
                    'notes'            => $notes ?: null,
                    'submitted_at'     => now(),
                ]);
                $reimb->items()->createMany($rows->all());

                return $reimb;
            });
        } catch (QueryException $e) {
            if (($e->errorInfo[0] ?? null) === '23000') {
                throw ValidationException::withMessages([
                    'items' => 'Sebagian item baru saja diajukan di pengajuan lain. Muat ulang halaman lalu coba lagi.',
                ]);
            }
            throw $e;
        }
    }

    /**
     * Driver membatalkan pengajuan yang belum diperiksa: item dihapus dari pengajuan
     * sehingga kembali berstatus "belum diklaim" dan bisa diajukan ulang.
     */
    public function cancel(Reimbursement $reimb): void
    {
        DB::transaction(function () use ($reimb) {
            $locked = Reimbursement::whereKey($reimb->id)->lockForUpdate()->first();
            if (!$locked || !$locked->isPending()) {
                throw ValidationException::withMessages(['status' => 'Pengajuan ini sudah diperiksa admin dan tidak bisa dibatalkan.']);
            }
            $locked->items()->delete();
            $locked->update(['status' => 'cancelled']);
        });
    }

    /**
     * Keputusan admin per item. $decisions = [itemId => ['status' => approved|rejected, 'reason' => ...]].
     * Semua item wajib diputuskan. Item ditolak tetap tercatat (tidak bisa diklaim ulang) tapi
     * tidak dicetak di PDF. Semua ditolak -> pengajuan 'rejected', selain itu 'approved'.
     */
    public function review(Reimbursement $reimb, array $decisions, ?string $adminNotes, int $reviewerId): Reimbursement
    {
        return DB::transaction(function () use ($reimb, $decisions, $adminNotes, $reviewerId) {
            $locked = Reimbursement::whereKey($reimb->id)->lockForUpdate()->first();
            if (!$locked || !$locked->isPending()) {
                throw ValidationException::withMessages(['status' => 'Pengajuan ini sudah diperiksa atau dibatalkan.']);
            }

            $items = $locked->items()->get();
            foreach ($items as $item) {
                $d = $decisions[$item->id] ?? null;
                $status = $d['status'] ?? null;
                if (!in_array($status, ['approved', 'rejected'], true)) {
                    throw ValidationException::withMessages(['decisions' => 'Semua item harus diputuskan: Setujui atau Tolak.']);
                }
                $reason = trim((string) ($d['reason'] ?? ''));
                if ($status === 'rejected' && $reason === '') {
                    throw ValidationException::withMessages(['decisions' => 'Alasan wajib diisi untuk item yang ditolak.']);
                }
                $item->update([
                    'status'        => $status,
                    'reject_reason' => $status === 'rejected' ? mb_substr($reason, 0, 255) : null,
                ]);
            }

            $anyApproved = $items->contains(fn ($i) => $i->status === 'approved');
            $locked->status = $anyApproved ? 'approved' : 'rejected';
            $locked->admin_notes = $adminNotes ?: null;
            $locked->reviewed_by = $reviewerId;
            $locked->reviewed_at = now();
            $locked->recalcTotals();
            $locked->save();

            return $locked;
        });
    }
}
