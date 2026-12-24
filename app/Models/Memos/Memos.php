<?php

namespace App\Models\Memos;

use Illuminate\Database\Eloquent\Model;
use App\Models\User;

class Memos extends Model
{
    /** Status yang masih boleh diedit (draft) / direvisi (submitted, nomor memo tetap). */
    public const EDITABLE_STATUSES = ['draft', 'submitted'];

    protected $table = 'memos';

    /** Draft (manual maupun import) dihapus otomatis bila tidak diperbarui selama sekian hari. */
    public const DRAFT_TTL_DAYS = 10;

    protected $fillable = [
        'memo_number', 'perihal', 'kepada', 'dari', 'instruksi', 'bank',
        'atas_nama', 'no_rek', 'sertakan_rekening', 'paragraf_pembuka', 'penutup',
        'penandatangan', 'jabatan', 'signers', 'total_amount', 'show_total', 'show_items',
        'tagihan_source_column',
        'status', 'business_unit', 'team_id', 'admin_id', 'show_letterhead',
        'dynamic_columns_definition', 'keterangan_label', 'created_by', 'expires_at'
    ];

    protected $casts = [
        'expires_at' => 'datetime',
        'total_amount' => 'decimal:2',
        'dynamic_columns_definition' => 'array',
        'tagihan_source_column' => 'array',
        'signers' => 'array',
        'sertakan_rekening' => 'boolean',
        'show_letterhead' => 'boolean',
        'show_total' => 'boolean',
        'show_items' => 'boolean',
    ];

    /**
     * Daftar penandatangan untuk tampilan/PDF. Memo lama (belum punya signers)
     * jatuh ke penandatangan tunggal dari kolom penandatangan & jabatan.
     */
    public function signerList(): array
    {
        if (!empty($this->signers) && is_array($this->signers)) {
            return $this->signers;
        }

        return $this->penandatangan
            ? [['label' => '', 'nama' => $this->penandatangan, 'jabatan' => (string) $this->jabatan]]
            : [];
    }

    protected static function booted()
    {
        static::creating(function ($memo) {
            $creator = User::find($memo->created_by);

            // Tentukan tim & admin acuan penomoran berdasarkan penempatan si pembuat di memo_team_members / memo_team_admins.
            $memo->team_id  = $memo->team_id  ?? MemoNumberSetting::resolveTeamId($creator);
            $memo->admin_id = $memo->admin_id ?? MemoNumberSetting::resolveAdminId($creator);

            // Draft belum dapat nomor memo. Nomor baru digenerate begitu memo berstatus 'submitted',
            // baik saat pertama kali dibuat langsung sebagai submitted, maupun saat draft di-submit belakangan.
            if ($memo->status === 'submitted' && empty($memo->memo_number)) {
                $memo->memo_number = MemoNumberSetting::generateNumberForAdmin($memo->admin_id);
            }
        });

        static::updating(function ($memo) {
            if ($memo->status === 'submitted' && empty($memo->memo_number)) {
                $memo->memo_number = MemoNumberSetting::generateNumberForAdmin($memo->admin_id);
            }
        });
    }

    // ========== RELATIONSHIPS ==========
    public function items()
    {
        return $this->hasMany(MemosItems::class, 'memo_id');
    }

    public function attachments()
    {
        return $this->hasMany(MemosAttachments::class, 'memo_id');
    }

    /**
     * Riwayat revisi (backup versi sebelumnya + log siapa/kapan berubah),
     * diurutkan dari yang paling baru.
     */
    public function revisions()
    {
        return $this->hasMany(MemoRevision::class, 'memo_id')->orderByDesc('revision_number');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function team()
    {
        return $this->belongsTo(MemoTeam::class, 'team_id');
    }

    public function numberingAdmin()
    {
        return $this->belongsTo(User::class, 'admin_id');
    }

    // ========== SCOPE ==========
    public function scopeViewable($query, User $user)
    {
        if ($user->isMemoSuperadmin()) {
            return $query;
        }

        if ($user->isMemoAdmin()) {
            // Admin bisa lihat memo miliknya sendiri + semua memo dari tim yang dia administer
            // (semua admin dalam satu tim melihat data yang sama, sesuai permintaan "admin bisa
            // liat semua tim buat").
            $teamIds = MemoTeamAdmin::where('user_id', $user->id)->pluck('team_id');

            return $query->where(function ($q) use ($user, $teamIds) {
                $q->where('created_by', $user->id)
                  ->orWhereIn('team_id', $teamIds);
            });
        }

        if ($user->isMemoUser()) {
            return $query->where('created_by', $user->id);
        }

        return $query->whereRaw('1 = 0');
    }
}
