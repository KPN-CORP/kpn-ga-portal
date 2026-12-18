<?php

namespace App\Http\Controllers\Drms;

use App\Http\Controllers\Controller;
use App\Models\Drms\Reimbursement;
use App\Services\Drms\ReimbursementService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Pengajuan reimburse oleh driver: pilih pengeluaran + BBM/Charging yang belum diklaim,
 * ajukan, pantau status, unduh PDF, atau batalkan selama belum diperiksa admin.
 */
class DriverReimbursementController extends Controller
{
    public function __construct(private ReimbursementService $service)
    {
    }

    private function driverOrAbort()
    {
        $driver = Auth::user()->driver;
        if (!$driver) {
            abort(403, 'Data driver tidak ditemukan.');
        }
        return $driver;
    }

    private function ownedOrAbort(Reimbursement $reimb, $driver): void
    {
        if ((int) $reimb->driver_id !== (int) $driver->id) {
            abort(403, 'Anda tidak memiliki akses ke pengajuan ini.');
        }
    }

    public function index(Request $request)
    {
        $driver = $this->driverOrAbort();
        $status = array_key_exists((string) $request->get('status'), Reimbursement::STATUSES) ? $request->get('status') : null;

        $list = Reimbursement::withCount('items')
            ->where('driver_id', $driver->id)
            ->when($status, fn ($q) => $q->where('status', $status))
            ->orderByDesc('submitted_at')->orderByDesc('id')
            ->paginate(20)->withQueryString();

        $summary = $this->service->unclaimedSummary($driver);

        return view('drms.drivers.reimbursements.index', compact('list', 'status', 'summary'));
    }

    /**
     * Halaman pilih item. Filter rentang tanggal opsional (default: semua yang belum diklaim).
     */
    public function create(Request $request)
    {
        $driver = $this->driverOrAbort();
        $from = $this->dateParam($request->get('from'));
        $to = $this->dateParam($request->get('to'));

        $expenses = $this->service->claimableExpenses($driver, $from, $to);
        $fuels = $this->service->claimableFuelLogs($driver, $from, $to);
        $since = ReimbursementService::claimableSince();

        return view('drms.drivers.reimbursements.create', compact('expenses', 'fuels', 'from', 'to', 'since'));
    }

    public function store(Request $request)
    {
        $driver = $this->driverOrAbort();
        $data = $request->validate([
            'expense_ids'   => 'nullable|array',
            'expense_ids.*' => 'integer',
            'fuel_ids'      => 'nullable|array',
            'fuel_ids.*'    => 'integer',
            'notes'         => 'nullable|string|max:1000',
        ]);

        $reimb = $this->service->submit(
            $driver,
            $data['expense_ids'] ?? [],
            $data['fuel_ids'] ?? [],
            $data['notes'] ?? null
        );

        return redirect()->route('drms.driver.reimbursements.show', $reimb)
            ->with('success', "Pengajuan {$reimb->reimburse_no} terkirim ke admin. PDF bisa diunduh di bawah.");
    }

    public function show(Reimbursement $reimbursement)
    {
        $driver = $this->driverOrAbort();
        $this->ownedOrAbort($reimbursement, $driver);
        $reimbursement->load(['items.request', 'items.vehicle', 'reviewer']);

        return view('drms.drivers.reimbursements.show', ['reimb' => $reimbursement]);
    }

    public function cancel(Reimbursement $reimbursement)
    {
        $driver = $this->driverOrAbort();
        $this->ownedOrAbort($reimbursement, $driver);
        $this->service->cancel($reimbursement);

        return redirect()->route('drms.driver.reimbursements.index')
            ->with('success', "Pengajuan {$reimbursement->reimburse_no} dibatalkan. Item-nya kembali ke daftar belum diklaim.");
    }

    public function pdf(Reimbursement $reimbursement)
    {
        $driver = $this->driverOrAbort();
        $this->ownedOrAbort($reimbursement, $driver);

        return self::renderPdf($reimbursement);
    }

    /** PDF dipakai bersama driver & admin (isi sama persis). */
    public static function renderPdf(Reimbursement $reimb)
    {
        if (!$reimb->canPrint()) {
            abort(404, 'PDF hanya tersedia untuk pengajuan yang menunggu persetujuan atau sudah disetujui.');
        }
        $reimb->load(['items.request', 'items.vehicle', 'driver', 'businessUnit', 'reviewer']);
        $items = $reimb->printableItems();
        $rejectedCount = $reimb->items->where('status', 'rejected')->count();

        $pdf = Pdf::loadView('drms.reimbursements.pdf', compact('reimb', 'items', 'rejectedCount'))
            ->setPaper('a4', 'portrait');

        return $pdf->download(strtolower($reimb->reimburse_no) . '.pdf');
    }

    private function dateParam($value): ?string
    {
        return is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) ? $value : null;
    }
}
