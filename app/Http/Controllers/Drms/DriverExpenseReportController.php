<?php

namespace App\Http\Controllers\Drms;

use App\Helpers\ImageHelper;
use App\Http\Controllers\Controller;
use App\Models\Drms\DriverRequest;
use App\Models\Drms\ExpenseReport;
use App\Services\Drms\ReimbursementService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Pengeluaran driver (tol, parkir, cuci mobil, lainnya).
 *
 * - Dicatat kapan saja, boleh dikaitkan ke perjalanan atau tidak, boleh banyak baris sekaligus.
 * - Foto struk opsional (e-toll sering tanpa struk).
 * - Selama BELUM diklaim: bisa diedit & dihapus. Setelah masuk pengajuan reimburse: terkunci.
 * - BBM/Charging tidak dicatat di sini (diambil dari Fuel Log saat mengajukan reimburse).
 */
class DriverExpenseReportController extends Controller
{
    private const TRIP_LOOKBACK_DAYS = 60;

    private function driverOrAbort()
    {
        $driver = Auth::user()->driver;
        if (!$driver) {
            abort(403, 'Data driver tidak ditemukan.');
        }
        return $driver;
    }

    private function ownedOrAbort(ExpenseReport $expense, $driver): void
    {
        if ((int) $expense->driver_id !== (int) $driver->id) {
            abort(403, 'Anda tidak memiliki akses ke entri ini.');
        }
    }

    /** Tanggal pengeluaran: tidak di masa depan dan tidak sebelum fitur Reimburse berlaku. */
    private function dateRule(): string
    {
        $since = ReimbursementService::claimableSince();
        return 'required|date|before_or_equal:today' . ($since ? '|after_or_equal:' . $since : '');
    }

    private function sinceMessage(): string
    {
        $since = ReimbursementService::claimableSince();
        return 'Tanggal pengeluaran minimal ' . ($since ? \Carbon\Carbon::parse($since)->translatedFormat('d M Y') : '-')
            . ' (mulai berlakunya Reimburse).';
    }

    private function lockedMessage(ExpenseReport $expense): string
    {
        return $expense->is_legacy
            ? 'Pengeluaran ini data lama (sebelum Reimburse berlaku) dan hanya bisa dilihat.'
            : 'Pengeluaran ini sudah diajukan reimburse dan tidak bisa diubah atau dihapus.';
    }

    /** Perjalanan driver yang boleh dikaitkan ke pengeluaran (bukan trip yang menumpang). */
    private function tripOptions($driver, ?int $includeId = null)
    {
        return DriverRequest::where('driver_id', $driver->id)
            ->whereNull('merged_into_id')
            ->where(function ($q) use ($includeId) {
                $q->where(function ($q2) {
                    $q2->whereIn('status', ['approved_admin', 'completed'])
                       ->whereDate('usage_date', '>=', now()->subDays(self::TRIP_LOOKBACK_DAYS));
                });
                if ($includeId) {
                    $q->orWhere('id', $includeId);
                }
            })
            ->orderByDesc('usage_date')
            ->get(['id', 'request_no', 'usage_date', 'destination']);
    }

    private function validTripId($driver, $requestId): ?int
    {
        if (!$requestId) {
            return null;
        }
        $ok = DriverRequest::whereKey($requestId)
            ->where('driver_id', $driver->id)
            ->whereNull('merged_into_id')
            ->exists();
        return $ok ? (int) $requestId : null;
    }

    /**
     * Daftar pengeluaran. Tab: belum diklaim (default) / sudah diajukan / semua.
     */
    public function index(Request $request, ReimbursementService $service)
    {
        $driver = $this->driverOrAbort();
        $tab = in_array($request->get('tab'), ['unclaimed', 'claimed', 'all'], true) ? $request->get('tab') : 'unclaimed';
        $month = $request->get('month', 'all');

        $query = ExpenseReport::with(['request', 'claimItem.reimbursement'])
            ->where('driver_id', $driver->id);

        if ($tab === 'unclaimed') {
            // Hanya yang masih bisa diajukan: data lama (sebelum Reimburse berlaku) ada di tab "Semua".
            $query->unclaimed()
                ->when(ReimbursementService::claimableSince(), fn ($q, $since) => $q->whereDate('report_date', '>=', $since));
        } elseif ($tab === 'claimed') {
            $query->whereHas('claimItem');
        }
        if ($month !== 'all' && preg_match('/^\d{4}-\d{2}$/', $month)) {
            [$y, $m] = explode('-', $month);
            $query->whereYear('report_date', $y)->whereMonth('report_date', $m);
        }

        $items = $query->orderByDesc('report_date')->orderByDesc('id')->paginate(30)->withQueryString();
        $summary = $service->unclaimedSummary($driver);

        return view('drms.drivers.expenses.index', compact('items', 'tab', 'month', 'summary'));
    }

    public function create(Request $request)
    {
        $driver = $this->driverOrAbort();
        $trips = $this->tripOptions($driver);
        $selectedTrip = $this->validTripId($driver, $request->get('request_id'));

        return view('drms.drivers.expenses.create', compact('trips', 'selectedTrip'));
    }

