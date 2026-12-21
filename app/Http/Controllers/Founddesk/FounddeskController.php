<?php

namespace App\Http\Controllers\Founddesk;

use App\Http\Controllers\Controller;
use App\Models\Founddesk\FounddeskCategory;
use App\Models\Founddesk\FounddeskCondition;
use App\Models\Founddesk\FounddeskDisposition;
use App\Models\Founddesk\FounddeskItem;
use App\Models\Founddesk\FounddeskLocation;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class FounddeskController extends Controller
{
    /** Status barang (lama, tidak digabung). */
    public const STATUSES = ['tersedia', 'diklaim', 'dikirim', 'diserahkan', 'kadaluarsa'];

    /**
     * Daftar barang + panel detail.
     */
    public function index(Request $request)
    {
        $query = $this->filteredQuery($request)
            ->with(['category', 'location', 'condition', 'dispositions.creator', 'dispositions.canceller']);

        $items = $query->orderBy('created_at', 'desc')->paginate(15)->withQueryString();

        $categories = FounddeskCategory::all();
        $locations = FounddeskLocation::all();
        $conditions = FounddeskCondition::all();
        $statuses = self::STATUSES;

        // Ringkasan (KPI + angka tab): mengikuti pencarian & filter, tapi tidak
        // mengikuti tab status supaya tiap status tetap punya angkanya sendiri.
        $stats = $this->filteredQuery($request, false)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();
        $stats['all'] = array_sum($stats);

        // Data panel detail (dipakai JS di halaman daftar)
        $panel = $items->getCollection()->mapWithKeys(fn ($item) => [$item->id => $this->panelData($item)]);

        return view('founddesk.founddesk_listuser', compact(
            'items', 'categories', 'locations', 'conditions', 'statuses', 'stats', 'panel'
        ));
    }

    /**
     * Form tambah barang.
     */
    public function create()
    {
        $categories = FounddeskCategory::all();
        $locations = FounddeskLocation::all();
        $conditions = FounddeskCondition::all();
        $itemCode = FounddeskItem::generateItemCode();

        return view('founddesk.founddesk_create', compact('categories', 'locations', 'conditions', 'itemCode'));
    }

    /**
     * Simpan barang baru (foto wajib; browser sudah mengompres, batas server 5 MB).
     */
    public function store(Request $request)
    {
        $request->validate([
            'photo'                 => 'required|image|max:5120',
            'name'                  => 'required|string|max:200',
            'location_id'           => 'required|exists:founddesk_locations,id',
            'found_date'            => 'required|date|before_or_equal:today',
            'found_by'              => 'nullable|string|max:100',
            'category_id'           => 'nullable|exists:founddesk_categories,id',
            'condition_id'          => 'nullable|exists:founddesk_conditions,id',
            'found_location_detail' => 'nullable|string',
            'description'           => 'nullable|string',
            'current_stock'         => 'nullable|integer|min:1',
            'unit'                  => 'nullable|string|max:50',
        ], [
            'photo.required'      => 'Foto barang wajib diunggah',
            'photo.image'         => 'File harus berupa gambar',
            'photo.max'           => 'Ukuran foto maksimal 5 MB',
            'name.required'       => 'Nama barang wajib diisi',
            'location_id.required' => 'Pilih lokasi ditemukan',
            'found_date.required' => 'Tanggal ditemukan wajib diisi',
        ]);

        $data = $request->except(['photo', '_token']);
        $data['item_code'] = FounddeskItem::generateItemCode();
        $data['created_by'] = Auth::id();
        $data['status'] = 'tersedia';
        $data['current_stock'] = $request->input('current_stock') ?: 1;
        $data['unit'] = $request->input('unit') ?: 'pcs';

        $file = $request->file('photo');
        $fileName = time() . '_' . preg_replace('/[^A-Za-z0-9._-]/', '_', $file->getClientOriginalName());
        $data['photo'] = $file->storeAs('founddesk/items', $fileName, 'private');

        FounddeskItem::create($data);

        return redirect()->route('founddesk.index')
            ->with('success', 'Barang temuan berhasil ditambahkan.');
    }

    /**
     * Hapus barang.
     */
    public function destroy($id)
    {
        $item = FounddeskItem::findOrFail($id);

        if ($item->photo && Storage::disk('private')->exists($item->photo)) {
            Storage::disk('private')->delete($item->photo);
        }

        $item->delete();

        return redirect()->route('founddesk.index')
            ->with('success', 'Barang temuan berhasil dihapus.');
    }

    /**
     * Foto barang.
     */
    public function showPhoto($id)
    {
        $item = FounddeskItem::findOrFail($id);

        if ($item->photo) {
            app(\App\Services\FileCacheService::class)->pastikanAda('private/' . $item->photo);
        }
        if (!$item->photo || !Storage::disk('private')->exists($item->photo)) {
            abort(404);
        }

        return response()->file(Storage::disk('private')->path($item->photo));
    }

    /**
     * Export CSV daftar barang (filter sama seperti index).
     */
    public function export(Request $request)
    {
        $items = $this->filteredQuery($request)
            ->with(['category', 'location', 'condition', 'dispositions'])
            ->orderBy('created_at', 'desc')
            ->get();

        $filename = 'lost-found-' . date('Y-m-d-His') . '.csv';

        return response()->stream(function () use ($items) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Kode Barang', 'Nama Barang', 'Kategori', 'Lokasi', 'Kondisi', 'Ditemukan Oleh',
                'Tanggal Ditemukan', 'Status', 'Penerima Terakhir', 'Tanggal Penyerahan']);

            foreach ($items as $item) {
                $d = $item->dispositions->where('status', '!=', 'dibatalkan')->sortByDesc('created_at')->first();
                fputcsv($out, [
                    $item->item_code,
                    $item->name,
                    $item->category->name ?? '-',
                    $item->location->name ?? '-',
                    $item->condition->name ?? '-',
                    $item->found_by ?? '-',
                    $item->found_date ? date('d/m/Y', strtotime($item->found_date)) : '-',
                    ucfirst($item->status),
                    $d->recipient_name ?? '-',
                    $d && $d->disposition_date ? date('d/m/Y', strtotime($d->disposition_date)) : '-',
                ]);
            }
            fclose($out);
        }, 200, [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"$filename\"",
        ]);
    }

    /**
     * Dashboard grafik: serah terima (disposisi berstatus "diserahkan", per disposition_date)
     * dan barang yang masih tersedia (status "tersedia", per found_date), per bulan pada tahun
     * terpilih. Filter: tahun, kategori, lokasi. Baris detail ikut dikirim ke view supaya batang
     * grafik bisa diklik dan membuka daftar barangnya (panel kanan).
     */
    public function dashboard(Request $request)
    {
        $tahunIni = (int) now()->format('Y');

        $minFound = FounddeskItem::whereNotNull('found_date')->min('found_date');
        $minSerah = FounddeskDisposition::where('status', 'diserahkan')->whereNotNull('disposition_date')->min('disposition_date');
        $awal = array_filter([
            $minFound ? (int) substr((string) $minFound, 0, 4) : null,
            $minSerah ? (int) substr((string) $minSerah, 0, 4) : null,
        ]);
        $tahunAwal = max($awal ? min($awal) : $tahunIni, 2000);
        $tahunAwal = min($tahunAwal, $tahunIni);

        $tahun = (int) $request->input('tahun', $tahunIni);
        if ($tahun < $tahunAwal || $tahun > $tahunIni) {
            $tahun = $tahunIni;
        }

        // Filter kategori & lokasi (berlaku untuk grafik, kartu, dan panel detail)
        $scope = function ($q) use ($request) {
            if ($request->filled('category_id')) {
                $q->where('category_id', $request->category_id);
            }
            if ($request->filled('location_id')) {
                $q->where('location_id', $request->location_id);
            }
            return $q;
        };

        // ---- Serah terima pada tahun terpilih
        $serah = FounddeskDisposition::with(['item.category', 'item.location'])
            ->where('status', 'diserahkan')
            ->whereYear('disposition_date', $tahun)
            ->whereHas('item', fn ($q) => $scope($q))
            ->orderBy('disposition_date')
            ->get();

        // ---- Barang yang masih tersedia, menurut bulan ditemukan pada tahun terpilih
        $sedia = $scope(FounddeskItem::query())
            ->with(['category', 'location'])
            ->where('status', 'tersedia')
            ->whereYear('found_date', $tahun)
            ->orderBy('found_date')
            ->get();

        $rows = [];
        $serahBulanan = $tersediaBulanan = array_fill(0, 12, 0);

        foreach ($serah as $d) {
            $m = (int) $d->disposition_date->format('n');
            $serahBulanan[$m - 1]++;
            $rows[] = [
                's'        => 'serah',
                'm'        => $m,
                'tgl'      => $d->disposition_date->format('Y-m-d'),
                'no'       => $d->disposition_no,
                'kode'     => $d->item->item_code ?? '-',
                'nama'     => $d->item->name ?? '-',
                'kat'      => $d->item->category->name ?? 'Tanpa data',
                'lok'      => $d->item->location->name ?? 'Tanpa data',
                'penerima' => $d->recipient_name,
                'url'      => route('founddesk.disposition.show', $d->id),
            ];
        }

        foreach ($sedia as $i) {
            $m = (int) $i->found_date->format('n');
            $tersediaBulanan[$m - 1]++;
            $rows[] = [
                's'        => 'sedia',
                'm'        => $m,
                'tgl'      => $i->found_date->format('Y-m-d'),
                'no'       => null,
                'kode'     => $i->item_code,
                'nama'     => $i->name,
                'kat'      => $i->category->name ?? 'Tanpa data',
                'lok'      => $i->location->name ?? 'Tanpa data',
                'penerima' => null,
                'url'      => route('founddesk.index', ['search' => $i->item_code, 'status' => 'tersedia']),
            ];
        }

        // ---- Kartu ringkasan (ikut filter kategori & lokasi)
        $totalSerahTahun  = $serah->count();
        $tersediaSekarang = $scope(FounddeskItem::query())->where('status', 'tersedia')->count();
        $serahBulanIni    = FounddeskDisposition::where('status', 'diserahkan')
            ->whereYear('disposition_date', $tahunIni)
            ->whereMonth('disposition_date', (int) now()->format('n'))
            ->whereHas('item', fn ($q) => $scope($q))
            ->count();

        $labels       = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        $pilihanTahun = range($tahunIni, $tahunAwal);
        $categories   = FounddeskCategory::all();
        $locations    = FounddeskLocation::all();

        return view('founddesk.founddesk_dashboard', compact(
            'tahun', 'tahunIni', 'pilihanTahun', 'labels', 'rows', 'categories', 'locations',
            'serahBulanan', 'tersediaBulanan',
            'totalSerahTahun', 'tersediaSekarang', 'serahBulanIni'
        ));
    }

    /**
     * Rekap bulanan.
     */
    public function rekap(Request $request)
    {
        $rekap = $this->rekapData($request);

        $months = [];
        $yms = FounddeskItem::whereNotNull('found_date')
            ->selectRaw("DATE_FORMAT(found_date, '%Y-%m') as ym")
            ->groupBy('ym')->orderByDesc('ym')->pluck('ym')->all();
        $yms = array_unique(array_merge([now()->format('Y-m'), $rekap['month']], $yms));
        rsort($yms);
        foreach ($yms as $ym) {
            $months[$ym] = Carbon::createFromFormat('Y-m-d', $ym . '-01')->locale('id')->translatedFormat('F Y');
        }

        $categories = FounddeskCategory::all();
        $locations = FounddeskLocation::all();

        return view('founddesk.founddesk_rekap', compact('rekap', 'months', 'categories', 'locations'));
    }

    /**
     * Export CSV rekap bulanan.
     */
    public function rekapExport(Request $request)
    {
        $rekap = $this->rekapData($request);
        $filename = 'rekap-founddesk-' . $rekap['month'] . '.csv';

        return response()->stream(function () use ($rekap) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Kode Barang', 'Nama Barang', 'Kategori', 'Lokasi', 'Tanggal Ditemukan', 'Status',
                'Penerima', 'Tanggal Penyerahan', 'Petugas']);

            foreach ($rekap['items'] as $item) {
                $d = $item->dispositions->where('status', 'diserahkan')->sortByDesc('created_at')->first();
                fputcsv($out, [
                    $item->item_code,
                    $item->name,
                    $item->category->name ?? '-',
                    $item->location->name ?? '-',
                    $item->found_date ? date('d/m/Y', strtotime($item->found_date)) : '-',
                    ucfirst($item->status),
                    $d->recipient_name ?? '-',
                    $d && $d->disposition_date ? date('d/m/Y', strtotime($d->disposition_date)) : '-',
                    $d->creator->name ?? '-',
                ]);
            }
            fclose($out);
        }, 200, [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"$filename\"",
        ]);
    }

    // ---------------------------------------------------------------------
    // Helper
    // ---------------------------------------------------------------------

    /** Query dengan filter daftar (dipakai index, export & ringkasan). */
    private function filteredQuery(Request $request, bool $withStatus = true)
    {
        $query = FounddeskItem::query();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('item_code', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%")
                    ->orWhere('found_by', 'like', "%{$search}%");
            });
        }
        $filters = ['category_id', 'location_id', 'condition_id'];
        if ($withStatus) {
            array_unshift($filters, 'status');
        }
        foreach ($filters as $f) {
            if ($request->filled($f)) {
                $query->where($f, $request->input($f));
            }
        }
        if ($request->filled('found_date_from')) {
            $query->whereDate('found_date', '>=', $request->found_date_from);
        }
        if ($request->filled('found_date_to')) {
            $query->whereDate('found_date', '<=', $request->found_date_to);
        }

        return $query;
    }

    /** Data rekap satu bulan. */
    private function rekapData(Request $request): array
    {
        $month = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) $request->month) ? $request->month : now()->format('Y-m');
        $start = Carbon::createFromFormat('Y-m-d', $month . '-01')->startOfMonth();
        $end = $start->copy()->endOfMonth();

        $scope = function ($q) use ($request) {
            if ($request->filled('location_id')) {
                $q->where('location_id', $request->location_id);
            }
            if ($request->filled('category_id')) {
                $q->where('category_id', $request->category_id);
            }
            return $q;
        };

        $items = $scope(FounddeskItem::query())
            ->with(['location', 'category', 'dispositions.creator'])
            ->whereBetween('found_date', [$start->toDateString(), $end->toDateString()])
            ->orderBy('found_date')
            ->get();

        $group = function ($relation) use ($items) {
            return $items->groupBy(fn ($i) => $i->{$relation}->name ?? 'Tanpa data')
                ->map(function ($g, $name) {
                    $handed = $g->where('status', 'diserahkan')->count();
                    return ['name' => $name, 'total' => $g->count(), 'handed' => $handed, 'stored' => $g->count() - $handed];
                })->sortByDesc('total')->values();
        };

        $handed = $items->where('status', 'diserahkan')->count();

        $dispositions = FounddeskDisposition::with(['item', 'creator'])
            ->where('status', 'diserahkan')
            ->whereBetween('disposition_date', [$start->toDateString(), $end->toDateString()])
            ->whereHas('item', fn ($q) => $scope($q))
            ->orderBy('disposition_date')
            ->get();

        return [
            'month'        => $month,
            'items'        => $items,
            'total'        => $items->count(),
            'handed'       => $handed,
            'stored'       => $items->count() - $handed,
            'by_location'  => $group('location'),
            'by_category'  => $group('category'),
            'dispositions' => $dispositions,
        ];
    }

    /** Data satu barang untuk panel detail + riwayat. */
    private function panelData(FounddeskItem $item): array
    {
        $fmt = fn ($d) => $d ? Carbon::parse($d)->locale('id')->translatedFormat('d M Y') : '-';

        $disps = $item->dispositions->sortBy('created_at')->values();
        $active = $disps->where('status', 'diserahkan')->last();

        $log = [
            ['t' => 'Ditemukan', 's' => trim(($item->found_by ?: '-') . ', ' . $fmt($item->found_date)), 'bad' => false],
            ['t' => 'Masuk penyimpanan GA', 's' => $fmt($item->created_at), 'bad' => false],
        ];
        foreach ($disps as $d) {
            $log[] = [
                't'   => 'Diserahkan kepada ' . $d->recipient_name,
                's'   => trim(($d->creator->name ?? '-') . ', ' . $fmt($d->disposition_date)),
                'bad' => false,
            ];
            if ($d->status === 'dibatalkan') {
                $who = $d->canceller->name ?? '-';
                $log[] = [
                    't'   => 'Penyerahan dibatalkan',
                    's'   => ($d->cancel_reason ? 'Alasan: ' . $d->cancel_reason . '. ' : '') . $who . ', ' . $fmt($d->cancelled_at ?? $d->updated_at),
                    'bad' => true,
                ];
                $log[] = ['t' => 'Kembali ke penyimpanan GA', 's' => $fmt($d->cancelled_at ?? $d->updated_at), 'bad' => false];
            }
        }

        return [
            'id'              => $item->id,
            'code'            => $item->item_code,
            'name'            => $item->name,
            'status'          => $item->status,
            'status_label'    => ucfirst($item->status),
            'category'        => $item->category->name ?? '-',
            'location'        => $item->location->name ?? '-',
            'location_detail' => $item->found_location_detail ?: null,
            'found_date'      => $fmt($item->found_date),
            'found_by'        => $item->found_by ?: '-',
            'condition'       => $item->condition->name ?? '-',
            'description'     => $item->description ?: '-',
            'stock'           => $item->current_stock . ' ' . ($item->unit ?: 'pcs'),
            'photo'           => $item->photo ? route('founddesk.photo', $item->id) : null,
            'can_handover'    => $item->status === 'tersedia' && $item->current_stock > 0,
            'handover_url'    => route('founddesk.disposition.create', ['item_id' => $item->id]),
            'can_cancel'      => (bool) $active,
            'cancel_url'      => $active ? route('founddesk.disposition.cancel', $active->id) : null,
            'recipient'       => $active ? [
                'name'       => $active->recipient_name,
                'id'         => $active->recipient_id ?: '-',
                'contact'    => $active->recipient_contact ?: '-',
                'date'       => $fmt($active->disposition_date),
                'detail_url' => route('founddesk.disposition.show', $active->id),
            ] : null,
            'handover_photos' => $disps->filter(fn ($d) => $d->handover_photo)->map(fn ($d) => [
                'url'     => route('founddesk.disposition.photo', [$d->id, 'handover']),
                'caption' => $d->recipient_name . ', ' . $fmt($d->disposition_date) . ($d->status === 'dibatalkan' ? ' (dibatalkan)' : ''),
            ])->values(),
            'log'             => $log,
            'pending'         => $item->status === 'tersedia',
        ];
    }
}