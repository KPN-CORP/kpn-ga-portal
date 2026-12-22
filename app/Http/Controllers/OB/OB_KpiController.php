<?php

namespace App\Http\Controllers\OB;

use App\Http\Controllers\Controller;
use App\Models\OB\OB_Kerjaan;
use App\Models\OB\OB_Setting;
use App\Models\User;
use App\Support\OB\OB_Kpi;
use Carbon\Carbon;
use Illuminate\Http\Request;

/** KPI Monitoring OB (Supervisor): skor per periode untuk semua, per lantai, atau per OB, dibanding periode sebelumnya. */
class OB_KpiController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'dari'   => 'nullable|date_format:Y-m-d|before_or_equal:today',
            'sampai' => 'nullable|date_format:Y-m-d|after_or_equal:dari',
            'c'      => ['nullable', 'regex:/^[lo]\d+$/'],
        ], ['sampai.after_or_equal' => 'Tanggal akhir harus setelah tanggal awal.']);

        $dari   = Carbon::parse($request->query('dari') ?: today()->startOfMonth())->startOfDay();
        $sampai = Carbon::parse($request->query('sampai') ?: OB_Setting::tanggalKerja())->startOfDay();
        if ($dari->diffInDays($sampai) > 366) {
            $dari = $sampai->copy()->subYear();
        }

        $kpi = new OB_Kpi($dari, $sampai);

        // Periode pembanding: panjang sama, tepat sebelum periode ini
        $hari    = (int) $dari->diffInDays($sampai) + 1;
        $sebelum = new OB_Kpi($dari->copy()->subDays($hari), $dari->copy()->subDay());

        $daftarOb = OB_Kerjaan::daftarOb()
            ->concat(User::whereIn('id', $kpi->laporan->pluck('user_id')->unique())->get(['id', 'name', 'username']))
            ->unique('id')->sortBy('name')->values();

        // Cakupan: c=l{id} untuk satu lantai, c=o{id} untuk satu OB, kosong = semua
        $c        = (string) $request->query('c');
        $lantaiId = str_starts_with($c, 'l') ? $kpi->lantai->firstWhere('id', (int) substr($c, 1))?->id : null;
        $obId     = str_starts_with($c, 'o') ? $daftarOb->firstWhere('id', (int) substr($c, 1))?->id : null;

        $ringkas = $kpi->ringkas($lantaiId, $obId);
        $lalu    = $sebelum->ringkas($lantaiId, $obId);

        // Perbandingan: semua -> antar lantai & antar OB; per lantai -> OB di lantai itu; per OB -> lantai yang ia laporkan
        $perLantai = $obId
            ? $kpi->lantai->filter(fn ($l) => $kpi->laporan->where('user_id', $obId)->contains('lantai_id', $l->id))
            : ($lantaiId ? collect() : $kpi->lantai);
        $perLantai = $perLantai->map(fn ($l) => ['id' => $l->id, 'nama' => $l->nama] + $kpi->ringkas($l->id, $obId))
            ->sortByDesc(fn ($r) => $r['skor'] ?? -1)->values();

        $perOb = $obId ? collect() : $daftarOb
            ->map(fn ($u) => ['id' => $u->id, 'nama' => $u->name] + $kpi->ringkas($lantaiId, $u->id))
            ->when($lantaiId, fn ($c) => $c->where('laporan', '>', 0))
            ->sortByDesc(fn ($r) => $r['skor'] ?? -1)->values();

        return view('OB_monitoring.OB_kpi_index', [
            'kpi'       => $kpi,
            'dari'      => $dari,
            'sampai'    => $sampai,
            'sebelum'   => $sebelum,
            'ringkas'   => $ringkas,
            'lalu'      => $lalu,
            'lantaiId'  => $lantaiId,
            'obId'      => $obId,
            'daftarOb'  => $daftarOb,
            'perLantai' => $perLantai,
            'perOb'     => $perOb,
            'harian'    => $kpi->harian($lantaiId, $obId),
            'terlewat'  => $kpi->terlewat($lantaiId, $obId),
            'alasan'    => $kpi->alasan($lantaiId, $obId),
            'vendor'    => $kpi->temuanVendor($lantaiId, $obId),
            'cakupan'   => $obId ? 'OB: ' . $daftarOb->firstWhere('id', $obId)->name
                : ($lantaiId ? $kpi->lantai->firstWhere('id', $lantaiId)->nama : 'Semua lantai & OB'),
        ]);
    }
}
