<?php

namespace App\Models\Work;

use Illuminate\Database\Eloquent\Model;
use App\Models\User;

class WorkReport extends Model
{
    protected $table = 'work_reports';

    protected $fillable = [
        'category_id', 'help_tiket_id', 'photo_before', 'photo_after', 'floor', 'location',
        'report_date', 'report_date_end', 'start_time', 'end_time', 'description', 'created_by'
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

    public function isEditable()
    {
        return $this->created_at->diffInHours(now()) < 12;
    }

    public function canBeModifiedBy($user)
    {
        if (!$this->isEditable()) return false;
        if ($user->isWorkAdmin()) return true;
        return $this->created_by == $user->id;
    }
}