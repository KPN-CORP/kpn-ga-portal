<?php

namespace App\Console\Commands;

use App\Services\DrmsProfileSync;
use Illuminate\Console\Command;

/**
 * Sinkron penuh drms_user_profiles. Perubahan dari aplikasi sudah disinkronkan langsung
 * (lihat DrmsProfileSync); command ini jaring pengaman untuk perubahan dari luar aplikasi.
 */
class SyncDrmsUserProfiles extends Command
{
    protected $signature = 'drms:sync-profiles {--user=* : Hanya user id tertentu}';
    protected $description = 'Sinkronisasi data user untuk DRMS ke tabel drms_user_profiles (dengan override approver)';

    public function handle(DrmsProfileSync $sync)
    {
        $this->info('Mulai sinkronisasi dengan override approver...');

        $ids = $this->option('user') ?: null;
        $r = $sync->sync($ids, fn (string $msg) => $this->line($msg));

        $this->info("Sinkronisasi selesai! {$r['total']} user, {$r['created']} profil baru, {$r['updated']} diperbarui.");

        return self::SUCCESS;
    }
}
