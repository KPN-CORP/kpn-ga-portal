<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\WithMultipleSheets;

/**
 * Export analitik BBM/EV (/drms/fuel-logs/analytics) -> 3 sheet:
 *  1. Ringkasan Kendaraan   2. Detail Pengisian   3. Info & Filter
 */
class FuelLogAnalyticsExport implements WithMultipleSheets
{
    /** @var FuelLogAnalyticsSheet[] */
    protected array $sheets;

    public function __construct(array $sheets)
    {
        $this->sheets = $sheets;
    }

    public function sheets(): array
    {
        return $this->sheets;
    }
}
