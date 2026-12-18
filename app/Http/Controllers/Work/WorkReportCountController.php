<?php

namespace App\Http\Controllers\Work;

use App\Http\Controllers\Controller;
use App\Models\Work\WorkReport;
use App\Models\Work\WorkReportCategory;
use App\Models\Work\WorkReportCount;
use App\Models\Work\WorkReportTarget;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/** Input Harian: isi realisasi cukup dengan angka, untuk kategori yang diatur "Input angka". */
class WorkReportCountController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware(function ($request, $next) {
            if (!Auth::user()->isWorkUser() && !Auth::user()->isWorkAdmin()) {
                abort(403, 'Anda tidak memiliki akses ke laporan pekerjaan.');
            }
            return $next($request);
        });
    }

    public function index(Request $request)
    {
        $request->validate(['tanggal' => 'nullable|date_format:Y-m-d|before_or_equal:today']);

        $tanggal = Carbon::parse($request->get('tanggal') ?: today());
        $awal    = $tanggal->copy()->startOfMonth()->toDateString();
        $akhir   = $tanggal->copy()->endOfMonth()->toDateString();

        $categories = WorkReportCategory::where('input_angka', true)->orderBy('name')->get();
        $ids = $categories->pluck('id');

        $isian = WorkReportCount::with('updater')
            ->whereIn('category_id', $ids)
            ->where('count_date', $tanggal->toDateString())
            ->get()->keyBy('category_id');

        // Realisasi bulan ini = total angka + jumlah laporan (sama dengan grafik Realisasi vs Target)
        $totalAngka = WorkReportCount::whereIn('category_id', $ids)
            ->whereBetween('count_date', [$awal, $akhir])
            ->groupBy('category_id')->selectRaw('category_id, SUM(qty) as total')->pluck('total', 'category_id');
        $totalLaporan = WorkReport::whereIn('category_id', $ids)
            ->whereBetween('report_date', [$awal, $akhir])
            ->groupBy('category_id')->selectRaw('category_id, COUNT(*) as total')->pluck('total', 'category_id');
        $targets = WorkReportTarget::where('year', $tanggal->year)->pluck('target', 'category_id');

        return view('work-reports.input-harian', compact('tanggal', 'categories', 'isian', 'totalAngka', 'totalLaporan', 'targets'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'tanggal' => 'required|date_format:Y-m-d|before_or_equal:today',
            'qty'     => 'nullable|array',
            'qty.*'   => 'nullable|integer|min:0|max:100000',
            'note'    => 'nullable|array',
            'note.*'  => 'nullable|string|max:255',
            'awal_qty'  => 'nullable|array',
            'awal_note' => 'nullable|array',
        ], [
            'tanggal.before_or_equal' => 'Tanggal tidak boleh melebihi hari ini.',
            'qty.*.integer' => 'Jumlah harus berupa angka bulat.',
            'qty.*.min'     => 'Jumlah tidak boleh minus.',
            'qty.*.max'     => 'Jumlah terlalu besar (maksimal 100.000).',
            'note.*.max'    => 'Catatan maksimal 255 karakter.',
        ]);

        $tanggal = $data['tanggal'];
        $teks = fn ($kelompok, $id) => trim((string) $request->input($kelompok . '.' . $id, ''));

        $berubah = DB::transaction(function () use ($tanggal, $teks) {
            $berubah = 0;

            foreach (WorkReportCategory::where('input_angka', true)->pluck('id') as $id) {
                $qty  = $teks('qty', $id);
                $note = $teks('note', $id);

                // Hanya baris yang diubah pengguna ini yang disimpan, supaya tidak menimpa isian
                // orang lain yang masuk setelah halaman dibuka.
                if ($qty === $teks('awal_qty', $id) && $note === $teks('awal_note', $id)) {
                    continue;
                }

                $berubah++;

                if ($qty === '') {
                    WorkReportCount::where('category_id', $id)->where('count_date', $tanggal)->delete();
                    continue;
                }

                $baris = WorkReportCount::firstOrNew(['category_id' => $id, 'count_date' => $tanggal]);
                $baris->fill(['qty' => (int) $qty, 'note' => $note !== '' ? $note : null, 'updated_by' => Auth::id()]);
                $baris->created_by = $baris->created_by ?: Auth::id();
                $baris->save();
            }

            return $berubah;
        });

        return redirect()->route('work-reports.input-harian.index', ['tanggal' => $tanggal])
            ->with('success', $berubah
                ? 'Input tanggal ' . Carbon::parse($tanggal)->isoFormat('D MMMM Y') . ' disimpan.'
                : 'Tidak ada perubahan.');
    }
}
