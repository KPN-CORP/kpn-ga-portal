<?php

namespace App\Http\Controllers\Work;

use App\Exports\WorkReportsExport;
use App\Http\Controllers\Controller;
use App\Models\Work\WorkReport;
use App\Models\help_m\HelpLampiran;
use App\Services\WorkReportHelpdeskException;
use App\Services\WorkReportHelpdeskSync;
use Illuminate\Validation\ValidationException;
use App\Models\Work\WorkReportCategory;
use App\Models\Work\WorkReportCount;
use App\Models\Work\WorkReportTarget;
use App\Models\Work\WorkReportLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;

class WorkReportController extends Controller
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
        $month = $request->get('month', now()->format('Y-m'));
        $categoryId = $request->get('category_id');
        $location = $request->get('location');

        $startDate = \Carbon\Carbon::parse($month)->startOfMonth();
        $endDate = \Carbon\Carbon::parse($month)->endOfMonth();

        $query = WorkReport::with(['category', 'creator', 'tiket'])
            ->where('report_date', '<=', $endDate)
            ->whereRaw('COALESCE(report_date_end, report_date) >= ?', [$startDate->toDateString()]);

        if ($categoryId) {
            $query->where('category_id', $categoryId);
        }
        if ($location) {
            $query->where('location', 'LIKE', '%' . $location . '%');
        }

        $reports = $query->orderBy('report_date', 'desc')
                         ->orderBy('start_time', 'desc')
                         ->get();

        // Pilihan tahun: tahun yang ada datanya + tahun berjalan + tahun yang sedang dipilih
        $years = WorkReport::selectRaw('YEAR(report_date) as y')
            ->distinct()
            ->pluck('y')
            ->push(now()->year, $startDate->year)
            ->map(fn ($y) => (int) $y)
            ->unique()
            ->sortDesc()
            ->values();

        $categories = WorkReportCategory::orderBy('name')->get();

        return view('work-reports.index', compact('reports', 'month', 'years', 'categories', 'categoryId', 'location'));
    }

    public function create()
    {
        // Kategori "Input angka" diisi lewat Input Harian, jadi tidak bisa dipilih di sini
        $categories = WorkReportCategory::where('input_angka', false)->orderBy('name')->get();

        // Tiket helpdesk (ON_PROCESS) yang ditangani user ini (full akses: semua tiket) -> bisa dipilih untuk diambil datanya
        $tikets = WorkReportHelpdeskSync::tiketUntukUser(Auth::user());
        $bantuSemua = WorkReportHelpdeskSync::bisaBantuSemua(Auth::user());
        $pelId = WorkReportHelpdeskSync::pelangganId(Auth::user());
        $catByName = $categories->keyBy(function ($c) {
            return mb_strtolower(trim($c->name));
        });

        $tiketData = $tikets->map(function ($t) use ($catByName) {
            $foto = WorkReportHelpdeskSync::fotoPertama($t);
            $katNama = optional($t->kategori)->nama;
            $match = $katNama ? $catByName->get(mb_strtolower(trim($katNama))) : null;

            return [
                'id'          => $t->id,
                'nomor'       => $t->nomor_tiket,
                'judul'       => $t->judul,
                'deskripsi'   => $t->deskripsi,
                'kategori'    => $katNama,
                'pic'         => optional($t->ditugaskanKe)->nama_lengkap,
                'category_id' => $match ? $match->id : null,
                'foto_url'    => $foto ? route('help.proses.lampiran.preview', $foto->id) : null,
            ];
        })->values();

        $selectedTiket = old('help_tiket_id', request('tiket'));

        $bisaTiketLama = Auth::user()->canImportOldTiket();

        return view('work-reports.create', compact('categories', 'tikets', 'tiketData', 'selectedTiket', 'bantuSemua', 'pelId', 'bisaTiketLama'));
    }

    /** Pencarian tiket lama (DONE/CLOSED, belum punya laporan). Khusus user dengan akses work_tiket_lama. */
    public function tiketLamaCari(Request $request)
    {
        $this->pastikanBisaTiketLama();

        $q = trim((string) $request->get('q'));
        $query = WorkReportHelpdeskSync::tiketLamaQuery()->with(['ditugaskanKe']);

        if ($q !== '') {
            $query->where(function ($w) use ($q) {
                $w->where('nomor_tiket', 'LIKE', '%' . $q . '%')
                  ->orWhere('judul', 'LIKE', '%' . $q . '%');
            });
        }

        $rows = $query->orderByDesc('id')->limit(30)->get()->map(function ($t) {
            return [
                'id'     => (int) $t->id,
                'nomor'  => $t->nomor_tiket,
                'judul'  => $t->judul,
                'status' => $t->status,
                'pic'    => optional($t->ditugaskanKe)->nama_lengkap,
                'tgl'    => optional($t->diselesaikan_pada ?? $t->ditutup_pada ?? $t->created_at)->isoFormat('D MMM Y'),
            ];
        })->values();

        return response()->json($rows);
    }

    /** Detail satu tiket lama untuk mengisi form + pratinjau foto. */
    public function tiketLamaDetail($id)
    {
        $this->pastikanBisaTiketLama();

        $t = WorkReportHelpdeskSync::ambilTiketLamaValid($id);
        if (!$t) {
            return response()->json(['message' => 'Tiket tidak ditemukan, belum selesai, atau sudah punya laporan.'], 404);
        }
        $t->load(['kategori', 'lampiran', 'ditugaskanKe']);

        $catByName = WorkReportCategory::where('input_angka', false)->get()->keyBy(function ($c) {
            return mb_strtolower(trim($c->name));
        });
        $katNama = optional($t->kategori)->nama;
        $match   = $katNama ? $catByName->get(mb_strtolower(trim($katNama))) : null;

        // Waktu: mulai = diproses (atau dibuat), selesai = diselesaikan (atau ditutup)
        $mulai   = $t->diproses_pada ?? $t->created_at;
        $selesai = $t->diselesaikan_pada ?? $t->ditutup_pada ?? $mulai;
        if ($selesai->lt($mulai)) {
            $selesai = $mulai->copy();
        }

        $fotoAwalPath = WorkReportHelpdeskSync::rujukFotoPertama($t);
        $fotoHasil = WorkReportHelpdeskSync::fotoHasil($t)->map(function ($f) {
            return ['id' => $f['id'], 'url' => route('private.storage', $f['path'])];
        })->values();

        return response()->json([
            'id'          => (int) $t->id,
            'nomor'       => $t->nomor_tiket,
            'judul'       => $t->judul,
            'status'      => $t->status,
            'kategori'    => $katNama,
            'pic'         => optional($t->ditugaskanKe)->nama_lengkap,
            'category_id' => $match ? $match->id : null,
            'deskripsi'   => trim($t->catatan_penyelesaian ?: trim($t->judul . "\n" . $t->deskripsi)),
            'tgl_mulai'   => $mulai->format('Y-m-d'),
            'tgl_selesai' => $selesai->isSameDay($mulai) ? '' : $selesai->format('Y-m-d'),
            'jam_mulai'   => $mulai->format('H:i'),
            'jam_selesai' => $selesai->format('H:i'),
            'foto_awal'   => $fotoAwalPath ? route('private.storage', $fotoAwalPath) : null,
            'foto_hasil'  => $fotoHasil,
        ]);
    }

    private function pastikanBisaTiketLama()
    {
        if (!Auth::user()->canImportOldTiket()) {
            abort(403, 'Anda tidak memiliki akses memasukkan tiket lama ke laporan pekerjaan.');
        }
    }

    /** Kategori harus ada dan bukan "Input angka" (kecuali $kecualiId: kategori lama laporan yang sedang diedit). */
    private function kategoriLaporanRule($kecualiId = null)
    {
        return function ($attribute, $value, $fail) use ($kecualiId) {
            $kategori = is_scalar($value) ? WorkReportCategory::find($value) : null;
            if (!$kategori) {
                $fail('Kategori tidak ditemukan.');
            } elseif ($kategori->input_angka && $kategori->id != $kecualiId) {
                $fail('Kategori ini diisi lewat menu Input Harian, bukan laporan.');
            }
        };
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'help_tiket_id' => 'nullable|integer',
            'tiket_lama_id' => 'nullable|integer',
            'tiket_lama_foto_selesai' => 'nullable|integer',
            'category_id'   => ['required', $this->kategoriLaporanRule()],
            'photo_before'  => 'nullable|image|max:50000',
            'photo_after'   => 'nullable|image|max:50000',
            'floor'         => 'required|string|max:50',
            'location'      => 'required|string|max:100',
            'report_date'   => 'required|date',
            'report_date_end' => 'nullable|date|after_or_equal:report_date',
            'start_time'    => 'required',
            'end_time'      => $this->endTimeRules($request),
            'description'   => 'required|string',
        ]);

        // Tiket helpdesk (opsional): harus milik PIC yang login & masih ON_PROCESS
        $tiket = null;
        if (!empty($validated['help_tiket_id'])) {
            $tiket = WorkReportHelpdeskSync::ambilTiketValid($validated['help_tiket_id'], Auth::user());
            if (!$tiket) {
                throw ValidationException::withMessages([
                    'help_tiket_id' => 'Tiket tidak ditemukan, bukan tanggung jawab Anda, atau statusnya bukan ON_PROCESS.',
                ]);
            }
        }

        // Tiket lama (opsional, khusus akses work_tiket_lama): tiket DONE/CLOSED yang belum punya laporan.
        // Tiketnya TIDAK diubah; hanya laporan baru yang tertaut lewat help_tiket_id.
        $tiketLama = null;
        if (!empty($validated['tiket_lama_id'])) {
            $this->pastikanBisaTiketLama();
            if ($tiket) {
                throw ValidationException::withMessages([
                    'tiket_lama_id' => 'Pilih salah satu: tiket ON_PROCESS atau tiket lama, tidak keduanya.',
                ]);
            }
            $tiketLama = WorkReportHelpdeskSync::ambilTiketLamaValid($validated['tiket_lama_id']);
            if (!$tiketLama) {
                throw ValidationException::withMessages([
                    'tiket_lama_id' => 'Tiket lama tidak ditemukan, belum selesai, atau sudah punya laporan.',
                ]);
            }
        }

        $data = $validated;
        unset($data['tiket_lama_id'], $data['tiket_lama_foto_selesai']);
        $data['help_tiket_id']   = $tiket ? $tiket->id : ($tiketLama ? $tiketLama->id : null);
        $data['report_date_end'] = $this->normalizeEndDate($data);
        // Tiket lama: pembuat laporan = PIC asli tiket (kalau terhubung ke user), selain itu user yang login
        $data['created_by'] = $tiketLama
            ? (optional(optional($tiketLama->ditugaskanKe)->user)->id ?: Auth::id())
            : Auth::id();

        // Foto progres: upload sendiri, kalau kosong & ada tiket -> pakai foto pertama dari tiket
        $fotoBeforeDariTiket = false;
        $data['photo_before'] = $this->compressAndStoreImage($request->file('photo_before'));
        if (!$data['photo_before'] && ($tiket || $tiketLama)) {
            $data['photo_before'] = WorkReportHelpdeskSync::rujukFotoPertama($tiket ?: $tiketLama);
            $fotoBeforeDariTiket  = (bool) $data['photo_before'];
        }
        $data['photo_after']  = $this->compressAndStoreImage($request->file('photo_after'));
        // Tiket lama: kalau tidak unggah foto selesai, boleh pakai salah satu foto hasil milik tiket (file dipakai bersama)
        if (!$data['photo_after'] && $tiketLama && !empty($validated['tiket_lama_foto_selesai'])) {
            $pilihan = WorkReportHelpdeskSync::fotoHasil($tiketLama)->firstWhere('id', (int) $validated['tiket_lama_foto_selesai']);
            $data['photo_after'] = $pilihan ? $pilihan['path'] : null;
        }

        try {
            $report = DB::transaction(function () use ($data, $tiket, $tiketLama, $fotoBeforeDariTiket) {
                $report = WorkReport::create($data);

                WorkReportLog::create([
                    'work_report_id' => $report->id,
                    'user_id'        => Auth::id(),
                    'action'         => 'created',
                    'new_data'       => $tiketLama
                        ? array_merge($report->toArray(), ['imported_from_old_ticket' => $tiketLama->nomor_tiket])
                        : $report->toArray(),
                ]);

                // Kirim balik ke helpdesk: data + foto, lalu langsung CLOSED
                if ($tiket) {
                    $fotoBaru = [];
                    if ($report->photo_before && !$fotoBeforeDariTiket) {
                        $fotoBaru[] = ['path' => $report->photo_before, 'label' => 'progres'];
                    }
                    if ($report->photo_after) {
                        $fotoBaru[] = ['path' => $report->photo_after, 'label' => 'selesai'];
                    }
                    WorkReportHelpdeskSync::selesaikanDanTutup($report, $tiket, Auth::user(), $fotoBaru);
                }

                return $report;
            });
        } catch (\Throwable $e) {
            // Transaksi gagal -> hapus file yang baru dibuat (file tiket / file yang dipakai bersama tidak ikut terhapus)
            $this->hapusFileJikaTidakDipakai($data['photo_before'] ?? null);
            $this->hapusFileJikaTidakDipakai($data['photo_after'] ?? null);

            if ($e instanceof WorkReportHelpdeskException) {
                throw ValidationException::withMessages(['help_tiket_id' => $e->getMessage()]);
            }
            throw $e;
        }

        // ========== TAMBAHAN UNTUK AJAX ==========
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'redirect' => route('work-reports.index')
            ]);
        }

        return redirect()->route('work-reports.index')
                         ->with('success', $tiket
                            ? 'Laporan berhasil ditambahkan dan tiket ' . $tiket->nomor_tiket . ' otomatis ditutup.'
                            : ($tiketLama
                                ? 'Laporan berhasil ditambahkan dari tiket lama ' . $tiketLama->nomor_tiket . ' (tiket tidak diubah).'
                                : 'Laporan berhasil ditambahkan.'));
    }

    public function edit(WorkReport $workReport)
    {
        if (!$workReport->canBeModifiedBy(Auth::user())) {
            abort(403, 'Laporan tidak dapat diedit karena sudah melewati 12 jam atau Anda bukan pembuat.');
        }

        // Kategori "Input angka" disembunyikan, kecuali kategori laporan ini sendiri
        $categories = WorkReportCategory::where('input_angka', false)
            ->orWhere('id', $workReport->category_id)
            ->orderBy('name')->get();
        return view('work-reports.edit', compact('workReport', 'categories'));
    }

    public function update(Request $request, WorkReport $workReport)
    {
        if (!$workReport->canBeModifiedBy(Auth::user())) {
            abort(403, 'Laporan tidak dapat diubah karena sudah melewati 12 jam atau Anda bukan pembuat.');
        }

        $validated = $request->validate([
            'category_id'   => ['required', $this->kategoriLaporanRule($workReport->category_id)],
            'photo_before'  => 'nullable|image|max:50000',
            'photo_after'   => 'nullable|image|max:50000',
            'floor'         => 'required|string|max:50',
            'location'      => 'required|string|max:100',
            'report_date'   => 'required|date',
            'report_date_end' => 'nullable|date|after_or_equal:report_date',
            'start_time'    => 'required',
            'end_time'      => $this->endTimeRules($request),
            'description'   => 'required|string',
        ]);

        $oldData = $workReport->toArray();
        $data    = $validated;
        $data['report_date_end'] = $this->normalizeEndDate($data);

        $fotoLama = [];

        if ($request->hasFile('photo_before')) {
            $baru = $this->compressAndStoreImage($request->file('photo_before'));
            $data['photo_before'] = $baru ?: $workReport->photo_before;
            if ($baru) {
                $fotoLama[] = $workReport->photo_before;
            }
        } else {
            $data['photo_before'] = $workReport->photo_before;
        }

        if ($request->hasFile('photo_after')) {
            $baru = $this->compressAndStoreImage($request->file('photo_after'));
            $data['photo_after'] = $baru ?: $workReport->photo_after;
            if ($baru) {
                $fotoLama[] = $workReport->photo_after;
            }
        } else {
            $data['photo_after'] = $workReport->photo_after;
        }

        $workReport->update($data);

        // File lama dihapus hanya jika tidak dipakai tiket helpdesk / laporan lain
        foreach ($fotoLama as $lama) {
            $this->hapusFileJikaTidakDipakai($lama);
        }

        WorkReportLog::create([
            'work_report_id' => $workReport->id,
            'user_id'        => Auth::id(),
            'action'         => 'updated',
            'old_data'       => $oldData,
            'new_data'       => $workReport->fresh()->toArray(),
        ]);

        // ========== TAMBAHAN UNTUK AJAX ==========
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'redirect' => route('work-reports.index')
            ]);
        }

        return redirect()->route('work-reports.index')
                         ->with('success', 'Laporan berhasil diperbarui.');
    }

    /**
     * Hapus file foto hanya bila TIDAK dipakai lampiran tiket helpdesk dan TIDAK dipakai laporan lain.
     * (File dipakai bersama antara laporan & tiket, jadi tidak boleh asal dihapus.)
     */
    private function hapusFileJikaTidakDipakai($path)
    {
        if (!$path || !Storage::disk('private')->exists($path)) {
            return;
        }
        if (HelpLampiran::where('path_file', $path)->exists()) {
            return;
        }
        $dipakaiLaporan = WorkReport::where(function ($q) use ($path) {
            $q->where('photo_before', $path)->orWhere('photo_after', $path);
        })->exists();
        if ($dipakaiLaporan) {
            return;
        }
        Storage::disk('private')->delete($path);
    }

    /**
     * Aturan jam selesai.
     * - Pekerjaan 1 hari (tanggal selesai kosong / sama): jam selesai harus setelah jam mulai.
     * - Pekerjaan lintas hari (tanggal selesai > tanggal mulai): jam selesai bebas,
     *   karena tanggalnya sudah berbeda (mis. 22.11 -> 06.21 hari berikutnya).
     */
    private function endTimeRules(Request $request): array
    {
        $start = strtotime((string) $request->input('report_date'));
        $end   = strtotime((string) $request->input('report_date_end'));

        if ($start && $end && $end > $start) {
            return ['required'];
        }
        return ['required', 'after:start_time'];
    }

    /** Tanggal selesai kosong atau sama dengan tanggal mulai dianggap 1 hari (null). */
    private function normalizeEndDate(array $data)
    {
        $end = $data['report_date_end'] ?? null;
        if (!$end || $end === $data['report_date']) {
            return null;
        }
        return $end;
    }

    public function destroy(WorkReport $workReport)
    {
        if (!$workReport->canBeModifiedBy(Auth::user())) {
            abort(403, 'Laporan tidak dapat dihapus karena sudah melewati 12 jam atau Anda bukan pembuat.');
        }

        $oldData = $workReport->toArray();

        DB::transaction(function () use ($workReport, $oldData) {
            WorkReportLog::create([
                'work_report_id' => $workReport->id,
                'user_id'        => Auth::id(),
                'action'         => 'deleted',
                'old_data'       => $oldData,
            ]);
            $workReport->delete();
        });

        // Foto dihapus setelah laporan terhapus, dan hanya jika tidak dipakai tiket helpdesk / laporan lain
        $this->hapusFileJikaTidakDipakai($oldData['photo_before'] ?? null);
        $this->hapusFileJikaTidakDipakai($oldData['photo_after'] ?? null);

        return redirect()->route('work-reports.index')
                         ->with('success', 'Laporan dihapus.');
    }

    public function export(Request $request)
    {
        $month = $request->get('month', now()->format('Y-m'));
        $categoryId = $request->get('category_id');
        $location = $request->get('location');

        $fileName = 'laporan_pekerjaan_' . $month . '.xlsx';
        if ($categoryId) {
            $fileName = 'laporan_' . $month . '_kategori_' . $categoryId . '.xlsx';
        }
        if ($location) {
            $fileName = 'laporan_' . $month . '_lokasi_' . $location . '.xlsx';
        }

        $export = new WorkReportsExport($month, $categoryId, $location);

        // Foto yang salinan Cloud-nya sudah dihapus diambil dulu dari Local supaya ikut di Excel
        app(\App\Services\FileCacheService::class)->pastikanSemuaAda(
            $export->collection()->flatMap(fn ($r) => [$r->photo_before, $r->photo_after])
                ->filter()->unique()->map(fn ($p) => 'private/' . $p)
        );

        return Excel::download($export, $fileName);
    }

    private function compressAndStoreImage($file)
    {
        if (!$file) {
            return null;
        }

        try {
            $imgInfo = getimagesize($file);
            if (!$imgInfo) {
                return null;
            }

            switch ($imgInfo[2]) {
                case IMAGETYPE_JPEG:
                    $src = imagecreatefromjpeg($file);
                    break;
                case IMAGETYPE_PNG:
                    $src = imagecreatefrompng($file);
                    break;
                case IMAGETYPE_GIF:
                    $src = imagecreatefromgif($file);
                    break;
                default:
                    return null;
            }

            $width = imagesx($src);
            $height = imagesy($src);
            $maxWidth = 1200;

            if ($width > $maxWidth) {
                $newWidth = $maxWidth;
                $newHeight = ($maxWidth / $width) * $height;
                $dst = imagecreatetruecolor($newWidth, $newHeight);
                imagecopyresampled($dst, $src, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
                imagedestroy($src);
                $src = $dst;
            }

            $filename = 'work_report/' . uniqid() . '.jpg';
            $fullPath = storage_path('app/private/' . $filename);
            $dir = dirname($fullPath);
            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
            imagejpeg($src, $fullPath, 75);
            imagedestroy($src);

            return $filename;
        } catch (\Exception $e) {
            return null;
        }
    }

    public function chart(Request $request)
    {
        $view = $request->get('view', 'month'); // 'month' atau 'year'
        $month = $request->get('month', now()->format('Y-m'));
        $year = $request->get('year', now()->format('Y'));
        $categoryId = $request->get('category_id');
        $location = $request->get('location');
        // 'count' = grafik jumlah laporan (lama), 'target' = grafik realisasi vs target
        $chartType = $request->get('chart_type') === 'target' ? 'target' : 'count';

        if ($view === 'year') {
            $startDate = \Carbon\Carbon::createFromDate($year, 1, 1)->startOfYear();
            $endDate = \Carbon\Carbon::createFromDate($year, 1, 1)->endOfYear();
        } else {
            $startDate = \Carbon\Carbon::parse($month)->startOfMonth();
            $endDate = \Carbon\Carbon::parse($month)->endOfMonth();
        }

        $query = WorkReport::with(['category', 'creator'])
            ->whereBetween('report_date', [$startDate, $endDate]);

        if ($categoryId) {
            $query->where('category_id', $categoryId);
        }
        if ($location) {
            $query->where('location', 'LIKE', '%' . $location . '%');
        }

        $reports = $query->get();

        // Statistik per kategori
        $categoryStats = $reports->groupBy('category_id')->map(function ($items) {
            return $items->count();
        });

        // Ambil semua kategori untuk filter dan grafik
        $categories = WorkReportCategory::orderBy('name')->get();
        $chartLabels = $categories->pluck('name')->toArray();

        // Realisasi dari Input Harian (angka) ikut dijumlahkan di grafik Realisasi vs Target.
        // Angka tidak punya lokasi, jadi tidak dihitung saat filter lokasi dipakai.
        $counts = collect();
        if ($chartType === 'target' && !$location) {
            $counts = WorkReportCount::with(['category', 'updater'])
                ->whereBetween('count_date', [$startDate->toDateString(), $endDate->toDateString()])
                ->when($categoryId, fn ($q) => $q->where('category_id', $categoryId))
                ->get();
        }
        $countStats = $counts->groupBy('category_id')->map(fn ($items) => $items->sum('qty'));

        $chartData = [];
        foreach ($categories as $cat) {
            $chartData[] = $categoryStats->get($cat->id, 0) + $countStats->get($cat->id, 0);
        }

        // Target (hanya dipakai saat chart_type = target). Target disimpan per tahun;
        // tampilan bulanan memakai target tahunan / 12. Null = belum ada target.
        $targetYear = $view === 'year' ? (int) $year : (int) $startDate->format('Y');
        $targetsByCategory = WorkReportTarget::where('year', $targetYear)->pluck('target', 'category_id');
        $targetDivisor = $view === 'year' ? 1 : 12;
        $targetData = [];
        foreach ($categories as $cat) {
            $t = $targetsByCategory->get($cat->id);
            $targetData[] = $t === null ? null : round($t / $targetDivisor, 1);
        }

        // Data detail untuk panel kanan saat grafik diklik (laporan pada periode & filter yang sedang tampil)
        $categoryIds = $categories->pluck('id')->map(fn ($id) => (int) $id)->values()->all();
        $reportRows = $reports->sortByDesc('report_date')->values()->map(function ($r) {
            $mulai = $r->getRawOriginal('start_time');
            $selesai = $r->getRawOriginal('end_time');
            return [
                'id'        => (int) $r->id,
                'cid'       => (int) $r->category_id,
                'kategori'  => optional($r->category)->name ?? '-',
                'foto_progres' => $r->photo_before ? route('private.storage', $r->photo_before) : null,
                'foto_selesai' => $r->photo_after ? route('private.storage', $r->photo_after) : null,
                'lantai'    => (string) $r->floor,
                'lok'       => (string) $r->location,
                'dibuat'    => optional($r->created_at)->isoFormat('D MMM Y, HH:mm'),
                'edit'      => $r->canBeModifiedBy(auth()->user()) ? route('work-reports.edit', $r) : null,
                'tgl'       => $r->report_date->format('Y-m-d'),
                'tgl_label' => $r->report_date->isoFormat('D MMM Y'),
                'jam'       => $r->is_multi_day ? $r->time_label : ($mulai ? substr($mulai, 0, 5) . ($selesai ? ' - ' . substr($selesai, 0, 5) : '') : ''),
                'lokasi'    => implode(' · ', array_filter([(string) $r->floor, (string) $r->location])),
                'desk'      => (string) $r->description,
                'oleh'      => optional($r->creator)->name ?? '-',
            ];
        })->concat($counts->map(fn ($c) => [
            'id'        => -(int) $c->id, // minus = baris Input Harian, agar tidak bentrok dengan id laporan
            'cid'       => (int) $c->category_id,
            'jumlah'    => $c->qty,
            'tgl'       => $c->count_date->format('Y-m-d'),
            'tgl_label' => $c->count_date->isoFormat('D MMM Y'),
            'jam'       => '',
            'lokasi'    => 'Jumlah: ' . $c->qty,
            'desk'      => (string) ($c->note ?: 'Input harian'),
            'oleh'      => optional($c->updater)->name ?? '-',
        ]))->sortByDesc('tgl')->values()->all();

        // Statistik harian
        $dailyStats = $reports->groupBy(function ($item) {
            return $item->report_date->format('Y-m-d');
        })->map(function ($items) {
            return $items->count();
        })->sortKeys();

        $dailyLabels = $dailyStats->keys()->map(function ($date) {
            return \Carbon\Carbon::parse($date)->isoFormat('D MMM');
        })->toArray();
        $dailyData = $dailyStats->values()->toArray();

        // Data untuk filter bulan
        $months = collect();
        for ($i = 0; $i < 12; $i++) {
            $date = now()->subMonths($i);
            $months->put($date->format('Y-m'), $date->isoFormat('MMMM Y'));
        }

        // Data untuk filter tahun (ambil dari tahun laporan yang ada + tahun berjalan)
        $years = WorkReport::selectRaw('YEAR(report_date) as y')
            ->distinct()
            ->pluck('y')
            ->push((int) now()->format('Y'))
            ->unique()
            ->sortDesc()
            ->values();

        $statusLabels = \App\Models\Work\WorkReportSetting::statusLabels();

        return view('work-reports.chart', compact(
            'view', 'month', 'year', 'years', 'months', 'categories', 'categoryId', 'location',
            'chartLabels', 'chartData', 'dailyLabels', 'dailyData',
            'chartType', 'targetData', 'targetYear', 'categoryIds', 'reportRows', 'statusLabels'
        ));
    }
}