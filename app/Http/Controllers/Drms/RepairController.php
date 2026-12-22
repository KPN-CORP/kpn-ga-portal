<?php

namespace App\Http\Controllers\Drms;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Concerns\AuthorizesDrmsVehicleBu;
use App\Models\Drms\Repair;
use App\Models\Drms\Vehicle;
use App\Helpers\ImageHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\Drms\RepairsExport;

class RepairController extends Controller
{
    // Hanya admin DRMS / superadmin; admin dibatasi kendaraan BU-nya.
    use AuthorizesDrmsVehicleBu;

    private function getBusinessUnitId()
    {
        $user = Auth::user();
        if ($user->isDrmsSuperAdmin()) return null;
        return $user->drmsProfile->business_unit_id ?? abort(403);
    }

    public function index(Request $request)
    {
        $buId = $this->getBusinessUnitId();

        [$query, $month] = $this->filteredQuery($request, $buId);

        // Statistik dihitung dari SEMUA data hasil filter (bukan cuma 20 baris di halaman ini).
        $stats = [
            'open'       => (clone $query)->where('status', 'open')->count(),
            'progress'   => (clone $query)->where('status', 'progress')->count(),
            'done'       => (clone $query)->where('status', 'done')->count(),
            'total_cost' => (clone $query)->sum('total_cost'),
        ];

        $repairs = $query->latest()->paginate(20)->appends($request->query());

        // Data untuk dropdown filter
        $vehicles = Vehicle::when($buId, fn($q) => $q->where('business_unit_id', $buId))->get();

        // Pilihan dropdown periode: tahun & bulan dari data paling awal s.d. sekarang (terbaru di atas).
        $firstDate = Repair::when($buId, fn($q) => $q->whereHas('vehicle', fn($sq) => $sq->where('business_unit_id', $buId)))->min('report_date');
        $first = $firstDate ? \Carbon\Carbon::parse($firstDate)->startOfMonth() : now()->startOfMonth();
        // Periode yang sedang dipilih (mis. dari link dashboard) tetap masuk dropdown walau lebih lama dari data.
        if (preg_match('/^(\d{4})(?:-(0[1-9]|1[0-2]))?$/', $month, $mm)) {
            $selected = \Carbon\Carbon::create((int) $mm[1], isset($mm[2]) ? (int) $mm[2] : 1, 1)->startOfMonth();
            if ($selected->lt($first)) $first = $selected;
        }
        $yearOptions = range((int) now()->year, (int) $first->year);

        return view('drms.repairs.index-compact', compact('repairs', 'vehicles', 'month', 'stats', 'yearOptions'));
    }

    /**
     * Query terfilter -- dipakai bersama oleh index() dan export() supaya isi Excel
     * SAMA dengan yang tampil di halaman. Mengembalikan [$query, $month].
     */
    private function filteredQuery(Request $request, $buId): array
    {
        $query = Repair::with('vehicle', 'reporter');

        // Filter Business Unit
        if ($buId) {
            $query->whereHas('vehicle', fn($q) => $q->where('business_unit_id', $buId));
        }

        // Filter pencarian (kendaraan atau keluhan)
        if ($request->filled('search')) {
            $search = '%' . $request->search . '%';
            $query->where(function ($q) use ($search) {
                $q->whereHas('vehicle', function ($q2) use ($search) {
                    $q2->where('plate_number', 'LIKE', $search)
                       ->orWhere('type', 'LIKE', $search);
                })->orWhere('complaint', 'LIKE', $search);
            });
        }

        // Filter Plat + Merek (gabungan, semua kata harus cocok di plat ATAU merek kendaraan)
        if ($request->filled('plate_brand')) {
            $term = $request->plate_brand;
            $query->whereHas('vehicle', fn($q) => $q->searchPlateBrand($term));
        }

        // Filter status
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Filter kendaraan
        if ($request->filled('vehicle_id')) {
            $query->where('vehicle_id', $request->vehicle_id);
        }

        // Filter Periode (DEFAULT: tahun berjalan). Dua dropdown: year ('all' | 'YYYY') dan mon ('01'-'12').
        // Param lama month ('all' | 'YYYY' | 'YYYY-MM') tetap didukung (link dari dashboard).
        if ($request->has('year')) {
            $year = (string) $request->get('year');
            if ($year === 'all') {
                $month = 'all';
            } else {
                $year = preg_match('/^\d{4}$/', $year) ? $year : now()->format('Y');
                $mon  = (string) $request->get('mon');
                $month = preg_match('/^(0[1-9]|1[0-2])$/', $mon) ? "$year-$mon" : $year;
            }
        } else {
            $month = (string) $request->get('month', now()->format('Y'));
        }

        if (preg_match('/^\d{4}$/', $month)) {
            $query->whereYear('report_date', $month);
        } elseif (preg_match('/^\d{4}-\d{2}$/', $month)) {
            [$year, $monthNum] = explode('-', $month);
            $query->whereYear('report_date', $year)->whereMonth('report_date', $monthNum);
        }

        return [$query, $month];
    }

