<?php

namespace App\Console\Commands;

use App\Models\Drms\DriverRequest;
use App\Models\Drms\TripLog;
use App\Services\Drms\SlotService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Menutup trip driver yang masih "approved_admin" padahal sudah lewat waktunya.
 *
 * - Mode harian (terjadwal): trip yang batas isi log-nya (--days, default 10 hari setelah
 *   perjalanan berakhir) sudah lewat.
 * - Mode bersih-bersih satu kali: --before=YYYY-MM-DD menutup semua trip yang berakhir
 *   SEBELUM tanggal itu, tanpa melihat batas hari.
 *
 * Trip ditutup dengan status 'completed' (masuk tab History driver). Kalau log tidak pernah
 * dikirim, di History tampil "Log tidak diisi". Tidak ada perubahan struktur database.
 */
class CloseExpiredDrmsTrips extends Command
{
    protected $signature = 'drms:close-expired-trips
                            {--days=10 : Batas hari isi log setelah perjalanan berakhir}
                            {--before= : Tutup semua trip yang berakhir sebelum tanggal ini (YYYY-MM-DD)}
                            {--dry-run : Hanya tampilkan, tidak mengubah data}';

    protected $description = 'Tutup trip driver yang lewat batas isi log (masuk History, log kosong ditandai tidak diisi)';

    public function handle(): int
    {
        $dry    = (bool) $this->option('dry-run');
        $before = $this->option('before');
        $days   = max(0, (int) $this->option('days'));

        if ($before && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $before)) {
            $this->error('Format --before harus YYYY-MM-DD.');
            return self::FAILURE;
        }

        $query = DriverRequest::where('status', 'approved_admin')
            ->whereNull('merged_into_id')      // penumpang ikut induknya
            ->whereNotNull('driver_id');

        $endExpr = 'COALESCE(return_date, usage_date)';
        if ($before) {
            $query->whereRaw("$endExpr < ?", [$before]);
        } else {
            $query->whereRaw("DATE_ADD($endExpr, INTERVAL ? DAY) < CURDATE()", [$days]);
        }

        $filled = 0;
        $empty  = 0;
        $skipped = 0;
        $rows = [];

        $query->orderBy('id')->chunkById(100, function ($requests) use ($dry, &$filled, &$empty, &$skipped, &$rows) {
            foreach ($requests as $req) {
                $log = TripLog::where('request_id', $req->id)->first();

                // Log yang diminta revisi admin masih punya jendela 7 harinya sendiri.
                if ($log && $log->needsRevision() && !$log->isRevisionExpired()) {
                    $skipped++;
                    continue;
                }

                $isFilled = $log && $log->is_submitted;
                $isFilled ? $filled++ : $empty++;
                $rows[] = [
                    $req->id,
                    $req->request_no,
                    optional($req->usage_date)->format('Y-m-d'),
                    $isFilled ? ($log->is_verified ? 'terisi (terverifikasi)' : 'terisi') : 'KOSONG',
                ];

                if ($dry) {
                    continue;
                }

                DB::transaction(function () use ($req) {
                    $completedAt = now();
                    $req->update(['status' => 'completed', 'completed_at' => $completedAt]);

                    DriverRequest::where('merged_into_id', $req->id)
                        ->where('status', '!=', 'completed')
                        ->update(['status' => 'completed', 'completed_at' => $completedAt]);

                    // Driver/kendaraan hanya dibebaskan kalau tidak ada trip lain yang sedang jalan.
                    SlotService::freeIfIdle($req->driver_id, $req->vehicle_id, $req->id);
                });

                Log::info("[drms:close-expired-trips] {$req->request_no} ditutup (" . ($isFilled ? 'log terisi' : 'log kosong') . ').');
            }
        });

        if ($rows) {
            $this->table(['ID', 'No. Request', 'Tgl Pakai', 'Log'], $rows);
        }
        $this->info(($dry ? '[DRY RUN] ' : '') . "Log terisi: {$filled} | Log kosong: {$empty} | Dilewati (revisi masih berjalan): {$skipped}");

        return self::SUCCESS;
    }
}
