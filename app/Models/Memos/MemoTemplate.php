<?php

namespace App\Models\Memos;

use Illuminate\Database\Eloquent\Model;
use App\Models\User;

/**
 * Template memo.
 *  - Ganti nama & timpa isi boleh dilakukan siapa pun yang menerima template (canBeEditedBy);
 *    menghapus template bersama tetap hanya superadmin (canBeDeletedBy).
 *  - Template bersama: dibuat superadmin (upload draf .docx atau dari form), lalu dibagikan
 *    lewat memo_template_assignments (ke tim / user) atau is_global. Template lama milik tim
 *    (team_id terisi) tetap terlihat oleh anggota timnya.
 *  - Template pribadi: belum dibagikan ke siapapun (tanpa tim, tidak global, tanpa assignment).
 *    Hanya pembuatnya yang melihat dan boleh mengubah/menghapus. Begitu superadmin
 *    membagikannya, template menjadi template bersama dan hanya superadmin yang boleh mengubah.
 */
class MemoTemplate extends Model
{
    protected $table = 'memo_templates';

    /** Batas template bersama (yang dikelola superadmin). */
    public const MAX_TOTAL = 200;

    /** Batas template pribadi per user. */
    public const MAX_PER_USER = 20;

    protected $fillable = [
        'team_id', 'name', 'perihal', 'kepada', 'dari', 'instruksi',
        'bank', 'atas_nama', 'no_rek', 'sertakan_rekening', 'paragraf_pembuka', 'penutup', 'keterangan_label',
        'dynamic_columns_definition', 'items', 'show_items', 'show_total', 'signers', 'source_file', 'is_global',
        'created_by', 'updated_by',
    ];

    protected $casts = [
        'dynamic_columns_definition' => 'array',
        'items' => 'array',
        'signers' => 'array',
        'sertakan_rekening' => 'boolean',
        'is_global' => 'boolean',
        'show_items' => 'boolean',
        'show_total' => 'boolean',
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

    /** Template yang boleh dipakai $user: global, diberikan ke dia/timnya, template lama timnya, atau template pribadinya. */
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
                })
                // template pribadi buatannya sendiri
                ->orWhere(fn ($own) => $own->where('created_by', $user->id)->personal());
            if ($teamId) {
                $q->orWhere('team_id', $teamId);
            }
        });
    }

    /** Template di dropdown form memo: superadmin melihat semua yang dikelola superadmin + miliknya. */
    public function scopeUsableBy($query, User $user)
    {
        return $user->isMemoSuperadmin()
            ? $query->where(fn ($q) => $q->adminPool()->orWhere('created_by', $user->id))
            : $query->accessibleBy($user);
    }

    public function isAccessibleBy(User $user): bool
    {
        return $user->isMemoSuperadmin()
            || static::query()->whereKey($this->getKey())->accessibleBy($user)->exists();
    }

    /** Belum dibagikan ke siapapun. */
    public function scopePersonal($query)
    {
        return $query->whereNull('team_id')->where('is_global', false)->whereDoesntHave('assignments');
    }

    /** Sudah dibagikan (tim / global / assignment). */
    public function scopeShared($query)
    {
        return $query->where(function ($q) {
            $q->whereNotNull('team_id')->orWhere('is_global', true)->orWhereHas('assignments');
        });
    }

    /**
     * Template yang dikelola superadmin: sudah dibagikan, atau dibuat superadmin.
     * Template pribadi user biasa tidak termasuk (dan tidak ikut batas MAX_TOTAL).
     */
    public function scopeAdminPool($query)
    {
        $superIds = static::memoSuperadminIds();

        return $query->where(function ($q) use ($superIds) {
            $q->shared()->orWhereIn('created_by', $superIds);
        });
    }

    /**
     * ID user superadmin e-Memo. Dua query terpisah, bukan JOIN/whereHas: collation
     * users.username dan tb_access_menu.username berbeda sehingga JOIN-nya ditolak MySQL.
     *
     * @return array<int>
     */
    public static function memoSuperadminIds(): array
    {
        $usernames = \Illuminate\Support\Facades\DB::table('tb_access_menu')
            ->where('memo_superadmin', 1)->whereNotNull('username')->pluck('username')->all();

        return $usernames ? User::whereIn('username', $usernames)->pluck('id')->all() : [];
    }

    public function isPersonalOf(User $user): bool
    {
        return (int) $this->created_by === (int) $user->id
            && static::query()->whereKey($this->getKey())->personal()->exists();
    }

    /** Ganti nama & timpa isi: superadmin, pemilik template pribadi, atau user yang menerima template ini. */
    public function canBeEditedBy(User $user): bool
    {
        return $user->isMemoSuperadmin() || $this->isPersonalOf($user) || $this->isAccessibleBy($user);
    }

    /** Hapus: hanya superadmin atau pemilik template pribadi (template bersama tidak boleh dihapus user biasa). */
    public function canBeDeletedBy(User $user): bool
    {
        return $user->isMemoSuperadmin() || $this->isPersonalOf($user);
    }
}
