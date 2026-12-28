<?php

namespace App\Http\Controllers\Drms;

use App\Http\Controllers\Controller;
use App\Models\Drms\Vehicle;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Peta kendaraan DRMS.
 * Posisi dibaca dari tabel drms_gps_posisi, yang diisi server lokal (php artisan drms:gps-sync)
 * setelah login ke GTrack. Halaman ini tidak memanggil GTrack, jadi lokal dan Cloud sama.
 */
class VehicleMapController extends Controller
{
    /** Lewat batas ini (menit) posisi dianggap tidak diperbarui lagi. */
    private const BATAS_MENIT = 15;

    public function index()
    {
        $vehicles = Vehicle::where('gps_enabled', true)->get();
        [$gpsData, $gpsError] = $this->ambilPosisi($vehicles);

        return view('drms.vehicles.map', compact('vehicles', 'gpsData', 'gpsError'));
    }

    public function show(Vehicle $vehicle)
    {
        if (!$vehicle->gps_enabled) {
            return redirect()->route('drms.vehicles.index')
                ->with('error', 'Kendaraan ini tidak memiliki GPS tracking aktif.');
        }

        $vehicles = Vehicle::where('gps_enabled', true)->get();
        [$gpsData, $gpsError] = $this->ambilPosisi($vehicles);

        if (!isset($gpsData[$vehicle->plate_number])) {
            return redirect()->route('drms.vehicles.index')->with('error', $gpsError
                ?: "Posisi GPS untuk {$vehicle->plate_number} belum ada. Pastikan platnya sama dengan yang terdaftar di GTrack.");
        }

        return view('drms.vehicles.map', [
            'vehicles'   => $vehicles,
            'gpsData'    => $gpsData,
            'gpsError'   => $gpsError,
            'focusPlate' => $vehicle->plate_number,
        ]);
    }

    /** @return array{0: array, 1: ?string} [posisi per plat, pesan peringatan atau null] */
    private function ambilPosisi($vehicles): array
    {
        if (!Schema::hasTable('drms_gps_posisi') || !Schema::hasTable('drms_gps_sinkron')) {
            return [[], 'Fitur posisi GPS belum disiapkan di database (tabel drms_gps_posisi belum dibuat). Hubungi admin GA.'];
        }

        $rows = DB::table('drms_gps_posisi')->whereIn('vehicle_id', $vehicles->pluck('id'))->get();
        $data = [];
        foreach ($rows as $r) {
            $data[$r->plate_number] = [
                'nopol'  => $r->nopol ?: $r->plate_number,
                'lat'    => (float) $r->lat,
                'lng'    => (float) $r->lng,
                'status' => $r->status ?: '-',
                'alamat' => $r->alamat ?: '-',
                'waktu'  => Carbon::parse(!empty($r->waktu_gps) ? $r->waktu_gps : $r->diambil_pada)->format('d/m/Y H:i'),
            ];
        }

        $s = DB::table('drms_gps_sinkron')->where('id', 1)->first();
        $berhasil = $s && $s->terakhir_berhasil ? Carbon::parse($s->terakhir_berhasil) : null;

        $pesan = null;
        if (!$berhasil) {
            $pesan = 'Posisi GPS belum pernah berhasil diambil dari GTrack.'
                . ($s && $s->pesan_error ? ' Penyebab: ' . $s->pesan_error : '');
        } elseif ($berhasil->lt(now()->subMinutes(self::BATAS_MENIT))) {
            $pesan = 'Posisi GPS terakhir diperbarui ' . $berhasil->format('d/m/Y H:i') . ', jadi mungkin sudah tidak sesuai.'
                . ($s->pesan_error ? ' Penyebab: ' . $s->pesan_error : ' Sinkron dari server lokal sedang tidak berjalan.');
        }

        return [$data, $pesan];
    }
}
