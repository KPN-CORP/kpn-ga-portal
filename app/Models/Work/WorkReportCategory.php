<?php

namespace App\Models\Work;

use Illuminate\Database\Eloquent\Model;

class WorkReportCategory extends Model
{
    protected $table = 'work_report_categories';

    protected $fillable = ['name', 'description', 'lower_is_better', 'input_angka'];

    protected $casts = ['lower_is_better' => 'boolean', 'input_angka' => 'boolean'];

    public function reports()
    {
        return $this->hasMany(WorkReport::class, 'category_id');
    }

    public function counts()
    {
        return $this->hasMany(WorkReportCount::class, 'category_id');
    }
}