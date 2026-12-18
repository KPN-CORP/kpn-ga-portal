<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class GaFile extends Model
{
    protected $table = 'ga_files';

    protected $guarded = [];

    protected $casts = [
        'local_exists'       => 'boolean',
        'cloud_exists'       => 'boolean',
        'local_verified_at'  => 'datetime',
        'local_rechecked_at' => 'datetime',
        'local_problem_at'   => 'datetime',
        'cloud_uploaded_at'  => 'datetime',
        'cloud_delete_after' => 'datetime',
        'last_viewed_at'     => 'datetime',
    ];

    public static function lookup(string $disk, string $path): ?self
    {
        return static::where('disk', $disk)->where('path_hash', sha1($path))->first();
    }

    /**
     * Local dianggap aman hanya jika sudah terverifikasi untuk versi (hash) yang sekarang.
     */
    public function isLocalVerified(): bool
    {
        return $this->local_exists
            && $this->local_verified_at !== null
            && $this->local_sha256
            && $this->local_problem_at === null
            && hash_equals((string) $this->sha256, (string) $this->local_sha256);
    }

    /**
     * Syarat penghapusan Cloud: Local terverifikasi DAN agent meng-hash ulang file itu
     * dalam verify_max_age_hours terakhir. Mencegah penghapusan berdasarkan verifikasi basi
     * (mis. file Local sudah hilang / Local di-restore ke titik lama).
     */
    public function isLocalFresh(): bool
    {
        if (! $this->isLocalVerified() || $this->local_rechecked_at === null) {
            return false;
        }

        return $this->local_rechecked_at->gt(now()->subHours((int) config('gafiles.verify_max_age_hours', 48)));
    }

    /** Path relatif terhadap storage/app, mis. 'public/mailing-foto/x.jpg'. Disk 'local' = storage/app/private. */
    public function appPath(): string
    {
        return ($this->disk === 'public' ? 'public' : 'private') . '/' . $this->path;
    }

    /**
     * Hapus Cloud hanya untuk path yang filenya dilayani lewat FileCacheService::respond()
     * (config gafiles.cloud_delete_prefixes). Modul lain cukup dicadangkan.
     */
    public static function isCloudDeleteAllowed(string $appPath): bool
    {
        foreach ((array) config('gafiles.cloud_delete_prefixes', []) as $prefix) {
            if ($prefix !== '' && str_starts_with($appPath, $prefix)) {
                return true;
            }
        }

        return false;
    }

    /** Batasi ke awalan path relatif storage/app, mis. 'public/mailing-foto/'. */
    public function scopeUnderAppPath(Builder $q, string $prefix): void
    {
        [$root, $path] = array_pad(explode('/', $prefix, 2), 2, '');

        $q->whereIn('disk', $root === 'public' ? ['public'] : ['local', 'private']);
        if ($path !== '') {
            $q->where('path', 'like', addcslashes($path, '%_\\') . '%');
        }
    }

    /** Padanan SQL dari isLocalVerified(). */
    public function scopeBackedUp(Builder $q): void
    {
        $q->where('local_exists', 1)->whereNotNull('local_verified_at')
            ->whereNull('local_problem_at')->whereColumn('local_sha256', 'sha256');
    }

    /** File yang akan lolos semua syarat FileCacheService::deleteFromCloud(). */
    public function scopeDeletableFromCloud(Builder $q): void
    {
        $prefixes = array_filter((array) config('gafiles.cloud_delete_prefixes', []));

        $q->where('cloud_exists', 1)->backedUp()
            ->where('local_rechecked_at', '>', now()->subHours((int) config('gafiles.verify_max_age_hours', 48)))
            ->where(function (Builder $w) use ($prefixes) {
                if (! $prefixes) {
                    $w->whereRaw('1 = 0');
                }
                foreach ($prefixes as $prefix) {
                    $w->orWhere(fn (Builder $x) => $x->underAppPath($prefix));
                }
            });
    }

    public function requests()
    {
        return $this->hasMany(GaFileAccessRequest::class, 'file_id');
    }
}
