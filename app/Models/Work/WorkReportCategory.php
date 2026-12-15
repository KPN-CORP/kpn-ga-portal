<?php

namespace App\Models\Work;

use Illuminate\Database\Eloquent\Model;

class WorkReportCategory extends Model
{
    protected $table = 'work_report_categories';

    protected $fillable = ['name', 'description', 'lower_is_better'];

    protected $casts = ['lower_is_better' => 'boolean'];

    public function reports()
    {
        return $this->hasMany(WorkReport::class, 'category_id');
    }
}