    /**
     * Simpan banyak baris sekaligus. Payload: request_id (opsional),
     * items[i][category|date|amount|description|receipt].
     */
    public function store(Request $request)
    {
        $driver = $this->driverOrAbort();

        $data = $request->validate([
            'request_id'           => 'nullable|integer',
            'items'                => 'required|array|min:1|max:30',
            'items.*.category'     => 'required|in:' . implode(',', array_keys(ExpenseReport::INPUT_CATEGORIES)),
            'items.*.date'         => $this->dateRule(),
            'items.*.amount'       => 'required|numeric|min:1|max:100000000',
            'items.*.description'  => 'nullable|string|max:255',
            'items.*.receipt'      => 'nullable|image|max:5120',
        ], [
            'items.required'               => 'Isi minimal satu pengeluaran.',
            'items.*.date.before_or_equal' => 'Tanggal pengeluaran tidak boleh di masa depan.',
            'items.*.date.after_or_equal'  => $this->sinceMessage(),
            'items.*.amount.min'           => 'Nominal harus lebih dari 0.',
            'items.*.receipt.image'        => 'Foto struk harus berupa gambar.',
            'items.*.receipt.max'          => 'Ukuran foto struk maksimal 5 MB.',
        ]);

        foreach ($data['items'] as $row) {
            if ($row['category'] === 'lainnya' && trim((string) ($row['description'] ?? '')) === '') {
                return back()->withErrors('Kategori Lainnya wajib diisi keterangannya (contoh: tambal ban).')->withInput();
            }
        }

        $requestId = $this->validTripId($driver, $data['request_id'] ?? null);
        if (!empty($data['request_id']) && !$requestId) {
            return back()->withErrors('Perjalanan yang dipilih tidak valid.')->withInput();
        }

        $stored = [];
        try {
            DB::transaction(function () use ($data, $request, $driver, $requestId, &$stored) {
                foreach ($data['items'] as $i => $row) {
                    $receipt = null;
                    if ($request->hasFile("items.$i.receipt")) {
                        $receipt = ImageHelper::compressAndStore($request->file("items.$i.receipt"), 'expense_receipts') ?: null;
                        if ($receipt) $stored[] = $receipt;
                    }
                    ExpenseReport::create([
                        'driver_id'    => $driver->id,
                        'request_id'   => $requestId,
                        'report_date'  => $row['date'],
                        'category'     => $row['category'],
                        'description'  => trim((string) ($row['description'] ?? '')) ?: null,
                        'amount'       => $row['amount'],
                        'receipt_file' => $receipt,
                    ]);
                }
            });
        } catch (\Throwable $e) {
            foreach ($stored as $path) ImageHelper::deleteImage($path);
            throw $e;
        }

        $count = count($data['items']);
        return redirect()->route('drms.driver.expenses.index')
            ->with('success', "{$count} pengeluaran tersimpan. Ajukan lewat menu Reimburse kapan saja.");
    }

    public function edit(ExpenseReport $expense)
    {
        $driver = $this->driverOrAbort();
        $this->ownedOrAbort($expense, $driver);
        if (!$expense->is_editable) {
            return redirect()->route('drms.driver.expenses.index', ['tab' => 'all'])
                ->withErrors($this->lockedMessage($expense));
        }
        $trips = $this->tripOptions($driver, $expense->request_id);

        return view('drms.drivers.expenses.edit', compact('expense', 'trips'));
    }

    public function update(Request $request, ExpenseReport $expense)
    {
        $driver = $this->driverOrAbort();
        $this->ownedOrAbort($expense, $driver);
        if (!$expense->is_editable) {
            return redirect()->route('drms.driver.expenses.index', ['tab' => 'all'])
                ->withErrors($this->lockedMessage($expense));
        }

        $data = $request->validate([
            'request_id'     => 'nullable|integer',
            'category'       => 'required|in:' . implode(',', array_keys(ExpenseReport::INPUT_CATEGORIES)),
            'report_date'    => $this->dateRule(),
            'description'    => 'required_if:category,lainnya|nullable|string|max:255',
            'amount'         => 'required|numeric|min:1|max:100000000',
            'receipt'        => 'nullable|image|max:5120',
            'remove_receipt' => 'nullable|boolean',
        ], [
            'description.required_if'     => 'Kategori Lainnya wajib diisi keterangannya.',
            'report_date.before_or_equal' => 'Tanggal pengeluaran tidak boleh di masa depan.',
            'report_date.after_or_equal'  => $this->sinceMessage(),
        ]);

        $requestId = $this->validTripId($driver, $data['request_id'] ?? null);
        if (!empty($data['request_id']) && !$requestId) {
            return back()->withErrors('Perjalanan yang dipilih tidak valid.')->withInput();
        }

        $oldReceipt = $expense->receipt_file;
        $newReceipt = $oldReceipt;
        if ($request->hasFile('receipt')) {
            $newReceipt = ImageHelper::compressAndStore($request->file('receipt'), 'expense_receipts') ?: $oldReceipt;
        } elseif ($request->boolean('remove_receipt')) {
            $newReceipt = null;
        }

        $expense->update([
            'request_id'   => $requestId,
            'category'     => $data['category'],
            'report_date'  => $data['report_date'],
            'description'  => trim((string) ($data['description'] ?? '')) ?: null,
            'amount'       => $data['amount'],
            'receipt_file' => $newReceipt,
        ]);

        if ($oldReceipt && $oldReceipt !== $newReceipt) {
            ImageHelper::deleteImage($oldReceipt);
        }

        return redirect()->route('drms.driver.expenses.index')->with('success', 'Pengeluaran berhasil diperbarui.');
    }

    /** Hapus hanya selama belum diklaim (entri yang sudah diajukan tetap tersimpan untuk audit). */
    public function destroy(ExpenseReport $expense)
    {
        $driver = $this->driverOrAbort();
        $this->ownedOrAbort($expense, $driver);
        if (!$expense->is_editable) {
            return back()->withErrors($this->lockedMessage($expense));
        }

        $receipt = $expense->receipt_file;
        $expense->delete();
        if ($receipt) {
            ImageHelper::deleteImage($receipt);
        }

        return back()->with('success', 'Pengeluaran dihapus.');
    }
}
