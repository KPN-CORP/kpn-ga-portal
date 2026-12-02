<?php

namespace App\Models\Work;

use Illuminate\Database\Eloquent\Model;

class WorkReportTarget extends Model
{
    protected $table = 'work_report_targets';

    protected $fillable = ['category_id', 'year', 'target', 'updated_by'];

    protected $casts = [
        'year'   => 'integer',
        'target' => 'integer',
    ];

    public function category()
    {
        return $this->belongsTo(WorkReportCategory::class, 'category_id');
    }
}
