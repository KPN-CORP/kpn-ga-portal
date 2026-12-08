<?php

namespace App\Models\Memos;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Set tanda tangan milik satu user (mis. "Dibuat / Diketahui / Disetujui").
 * Dibuat & diatur sendiri oleh user dari menu Pengaturan Memo.
 */
class MemoSignaturePreset extends Model
{
    public const MAX_PER_USER = 20;
    public const MAX_SIGNERS = 5;

    protected $table = 'memo_signature_presets';

    protected $fillable = ['user_id', 'name', 'signers', 'is_default'];

    protected $casts = [
        'signers' => 'array',
        'is_default' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Rapikan input penandatangan dari request/parser: buang baris kosong,
     * batasi jumlah & panjang. Return array murni siap disimpan sebagai JSON.
     */
    public static function sanitizeSigners($raw): array
    {
        if (is_string($raw)) {
            $raw = json_decode($raw, true);
        }
        if (!is_array($raw)) {
            return [];
        }

        $clean = [];
        foreach ($raw as $row) {
            if (!is_array($row)) {
                continue;
            }
            $label = trim((string) ($row['label'] ?? ''));
            $nama = trim((string) ($row['nama'] ?? ''));
            $jabatan = trim((string) ($row['jabatan'] ?? ''));
            if ($nama === '' && $jabatan === '') {
                continue;
            }
            $clean[] = [
                'label' => mb_substr($label, 0, 60),
                'nama' => mb_substr($nama, 0, 150),
                'jabatan' => mb_substr($jabatan, 0, 150),
            ];
            if (count($clean) >= self::MAX_SIGNERS) {
                break;
            }
        }

        return $clean;
    }
}
