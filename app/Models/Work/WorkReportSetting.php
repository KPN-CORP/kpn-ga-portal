<?php

namespace App\Models\Work;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class WorkReportSetting extends Model
{
    protected $table = 'work_report_settings';

    protected $fillable = ['key', 'value'];

    /** Teks status KPI bawaan (dipakai bila belum diubah / tabel belum dimigrasi). */
    public const STATUS_DEFAULTS = [
        'status_over'  => 'Melampaui Target',
        'status_met'   => 'Sesuai Target',
        'status_under' => 'Target Belum Tercapai',
    ];

    public static function statusLabels(): array
    {
        $labels = self::STATUS_DEFAULTS;

        if (!Schema::hasTable('work_report_settings')) {
            return $labels;
        }

        foreach (self::whereIn('key', array_keys($labels))->pluck('value', 'key') as $key => $value) {
            if (trim((string) $value) !== '') {
                $labels[$key] = $value;
            }
        }

        return $labels;
    }
}
