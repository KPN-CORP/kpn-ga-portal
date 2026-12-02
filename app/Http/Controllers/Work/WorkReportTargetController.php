<?php

namespace App\Http\Controllers\Work;

use App\Http\Controllers\Controller;
use App\Models\Work\WorkReportCategory;
use App\Models\Work\WorkReportTarget;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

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

        return view('work-reports.targets', compact('year', 'years', 'categories', 'targets'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'year'     => 'required|integer|min:2020|max:2100',
            'target'   => 'nullable|array',
            'target.*' => 'nullable|integer|min:0|max:1000000',
        ]);

        $year = (int) $request->year;
        $input = $request->input('target', []);

        foreach (WorkReportCategory::pluck('id') as $categoryId) {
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
