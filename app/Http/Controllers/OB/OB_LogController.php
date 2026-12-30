<?php

namespace App\Http\Controllers\OB;

use App\Http\Controllers\Controller;
use App\Models\OB\OB_Log;
use App\Models\OB\OB_Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Form 2: Kerja tambahan (OB). */
class OB_LogController extends Controller
{
    public function index(Request $request)
    {
        $request->validate(['tanggal' => 'nullable|date_format:Y-m-d']);
        $tanggal = $request->query('tanggal') ?: OB_Setting::tanggalKerja()->toDateString();

        $logs = OB_Log::where('user_id', Auth::id())->whereDate('tanggal', $tanggal)->orderByDesc('jam_mulai')->get();

        return view('OB_monitoring.OB_log_index', compact('logs', 'tanggal'));
    }

    public function store(Request $request)
    {
        $data = $this->data($request);
        OB_Log::create($data + ['user_id' => Auth::id()]);

        return redirect()->route('OB_log.index', ['tanggal' => $data['tanggal']])->with('success', 'Kerja tambahan disimpan.');
    }

    public function update(Request $request, OB_Log $log)
    {
        $this->pastikanBisaDiubah($log);
        $data = $this->data($request);
        $log->update($data);

        return redirect()->route('OB_log.index', ['tanggal' => $data['tanggal']])->with('success', 'Kerja tambahan diperbarui.');
    }

    public function destroy(OB_Log $log)
    {
        $this->pastikanBisaDiubah($log);
        $log->delete();

        return back()->with('success', 'Kerja tambahan dihapus.');
    }

    private function pastikanBisaDiubah(OB_Log $log): void
    {
        abort_unless($log->bisaDiubah(Auth::user()), 403, 'Kerja tambahan hanya bisa diubah pembuatnya pada hari yang sama.');
    }

    private function data(Request $request): array
    {
        return $request->validate([
            'tanggal'      => 'required|date_format:Y-m-d|before_or_equal:today',
            'jam_mulai'    => 'required|date_format:H:i',
            // Jam selesai lebih kecil dari jam mulai = lewat tengah malam (lembur), misal 22:00 - 01:30
            'jam_selesai'  => 'nullable|date_format:H:i|different:jam_mulai',
            'disuruh_oleh' => 'required|string|max:100',
            'lokasi'       => 'required|string|max:100',
            'uraian'       => 'required|string|max:2000',
        ], [
            'tanggal.before_or_equal' => 'Tanggal tidak boleh melebihi hari ini.',
            'jam_selesai.different'   => 'Jam selesai tidak boleh sama dengan jam mulai.',
            'required'                => ':attribute wajib diisi.',
        ], ['disuruh_oleh' => 'Disuruh oleh', 'lokasi' => 'Lantai/lokasi', 'uraian' => 'Uraian pekerjaan', 'jam_mulai' => 'Jam mulai']);
    }
}
