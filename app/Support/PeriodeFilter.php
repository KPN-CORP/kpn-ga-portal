<?php

namespace App\Support;

use Carbon\Carbon;
use Illuminate\Http\Request;

/**
 * Filter periode Tahun -> Bulan, dipakai bersama oleh:
 *  - /drms/admin/monitoring-logs
 *  - /drms/fuel-logs
 *  - /drms/fuel-logs/analytics
 *  - /drms/vouchers (tanggal expired, boleh tahun depan)
 *
 * Parameter URL:  ?year=2026&month=12  |  ?year=2026 (month=all => 1 tahun penuh)  |  ?year=all (semua data)
 * Link lama tetap jalan: ?month=all (semua data) dan ?month=2026-12 (format lama Y-m).
 */
class PeriodeFilter
{
    /**
     * @param  bool  $defaultMonth  true  = default tahun + bulan sekarang (daftar log)
     *                              false = default tahun sekarang, semua bulan (analitik)
     * @param  int   $yearsAhead    berapa tahun ke depan yang boleh dipilih (0 = sampai tahun ini)
     * @return array{0:?int,1:?int}  [tahun|null = semua tahun, bulan|null = semua bulan]
     */
    public static function resolve(Request $request, bool $defaultMonth = true, int $yearsAhead = 0): array
    {
        $yearIn  = $request->query('year');
        $monthIn = $request->query('month');

        // Format lama: month=YYYY-MM tanpa year
        if ($yearIn === null && is_string($monthIn) && preg_match('/^(\d{4})-(\d{2})$/', $monthIn, $m)) {
            $yearIn  = $m[1];
            $monthIn = (string) (int) $m[2];
        }

        // Link lama month=all tanpa year = semua data (tanpa filter periode)
        if ($yearIn === null && $monthIn === 'all') {
            return [null, null];
        }

        // Belum ada filter sama sekali -> default
        if ($yearIn === null) {
            return [now()->year, $defaultMonth ? now()->month : null];
        }

        if ($yearIn === 'all') {
            return [null, null];
        }

        $year = (int) $yearIn;
        if ($year < 2000 || $year > now()->year + $yearsAhead) {
            $year = now()->year;
        }

        $month = ctype_digit((string) $monthIn) ? (int) $monthIn : null;
        if ($month !== null && ($month < 1 || $month > 12)) {
            $month = null;
        }

        return [$year, $month];
    }

    /** Terapkan ke query pada kolom tanggal/datetime $column. */
    public static function apply($query, string $column, ?int $year, ?int $month)
    {
        if ($year === null) {
            return $query;
        }

        return $query
            ->whereYear($column, $year)
            ->when($month, fn ($q) => $q->whereMonth($column, $month));
    }

    /** Rentang tanggal [dari, sampai] (Y-m-d), null kalau semua periode. */
    public static function range(?int $year, ?int $month): array
    {
        if ($year === null) {
            return [null, null];
        }

        $start = Carbon::create($year, $month ?: 1, 1)->startOfDay();
        $end   = $month ? $start->copy()->endOfMonth() : $start->copy()->endOfYear();

        return [$start->format('Y-m-d'), $end->format('Y-m-d')];
    }
}
