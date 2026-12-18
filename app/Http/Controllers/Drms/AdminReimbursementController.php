<?php

namespace App\Http\Controllers\Drms;

use App\Http\Controllers\Controller;
use App\Models\BisnisUnit;
use App\Models\Drms\Driver;
use App\Models\Drms\Reimbursement;
use App\Services\Drms\ReimbursementService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Reimburse driver untuk ADMIN & SUPERADMIN (menu "Laporan Driver PDF").
 * - Admin: pengajuan driver di BU-nya. Superadmin: semua BU + filter BU.
 * - Periksa per item: Setujui / Tolak (alasan wajib). Item ditolak tidak dicetak di PDF.
 */
class AdminReimbursementController extends Controller
{
    public function __construct(private ReimbursementService $service)
    {
    }

    private function findVisibleOrAbort(int $id): Reimbursement
    {
        $user = Auth::user();
        if (!$user->isDrmsSuperAdmin() && !$user->drmsProfile) {
            abort(403, 'Profil DRMS tidak ditemukan.');
        }
        return Reimbursement::visibleTo($user)->findOrFail($id);
    }

    public function index(Request $request)
    {
        $user = Auth::user();
        $isSuper = $user->isDrmsSuperAdmin();
        if (!$isSuper && !$user->drmsProfile) {
            abort(403, 'Profil DRMS tidak ditemukan.');
        }

        $status = $request->has('status') ? (string) $request->get('status') : 'submitted';
        if ($status !== 'all' && !array_key_exists($status, Reimbursement::STATUSES)) {
            $status = 'submitted';
        }
        $month = $request->get('month', 'all');

        $base = Reimbursement::visibleTo($user)
            ->when($isSuper && $request->filled('bu'), fn ($q) => $q->where('business_unit_id', $request->bu));

        $counts = (clone $base)->selectRaw('status, count(*) c')->groupBy('status')->pluck('c', 'status');

        $query = (clone $base)->with(['driver', 'businessUnit'])->withCount('items')
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->when($request->filled('driver_id'), fn ($q) => $q->where('driver_id', $request->driver_id))
            ->when($request->filled('search'), fn ($q) => $q->where('reimburse_no', 'like', '%' . $request->search . '%'));

        if ($month !== 'all' && preg_match('/^\d{4}-\d{2}$/', $month)) {
            [$y, $m] = explode('-', $month);
            $query->whereYear('submitted_at', $y)->whereMonth('submitted_at', $m);
        }

        $list = $query->orderByRaw("status = 'submitted' desc")
            ->orderByDesc('submitted_at')
            ->paginate(20)->withQueryString();

        $driverIds = (clone $base)->select('driver_id')->distinct();
        $driverOptions = Driver::whereIn('id', $driverIds)->orderBy('name')->get(['id', 'name']);
        $businessUnits = $isSuper ? BisnisUnit::orderBy('nama_bisnis_unit')->get() : collect();

        return view('drms.admin.reimbursements.index', compact(
            'list', 'status', 'month', 'counts', 'driverOptions', 'businessUnits', 'isSuper'
        ));
    }

    public function show(int $reimbursement)
    {
        $reimb = $this->findVisibleOrAbort($reimbursement);
        $reimb->load(['items.request', 'items.vehicle', 'driver', 'businessUnit', 'reviewer']);

        return view('drms.admin.reimbursements.show', compact('reimb'));
    }

    public function review(Request $request, int $reimbursement)
    {
        $reimb = $this->findVisibleOrAbort($reimbursement);
        $data = $request->validate([
            'decisions'          => 'required|array',
            'decisions.*.status' => 'required|in:approved,rejected',
            'decisions.*.reason' => 'nullable|string|max:255',
            'admin_notes'        => 'nullable|string|max:1000',
        ], [
            'decisions.required'          => 'Belum ada keputusan untuk item.',
            'decisions.*.status.required' => 'Semua item harus diputuskan: Setujui atau Tolak.',
        ]);

        $reimb = $this->service->review($reimb, $data['decisions'], $data['admin_notes'] ?? null, Auth::id());

        $msg = $reimb->status === 'approved'
            ? "Pengajuan {$reimb->reimburse_no} disetujui. Total disetujui Rp " . number_format($reimb->total_approved, 0, ',', '.') . '.'
            : "Semua item pengajuan {$reimb->reimburse_no} ditolak.";

        return redirect()->route('drms.admin.reimbursements.show', $reimb->id)->with('success', $msg);
    }

    public function pdf(int $reimbursement)
    {
        return DriverReimbursementController::renderPdf($this->findVisibleOrAbort($reimbursement));
    }
}
