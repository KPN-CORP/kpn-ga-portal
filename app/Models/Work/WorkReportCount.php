<?php

namespace App\Models\Work;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/** Realisasi berupa angka: satu baris per kategori per tanggal (halaman Input Harian). */
class WorkReportCount extends Model
{
    protected $table = 'work_report_counts';

    protected $fillable = ['category_id', 'count_date', 'qty', 'note', 'created_by', 'updated_by'];

    protected $casts = [
        'count_date' => 'date:Y-m-d',
        'qty'        => 'integer',
    ];

    public function category()
    {
        return $this->belongsTo(WorkReportCategory::class, 'category_id');
    }

    public function updater()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