    /** Download hasil filter (semua halaman, bukan cuma 20 baris) sebagai Excel. */
    public function export(Request $request)
    {
        $buId = $this->getBusinessUnitId();
        [$query] = $this->filteredQuery($request, $buId);

        $query->with('vehicle', 'reporter', 'approver')->reorder()->orderByDesc('report_date')->orderByDesc('id');

        return Excel::download(new RepairsExport($query), 'perbaikan_' . now()->format('Ymd_His') . '.xlsx');
    }

    public function create()
    {
        $buId = $this->getBusinessUnitId();
        $vehicles = Vehicle::when($buId, fn($q) => $q->where('business_unit_id', $buId))->get();
        return view('drms.repairs.create', compact('vehicles'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'vehicle_id' => 'required|exists:drms_vehicles,id',
            'report_date' => 'required|date',
            'complaint' => 'required|string',
            'diagnosis' => 'nullable|string',
            'parts_replaced' => 'nullable|string',
            'labor_cost' => 'nullable|numeric|min:0',
            'parts_cost' => 'nullable|numeric|min:0',
            'status' => 'required|in:open,progress,done',
            'invoice_file' => 'nullable|mimes:jpg,jpeg,png,pdf|max:5120',
            'notes' => 'nullable|string',
        ]);
        $this->authorizeVehicleBu($validated['vehicle_id']);
        $validated['reported_by'] = Auth::id();
        $validated['created_by'] = Auth::id();

        if ($request->hasFile('invoice_file')) {
            $validated['invoice_file'] = ImageHelper::compressOrStoreFile($request->file('invoice_file'), 'repair_invoices');
        }

        Repair::create($validated);
        return redirect()->route('drms.repairs.index')
            ->with('success', 'Laporan perbaikan berhasil dibuat.');
    }

    public function show($id)
    {
        $repair = Repair::with('vehicle', 'reporter', 'creator')->findOrFail($id);
        $this->authorizeVehicleBu($repair->vehicle_id);
        return view('drms.repairs.show', compact('repair'));
    }

    public function edit($id)
    {
        $repair = Repair::findOrFail($id);
        $this->authorizeVehicleBu($repair->vehicle_id);
        $buId = $this->getBusinessUnitId();
        $vehicles = Vehicle::when($buId, fn($q) => $q->where('business_unit_id', $buId))->get();
        return view('drms.repairs.edit', compact('repair', 'vehicles'));
    }

    public function update(Request $request, $id)
    {
        $repair = Repair::findOrFail($id);
        $this->authorizeVehicleBu($repair->vehicle_id);
        $validated = $request->validate([
            'vehicle_id' => 'required|exists:drms_vehicles,id',
            'report_date' => 'required|date',
            'complaint' => 'required|string',
            'diagnosis' => 'nullable|string',
            'parts_replaced' => 'nullable|string',
            'labor_cost' => 'nullable|numeric|min:0',
            'parts_cost' => 'nullable|numeric|min:0',
            'status' => 'required|in:open,progress,done,rejected',
            'invoice_file' => 'nullable|mimes:jpg,jpeg,png,pdf|max:5120',
            'notes' => 'nullable|string',
        ]);
        // Kendaraan tujuan juga harus milik BU admin (data tidak bisa dipindah ke BU lain).
        $this->authorizeVehicleBu($validated['vehicle_id']);
        if ($validated['status'] === 'done' && $repair->status !== 'done') {
            $validated['completed_at'] = now();
        }

        if ($request->hasFile('invoice_file')) {
            if ($repair->invoice_file) ImageHelper::deleteImage($repair->invoice_file);
            $validated['invoice_file'] = ImageHelper::compressOrStoreFile($request->file('invoice_file'), 'repair_invoices');
        }

        $repair->update($validated);
        return redirect()->route('drms.repairs.index')
            ->with('success', 'Perbaikan diperbarui.');
    }

    public function updateStatus(Request $request, $id)
    {
        $repair = Repair::findOrFail($id);
        $this->authorizeVehicleBu($repair->vehicle_id);
        $request->validate(['status' => 'required|in:open,progress,done']);
        $data = ['status' => $request->status];
        if ($request->status === 'done') $data['completed_at'] = now();
        $repair->update($data);
        return redirect()->route('drms.repairs.index')
            ->with('success', 'Status diperbarui.');
    }

    public function destroy($id)
    {
        $repair = Repair::findOrFail($id);
        $this->authorizeVehicleBu($repair->vehicle_id);
        if ($repair->invoice_file) ImageHelper::deleteImage($repair->invoice_file);
        $repair->delete();
        return redirect()->route('drms.repairs.index')
            ->with('success', 'Perbaikan dihapus.');
    }
}