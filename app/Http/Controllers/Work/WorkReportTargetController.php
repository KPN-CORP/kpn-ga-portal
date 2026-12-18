<?php

namespace App\Http\Controllers\Work;

use App\Http\Controllers\Controller;
use App\Models\Work\WorkReportCategory;
use App\Models\Work\WorkReportSetting;
use App\Models\Work\WorkReportTarget;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class WorkReportTargetController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware(function ($request, $next) {
            if (!Auth::user()->canSetWorkTarget()) {
                abort(403, 'Anda tidak memiliki akses untuk mengisi target.');
            }
            return $next($request);
        });
    }

    public function index(Request $request)
    {
        $year = (int) $request->get('year', now()->format('Y'));
        $categories = WorkReportCategory::orderBy('name')->get();
        $targets = WorkReportTarget::where('year', $year)->pluck('target', 'category_id');

        $thisYear = (int) now()->format('Y');
        $years = collect(range($thisYear - 1, $thisYear + 2))->push($year)->unique()->sort()->values();

        $statusLabels = WorkReportSetting::statusLabels();

        return view('work-reports.targets', compact('year', 'years', 'categories', 'targets', 'statusLabels'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'year'     => 'required|integer|min:2020|max:2100',
            'target'   => 'nullable|array',
            'target.*' => 'nullable|integer|min:0|max:1000000',
            'inverse'  => 'nullable|array',
            'cara'     => 'nullable|array',
            'cara.*'   => 'in:laporan,angka',
            'status_over'  => 'nullable|string|max:60',
            'status_met'   => 'nullable|string|max:60',
            'status_under' => 'nullable|string|max:60',
        ]);

        // Teks status KPI (berlaku untuk semua tahun). Dikosongkan = kembali ke teks bawaan.
        if (Schema::hasTable('work_report_settings')) {
            foreach (array_keys(WorkReportSetting::STATUS_DEFAULTS) as $key) {
                WorkReportSetting::updateOrCreate(['key' => $key], ['value' => trim((string) $request->input($key, ''))]);
            }
        }

        $year = (int) $request->year;
        $input = $request->input('target', []);

        $inverse = (array) $request->input('inverse', []);
        $cara = (array) $request->input('cara', []);

        foreach (WorkReportCategory::pluck('id') as $categoryId) {
            // KPI terbalik: makin sedikit realisasi makin baik (mis. Corrective Maintenance)
            WorkReportCategory::where('id', $categoryId)->update(['lower_is_better' => isset($inverse[$categoryId])]);

            // Cara hitung realisasi: per laporan, atau cukup input angka di halaman Input Harian
            if (isset($cara[$categoryId])) {
                WorkReportCategory::where('id', $categoryId)->update(['input_angka' => $cara[$categoryId] === 'angka']);
            }

            $value = $input[$categoryId] ?? null;

            if ($value === null || $value === '') {
                // Dikosongkan = tidak ada target untuk kategori ini pada tahun tsb
                WorkReportTarget::where('category_id', $categoryId)->where('year', $year)->delete();
                continue;
            }

            WorkReportTarget::updateOrCreate(
                ['category_id' => $categoryId, 'year' => $year],
                ['target' => (int) $value, 'updated_by' => Auth::id()]
            );
        }

        return redirect()->route('work-reports.targets.index', ['year' => $year])
                         ->with('success', 'Target tahun ' . $year . ' disimpan.');
    }
}
