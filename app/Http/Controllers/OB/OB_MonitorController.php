<?php

namespace App\Http\Controllers\OB;

use App\Http\Controllers\Controller;
use App\Models\OB\OB_Kerjaan;
use App\Models\OB\OB_Log;
use App\Models\OB\OB_Shift;
use App\Models\OB\OB_Lantai;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Monitor per lantai dan shift (Supervisor). */
class OB_MonitorController extends Controller
{
    /** Pintu masuk dari dashboard: arahkan sesuai peran. */
    public function beranda()
    {
        $user = Auth::user();
        abort_unless($user->isObSupervisor() || $user->isObUser(), 403, 'Anda tidak memiliki akses ke Monitoring OB.');

        return redirect()->route($user->isObSupervisor() ? 'OB_monitor.index' : 'OB_shift.index');
    }

    public function index(Request $request)
    {
        $request->validate(['tanggal' => 'nullable|date_format:Y-m-d|before_or_equal:today']);
        $tanggal = Carbon::parse($request->query('tanggal') ?: today());

        $laporan = OB_Shift::with(['detail', 'user', 'lantai'])->whereDate('tanggal', $tanggal)->get();

        // Lantai yang sekarang nonaktif tetap tampil bila ada laporannya pada tanggal itu
        $lantai = OB_Lantai::untukShift()->concat($laporan->pluck('lantai'))->unique('id')->values();

        $jumlah = [];
        foreach (OB_Kerjaan::with('lantai:id')->berlaku($tanggal)->get() as $k) {
            foreach ($k->lantai as $l) {
                foreach ($k->shift === 'keduanya' ? array_keys(OB_Kerjaan::SHIFT) : [$k->shift] as $s) {
                    $jumlah[$l->id][$s] = ($jumlah[$l->id][$s] ?? 0) + 1;
                }
            }
        }

        $laporan = $laporan->keyBy(fn ($r) => $r->lantai_id . '-' . $r->shift);
        $detail  = $laporan->flatMap->detail;
        $belum   = 0;
        foreach ($lantai as $l) {
            foreach (array_keys(OB_Kerjaan::SHIFT) as $s) {
                $belum += (!empty($jumlah[$l->id][$s]) && !isset($laporan[$l->id . '-' . $s])) ? 1 : 0;
            }
        }
        $ringkas = ['terkirim' => $laporan->count(), 'belum' => $belum, 'terlewat' => $detail->where('selesai', false)->count()];

        $logs = OB_Log::with('user')->whereDate('tanggal', $tanggal)->orderBy('jam_mulai')->get();

        return view('OB_monitoring.OB_monitor_index', compact('tanggal', 'lantai', 'laporan', 'jumlah', 'ringkas', 'logs'));
    }
}
