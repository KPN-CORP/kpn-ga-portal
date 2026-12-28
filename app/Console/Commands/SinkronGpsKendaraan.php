<?php

namespace App\Console\Commands;

use App\Models\Drms\Vehicle;
use App\Services\GtrackClient;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

/**
 * Ambil posisi kendaraan (gps_enabled) dari GTrack lalu simpan ke drms_gps_posisi.
 * Dijalankan HANYA di server lokal (cron). Cloud cukup membaca tabelnya, karena database dipakai bersama.
 */
class SinkronGpsKendaraan extends Command
{
    protected $signature = 'drms:gps-sync
        {--plat= : Hanya satu plat, untuk uji}
        {--uji : Tampilkan hasil saja, tidak menulis ke database}';

    protected $description = 'Sinkron posisi GPS kendaraan DRMS dari GTrack ke tabel drms_gps_posisi';

    public function handle(GtrackClient $gtrack): int
    {
        $uji = (bool) $this->option('uji');
        $q = Vehicle::where('gps_enabled', true);
        if ($p = $this->option('plat')) $q->where('plate_number', $p);
        $vehicles = $q->get(['id', 'plate_number']);

        if ($vehicles->isEmpty()) {
            $this->warn('Tidak ada kendaraan dengan GPS aktif' . ($p ? " untuk plat {$p}" : '') . '.');
            return self::SUCCESS;
        }

        $mulai = now();
        $ditemukan = 0;
        $gagal = null;

        try {
            $semua = $gtrack->semua();
            $this->line('GTrack: ' . count($semua) . ' kendaraan terlihat di akun.');
            $adaWaktu = !$uji && Schema::hasColumn('drms_gps_posisi', 'waktu_gps');

            foreach ($vehicles as $v) {
                $pos = $semua[GtrackClient::rapikanPlat($v->plate_number)] ?? null;
                if (!$pos || $pos['lat'] === null || $pos['lng'] === null) {
                    $this->line("  - {$v->plate_number}: tidak ada di akun GTrack");
                    continue;
                }
                $ditemukan++;
                $this->line(sprintf('  ✓ %s: %s, %s | %s | sinyal %s | %s', $v->plate_number, $pos['lat'], $pos['lng'],
                    $pos['status'] ?? '-', $pos['waktu_gps'] ?? '-', $pos['alamat'] ?? '-'));

                if (!$uji) {
                    $isi = [
                        'plate_number' => $v->plate_number,
                        'nopol'        => $pos['nopol'],
                        'lat'          => $pos['lat'],
                        'lng'          => $pos['lng'],
                        'status'       => $pos['status'],
                        'alamat'       => $pos['alamat'],
                        'diambil_pada' => now(),
                    ];
                    if ($adaWaktu) $isi['waktu_gps'] = $pos['waktu_gps'];
                    DB::table('drms_gps_posisi')->updateOrInsert(['vehicle_id' => $v->id], $isi);
                }
            }
        } catch (RuntimeException $e) {
            $gagal = $e->getMessage();
        } catch (\Throwable $e) {
            $gagal = 'Tidak bisa terhubung ke GTrack: ' . mb_substr($e->getMessage(), 0, 300);
        }

        if (!$uji && !$this->option('plat')) {
            $status = [
                'terakhir_jalan'   => $mulai,
                'jumlah_kendaraan' => $vehicles->count(),
                'jumlah_ditemukan' => $ditemukan,
                'pesan_error'      => $gagal ? mb_substr($gagal, 0, 500) : null,
            ];
            if (!$gagal) $status['terakhir_berhasil'] = $mulai;
            DB::table('drms_gps_sinkron')->updateOrInsert(['id' => 1], $status);
        }

        if ($gagal) {
            Log::warning('drms:gps-sync gagal', ['pesan' => $gagal]);
            $this->error($gagal);
            return self::FAILURE;
        }

        $this->info("Selesai: {$ditemukan} dari {$vehicles->count()} kendaraan ditemukan" . ($uji ? ' (uji, tidak disimpan)' : '') . '.');
        return self::SUCCESS;
    }
}
