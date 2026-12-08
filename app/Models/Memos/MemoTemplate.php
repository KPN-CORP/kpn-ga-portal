<?php

namespace App\Models\Memos;

use Illuminate\Database\Eloquent\Model;
use App\Models\User;

/**
 * Template memo. Dibuat HANYA oleh superadmin (upload draf .docx atau dari form),
 * lalu dibagikan lewat memo_template_assignments (ke tim / user) atau is_global.
 * Template lama milik tim (team_id terisi) tetap terlihat oleh anggota timnya.
 */
class MemoTemplate extends Model
{
    protected $table = 'memo_templates';

    public const MAX_TOTAL = 200;

    protected $fillable = [
        'team_id', 'name', 'perihal', 'kepada', 'dari', 'instruksi',
        'bank', 'atas_nama', 'no_rek', 'sertakan_rekening', 'paragraf_pembuka', 'keterangan_label',
        'dynamic_columns_definition', 'items', 'show_items', 'signers', 'source_file', 'is_global',
        'created_by', 'updated_by',
    ];

    protected $casts = [
        'dynamic_columns_definition' => 'array',
        'items' => 'array',
        'signers' => 'array',
        'sertakan_rekening' => 'boolean',
        'is_global' => 'boolean',
        'show_items' => 'boolean',
    ];

    public function team()
    {
        return $this->belongsTo(MemoTeam::class, 'team_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function assignments()
    {
        return $this->hasMany(MemoTemplateAssignment::class, 'template_id');
    }

    public function scopeForTeam($query, $teamId)
    {
        return $query->where('team_id', $teamId);
    }

    /** Template yang boleh dipakai $user: global, diberikan ke dia/timnya, atau template lama timnya. */
    public function scopeAccessibleBy($query, User $user)
    {
        $teamId = MemoNumberSetting::resolveTeamId($user);

        return $query->where(function ($q) use ($user, $teamId) {
            $q->where('is_global', true)
                ->orWhereHas('assignments', function ($a) use ($user, $teamId) {
                    $a->where('user_id', $user->id);
                    if ($teamId) {
                        $a->orWhere('team_id', $teamId);
                    }
                });
            if ($teamId) {
                $q->orWhere('team_id', $teamId);
            }
        });
    }

    public function isAccessibleBy(User $user): bool
    {
        return $user->isMemoSuperadmin()
            || static::query()->whereKey($this->getKey())->accessibleBy($user)->exists();
    }
}
