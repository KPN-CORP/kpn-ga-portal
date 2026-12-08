<?php

namespace App\Models\Memos;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/** Satu baris = template diberikan ke 1 tim ATAU 1 user. */
class MemoTemplateAssignment extends Model
{
    protected $table = 'memo_template_assignments';

    protected $fillable = ['template_id', 'team_id', 'user_id', 'assigned_by'];

    public function template()
    {
        return $this->belongsTo(MemoTemplate::class, 'template_id');
    }

    public function team()
    {
        return $this->belongsTo(MemoTeam::class, 'team_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
