<?php

namespace App\Models\Work;

use Illuminate\Database\Eloquent\Model;
use App\Models\User;

class WorkReport extends Model
{
    protected $table = 'work_reports';

    protected $fillable = [
        'category_id', 'help_tiket_id', 'photo_before', 'photo_after', 'floor', 'location',
        'report_date', 'report_date_end', 'start_time', 'end_time', 'description', 'created_by',
        'OB_pekerjaan_id', // ID sumber bila berasal dari Laporan Sabtu (Monitoring OB)
    ];

    protected $casts = [
        'report_date' => 'date',
        'report_date_end' => 'date',
        'start_time' => 'datetime:H:i',
        'end_time' => 'datetime:H:i',
    ];

    public function category()
    {
        return $this->belongsTo(WorkReportCategory::class, 'category_id');
    }

    public function tiket()
    {
        return $this->belongsTo(\App\Models\help_m\HelpTiket::class, 'help_tiket_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function logs()
    {
        return $this->hasMany(WorkReportLog::class, 'work_report_id');
    }

    /** Tanggal selesai efektif (kalau kosong = 1 hari, sama dengan tanggal mulai). */
    public function getEffectiveEndDateAttribute()
    {
        return $this->report_date_end ?? $this->report_date;
    }

    /** Label tanggal: "5 Mei 2026" atau "5 - 8 Mei 2026" / "30 Apr 2026 - 2 Mei 2026". */
    public function getDateLabelAttribute()
    {
        $start = $this->report_date;
        $end   = $this->report_date_end;
        if (!$end || $end->isSameDay($start)) {
            return $start->isoFormat('D MMMM Y');
        }
        if ($start->format('Y-m') === $end->format('Y-m')) {
            return $start->isoFormat('D') . ' - ' . $end->isoFormat('D MMMM Y');
        }
        return $start->isoFormat('D MMMM Y') . ' - ' . $end->isoFormat('D MMMM Y');
    }

    /**
     * Label tanggal + jam.
     * 1 hari   : "3 Dec 26 (22:11 - 23:21)"
     * Lintas hari: "3 Dec 26 (22:11) - 4 Dec 26 (06:21)"
     */
    public function getTimeLabelAttribute()
    {
        $mulai   = \Carbon\Carbon::parse($this->getRawOriginal('start_time'))->format('H:i');
        $selesai = \Carbon\Carbon::parse($this->getRawOriginal('end_time'))->format('H:i');
        $tglMulai = $this->report_date->isoFormat('D MMM YY');

        if (!$this->is_multi_day) {
            return $tglMulai . ' (' . $mulai . ' - ' . $selesai . ')';
        }
        return $tglMulai . ' (' . $mulai . ') - '
             . $this->report_date_end->isoFormat('D MMM YY') . ' (' . $selesai . ')';
    }

    /** True jika pekerjaan lintas hari (tanggal selesai berbeda dari tanggal mulai). */
    public function getIsMultiDayAttribute()
    {
        $end = $this->report_date_end;
        return $end && !$end->isSameDay($this->report_date);
    }

    public function isEditable()
    {
        return $this->created_at->diffInHours(now()) < 12;
    }

    public function canBeModifiedBy($user)
    {
        // Berasal dari Monitoring OB: hanya diubah / dihapus dari Laporan Sabtu
        if ($this->OB_pekerjaan_id) return false;
        if (!$this->isEditable()) return false;
        if ($user->isWorkAdmin()) return true;
        return $this->created_by == $user->id;
    }
}