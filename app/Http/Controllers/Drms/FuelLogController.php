<?php

namespace App\Http\Controllers\Drms;

use App\Http\Controllers\Controller;
use App\Models\Drms\FuelLog;
use App\Models\Drms\Vehicle;
use App\Models\Drms\Driver;
use App\Helpers\ImageHelper;
use App\Support\PeriodeFilter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Shared\Date as XlDate;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use App\Exports\FuelLogAnalyticsExport;
use App\Exports\FuelLogAnalyticsSheet;

class FuelLogController extends Controller
{
    private function getBusinessUnitId()
    {
        $user = Auth::user();
        if ($user->isDrmsSuperAdmin()) return null;
        return $user->drmsProfile->business_unit_id ?? abort(403);
    }

    /**
     * ID kendaraan khusus yang boleh dilihat & diverifikasi user ini walau beda BU
     * (tabel drms_log_verifier_vehicles). Superadmin tidak perlu (sudah lihat semua).
     */
    private function extraVehicleIds(): array
    {
        $user = Auth::user();
        if ($user->isDrmsSuperAdmin()) return [];
        return \App\Support\DrmsLogVerifier::vehicleIds($user);
    }

    /**
     * Batasi query FuelLog ke BU user, ditambah kendaraan khusus (kalau ada).
     */
    private function limitToScope($query, $buId)
    {
        if (!$buId) return $query;
        $user = Auth::user();
        $isSuper = $user->isDrmsSuperAdmin();
        $isAdmin = !$isSuper && $user->isDrmsAdmin();
        $userId = $user->id;
        $driverId = $user->driver->id ?? null;

        // Bukan admin (driver / user biasa): hanya log miliknya sendiri, tidak melihat log driver lain.
        if (!$isSuper && !$isAdmin) {
            return $query->where(function ($w) use ($userId, $driverId) {
                $w->where('user_id', $userId);
                if ($driverId) {
                    $w->orWhere('driver_id', $driverId);
                }
            });
        }

        $extra = $isAdmin ? $this->extraVehicleIds() : [];
        return $query->where(function ($w) use ($buId, $extra, $userId, $driverId, $isAdmin) {
            $w->whereHas('vehicle', fn($q) => $q->where('business_unit_id', $buId));
            if (!empty($extra)) {
                $w->orWhereIn('vehicle_id', $extra);
            }
            // Admin: log driver BU-nya ikut tampil walau kendaraannya milik BU lain
            // (reimburse driver masuk ke BU driver sendiri).
            if ($isAdmin) {
                $w->orWhereHas('driver', fn($q) => $q->where('business_unit_id', $buId));
            }
            // Log yang diinput user/driver ini sendiri selalu tampil di riwayatnya,
            // walau kendaraannya milik BU lain (driver boleh isi BBM kendaraan semua BU).
            $w->orWhere('user_id', $userId);
            if ($driverId) {
                $w->orWhere('driver_id', $driverId);
            }
        });
    }

    /**
     * Business Unit efektif untuk filter halaman list/analitik.
     * - Superadmin: ikut filter business_unit_id di request (kosong = semua BU).
     * - User biasa: selalu BU miliknya sendiri (input request diabaikan).
     */
    private function effectiveBusinessUnitId(Request $request)
    {
        $buId = $this->getBusinessUnitId();
        if ($buId !== null) {
            return $buId;
        }
        return $request->filled('business_unit_id') ? (int) $request->business_unit_id : null;
    }

    /**
     * Daftar BU untuk dropdown filter (superadmin: semua; lainnya: BU sendiri saja, terkunci).
     */
    private function businessUnitOptions($lockedBuId)
    {
        return $lockedBuId !== null
            ? \App\Models\BisnisUnit::where('id_bisnis_unit', $lockedBuId)->get()
            : \App\Models\BisnisUnit::orderBy('nama_bisnis_unit')->get();
    }

    public function index(Request $request)
    {
        $lockedBuId = $this->getBusinessUnitId();           // null = superadmin
        $buId = $this->effectiveBusinessUnitId($request);
        $query = FuelLog::with('vehicle', 'driver', 'user', 'verifier');
        $this->limitToScope($query, $buId);   // BU sendiri + kendaraan khusus (kalau ada)
        if ($request->filled('vehicle_id')) {
            $query->where('vehicle_id', $request->vehicle_id);
        }
        $bisaVerifikasi = Auth::user()->isDrmsSuperAdmin() || Auth::user()->isDrmsAdmin();
        if ($request->status === 'perlu_dicek') {
            if ($bisaVerifikasi) {
                $query->whereIn('id', \App\Support\DrmsStrukSama::idPerluDicek());
            }
        } elseif ($request->filled('status')) {
            if ($request->status === 'draft') {
                $query->where('is_draft', 1);
            } elseif ($request->status === 'verified') {
                $query->where('is_draft', 0)->where('is_verified', 1);
            } else { // pending = sudah final tapi belum diverifikasi
                $query->where('is_draft', 0)->where('is_verified', 0);
            }
        }

        // Filter periode: pilih Tahun dulu, lalu Bulan (default: tahun + bulan sekarang).
        // year=all => semua data; month=all => satu tahun penuh. Lihat App\Support\PeriodeFilter.
        [$year, $month] = PeriodeFilter::resolve($request);
        PeriodeFilter::apply($query, 'filling_date', $year, $month);

        // PENTING: hitung statistik dari QUERY PENUH (semua filter di atas sudah masuk,
        // sebelum di-paginate) — supaya angkanya total keseluruhan, bukan cuma 20 data
        // di halaman yang sedang tampil.
        // Draft TIDAK ikut dihitung di statistik (belum ada liter/harga), dihitung terpisah.
        $draftCount    = (clone $query)->where('is_draft', 1)->count();
        $lockedDraftCount = (clone $query)->lockedDraft()->count();
        $totalLogs     = (clone $query)->where('is_draft', 0)->count();
        $verifiedCount = (clone $query)->where('is_draft', 0)->where('is_verified', 1)->count();
        $pendingCount  = (clone $query)->where('is_draft', 0)->where('is_verified', 0)->count();

        // Liter (BBM) dan kWh (Listrik) dipisah, bukan digabung jadi satu angka —
        // karena satuannya beda, jumlahin keduanya jadi satu tidak ada artinya.
        // Biayanya (Rp) juga dipisah per kategori, biar tiap kartu nampilin nominal
        // yang benar-benar sesuai isinya (bukan total gabungan semua log).
        // PENTING: fuel_type di kendaraan bisa NULL (belum diisi) — di SQL,
        // "fuel_type != 'Listrik'" akan SKIP baris yang NULL (NULL != 'Listrik' = NULL,
        // bukan true), jadi harus eksplisit ikutkan whereNull juga supaya kendaraan
        // yang fuel_type-nya belum diisi tetap terhitung sebagai BBM (default), bukan
        // hilang dari kedua total.
        $bbmQuery = (clone $query)->where('is_draft', 0)->whereHas('vehicle', function ($q) {
            $q->where('fuel_type', '!=', 'Listrik')->orWhereNull('fuel_type');
        });
        $totalLiters = (clone $bbmQuery)->sum('fuel_liters');
        $totalCostBbm = (clone $bbmQuery)->sum('total_cost');

        $listrikQuery = (clone $query)->where('is_draft', 0)->whereHas('vehicle', fn($q) => $q->where('fuel_type', 'Listrik'));
        $totalKwh = (clone $listrikQuery)->sum('fuel_liters');
        $totalCostListrik = (clone $listrikQuery)->sum('total_cost');

        $logs = $query->latest()->paginate(20)->appends($request->query());
        // Tanda struk sama hanya untuk yang memverifikasi, jadi driver tidak perlu menunggu pengecekannya.
        if ($bisaVerifikasi) {
            \App\Support\DrmsStrukSama::muat($logs->getCollection());
        }
        $extraVehicleIds = $this->extraVehicleIds();
        $ownVehicleIds = FuelLog::where('user_id', Auth::id())->distinct()->pluck('vehicle_id')->all();
        $extraVehicleIds = array_values(array_unique(array_merge($extraVehicleIds, $ownVehicleIds)));
        // Admin: kendaraan BU lain yang pernah diisi driver BU-nya ikut muncul di filter.
        if ($lockedBuId !== null && Auth::user()->isDrmsAdmin()) {
            $driverVehicleIds = FuelLog::whereHas('driver', fn($q) => $q->where('business_unit_id', $lockedBuId))
                ->distinct()->pluck('vehicle_id')->all();
            $extraVehicleIds = array_values(array_unique(array_merge($extraVehicleIds, $driverVehicleIds)));
        }
        $vehicles = Vehicle::when($buId, function ($q) use ($buId, $extraVehicleIds) {
            $q->where(function ($w) use ($buId, $extraVehicleIds) {
                $w->where('business_unit_id', $buId);
                if (!empty($extraVehicleIds)) {
                    $w->orWhereIn('id', $extraVehicleIds);
                }
            });
        })->get();
        $businessUnits = $this->businessUnitOptions($lockedBuId);
        $filterBusinessUnitId = $buId;
        return view('drms.fuel_logs.index', compact(
            'logs', 'vehicles', 'year', 'month', 'totalLogs', 'verifiedCount', 'pendingCount', 'draftCount', 'lockedDraftCount',
            'totalLiters', 'totalCostBbm', 'totalKwh', 'totalCostListrik',
            'businessUnits', 'filterBusinessUnitId', 'bisaVerifikasi'
        ));
    }

    public function create()
    {
        // PERBAIKAN: driver sebelumnya hanya bisa isi BBM untuk kendaraan di
        // Business Unit-nya sendiri (dibatasi $buId). Sekarang driver boleh
        // isi BBM untuk kendaraan MANAPUN (semua BU), tanpa cek BU sama sekali —
        // jadi filter business_unit_id di query kendaraan sengaja DIHILANGKAN di sini.
        //
        // PERBAIKAN sebelumnya: hanya kendaraan berstatus "available" yang muncul di form.
        // Ini membuat driver yang SEDANG dalam perjalanan (kendaraan berstatus "in_use")
        // tidak bisa mengisi log BBM untuk kendaraan yang sedang dipakainya sendiri —
        // padahal itu justru skenario paling umum (isi bensin di tengah perjalanan).
        // Sekarang kendaraan dengan status "available" ATAU "in_use" sama-sama ditampilkan.
        // Kendaraan berstatus "maintenance" tetap disembunyikan karena memang tidak
        // seharusnya dipakai/diisi BBM.
        $vehicles = Vehicle::whereIn('status', ['available', 'in_use'])
            ->orderBy('plate_number')
            ->get();
        $driver = Auth::user()->driver;
        // Token sekali-pakai untuk mencegah submit ganda (lihat store()).
        $formToken = (string) Str::uuid();
        return view('drms.fuel_logs.create', compact('vehicles', 'driver', 'formToken'));
    }

    /**
     * Aturan validasi foto + data pengisian, tergantung mode simpan.
     *
     * - Mode DRAFT  : cukup kendaraan, tanggal, odometer, dan foto dashboard SEBELUM pengisian.
     *                 Liter, harga, foto sesudah, dan struk boleh kosong (driver masih antri/mengisi).
     * - Mode SUBMIT : semua wajib (liter, harga, foto dashboard sebelum + sesudah, struk).
     *
     * @param  FuelLog|null $log  log yang sedang diedit (null = input baru). Foto yang sudah
     *                            tersimpan di log tidak wajib diupload ulang.
     */
    private function rulesFor(bool $isDraft, ?FuelLog $log = null): array
    {
        // Foto wajib hanya untuk input BARU atau saat draft diselesaikan. Edit log final lama
        // (termasuk log sebelum fitur foto dashboard ada) tidak dipaksa upload ulang.
        $strictPhotos = !$isDraft && ($log === null || $log->is_draft);

        $photo = function (string $field) use ($strictPhotos, $log) {
            // Log FINAL: semua foto terkunci, tidak bisa diganti oleh siapa pun (driver maupun admin).
            if ($log && !$log->is_draft) {
                return 'prohibited';
            }
            $alreadyHas = $log && $log->$field;
            return ($strictPhotos && !$alreadyHas)
                ? 'required|image|max:5120'
                : 'nullable|image|max:5120';
        };

        return [
            'vehicle_id'     => 'required|exists:drms_vehicles,id',
            'filling_date'   => 'required|date',
            'odometer_start' => 'required|integer|min:0',
            'fuel_liters'    => $isDraft ? 'nullable|numeric|min:0.01' : 'required|numeric|min:0.01',
            'fuel_total_price' => $isDraft ? 'nullable|numeric|min:0' : 'required|numeric|min:0',
            // Foto sebelum pengisian: wajib saat input baru (draft maupun kirim) dan TIDAK bisa
            // diubah setelah tersimpan, jadi tidak divalidasi/diproses sama sekali saat edit.
            'photo_dashboard_before' => $log === null ? 'required|image|max:5120' : 'prohibited',
            'photo_dashboard_after'  => $photo('photo_dashboard_after'),
            'receipt_file'           => $photo('receipt_file'),
            'notes'          => 'nullable|string',
        ];
    }

    private function rulesMessages(): array
    {
        return [
            'photo_dashboard_before.required' => 'Foto Km dan Indikator BBM/Baterai Sebelum Pengisian wajib diisi.',
            'photo_dashboard_after.required'  => 'Foto Km dan Indikator BBM/Baterai Setelah Pengisian wajib diisi.',
            'receipt_file.required'           => 'Foto struk pengisian wajib diisi.',
            'fuel_liters.required'            => 'Jumlah liter/kWh wajib diisi.',
            'fuel_total_price.required'       => 'Harga total wajib diisi.',
        ];
    }

    /**
     * Isi total_cost & harga per liter dari input form. Kosong (draft) -> null.
     */
    private function applyCost(array $validated): array
    {
        $price  = $validated['fuel_total_price'] ?? null;
        $liters = $validated['fuel_liters'] ?? null;

        // Total biaya = angka di nota, disimpan APA ADANYA (tidak dihitung dari liter x harga).
        // Harga per liter hanya info turunan, tidak dipakai untuk menghitung biaya.
        $validated['total_cost'] = $price;
        $validated['fuel_price_per_liter'] = ($price !== null && $liters !== null && $liters > 0)
            ? round($price / $liters, 2)
            : null;
        unset($validated['fuel_total_price']);
        return $validated;
    }

    /** Draft hanya untuk kendaraan listrik (pengecasan butuh waktu). BBM langsung Simpan & Kirim. */
    private function isElectricVehicle($vehicleId): bool
    {
        return $vehicleId && strcasecmp((string) Vehicle::where('id', $vehicleId)->value('fuel_type'), 'Listrik') === 0;
    }

    private function draftNotAllowedResponse()
    {
        return back()->withInput()->withErrors([
            'vehicle_id' => 'Simpan Draft hanya untuk kendaraan listrik. Untuk kendaraan BBM, isi semua data dan foto lalu tekan Simpan & Kirim.',
        ]);
    }

    /**
     * Draft yang sudah lewat 6 jam TERKUNCI: tidak bisa dibuka untuk diubah/dilengkapi. Datanya tetap
     * tersimpan (tidak dihapus) dan masih bisa dilihat lewat Detail; admin bisa menghapusnya manual.
     */
    private function guardLockedDraft(FuelLog $log)
    {
        if (!$log->isDraftLocked()) return null;
        return redirect()->route('drms.fuel-logs.index')
            ->with('error', 'Draft ini sudah lebih dari ' . FuelLog::DRAFT_TTL_HOURS . ' jam sehingga terkunci dan tidak bisa diubah atau dilengkapi. Hubungi superadmin DRMS untuk membuka akses jika darurat, atau buat pengisian baru.');
    }

    /**
     * Log yang sudah final (bukan draft) TERKUNCI untuk driver maupun admin. Hanya superadmin DRMS
     * yang boleh langsung mengedit, atau membuka akses darurat (sekali pakai, ada batas waktu)
     * supaya driver/admin bisa mengoreksi data teks. Foto tetap terkunci walau akses dibuka.
     */
    private function guardFinalLog(FuelLog $log)
    {
        $user = Auth::user();
        if ($log->canBeEditedBy($user)) return null;
        // Bukan pemilik log dan bukan admin BU terkait: tolak, termasuk untuk draft.
        abort_unless($log->isOwnedBy($user) || $log->inAdminScope($user), 403, 'Anda tidak memiliki akses ke log ini.');
        return redirect()->route('drms.fuel-logs.index')
            ->with('error', 'Log yang sudah dikirim tidak bisa diedit. Hubungi superadmin DRMS untuk membuka akses jika darurat.');
    }

    /**
     * Lock odometer: odometer_start tidak boleh di bawah odometer pengisian sebelumnya untuk
     * kendaraan yang sama (dan tidak boleh melompati pengisian yang lebih baru, saat isi mundur /
     * edit log lama). Dipakai di store() dan update(). Return pesan error, atau null kalau aman.
     */
    private function odometerViolation(array $validated, ?FuelLog $log = null): ?string
    {
        $b   = FuelLog::odometerBounds((int) $validated['vehicle_id'], $validated['filling_date'], $log?->id);
        $odo = (int) $validated['odometer_start'];
        $fmt = fn ($n) => number_format($n, 0, ',', '.');

        if ($b['min'] !== null && $odo < $b['min']) {
            return 'Odometer tidak boleh di bawah ' . $fmt($b['min']) . ' km (pengisian sebelumnya, ' . $b['min_date']
                . '). Periksa kembali angka pada dashboard kendaraan.';
        }
        if ($b['max'] !== null && $odo > $b['max']) {
            return 'Odometer tidak boleh di atas ' . $fmt($b['max']) . ' km karena sudah ada pengisian yang lebih baru (' . $b['max_date']
                . ') dengan odometer tersebut. Periksa tanggal pengisian atau angka odometer.';
        }
        return null;
    }

    public function store(Request $request)
    {
        // save_mode: "draft" (simpan dulu, lengkapi setelah selesai mengisi) atau "submit".
        $isDraft = $request->input('save_mode') === 'draft';
        if ($isDraft && !$this->isElectricVehicle($request->input('vehicle_id'))) {
            return $this->draftNotAllowedResponse();
        }

        $validated = $request->validate($this->rulesFor($isDraft), $this->rulesMessages());
        if ($msg = $this->odometerViolation($validated)) {
            return back()->withInput()->withErrors(['odometer_start' => $msg]);
        }
        $validated = $this->applyCost($validated);

        // ANTI SUBMIT GANDA ------------------------------------------------------------
        // Klaim token form SEBELUM proses berat (kompres 3 foto). Cache::add atomik: kalau dua
        // request dengan token sama masuk bersamaan (double tap / retry jaringan lambat),
        // hanya satu yang lolos; yang kedua diabaikan. Dipasang setelah validasi supaya
        // request yang gagal validasi tidak "menghabiskan" token (user masih bisa kirim ulang).
        $tokenKey = null;
        if ($token = $request->input('form_token')) {
            $tokenKey = 'fuel_log_submit:' . Auth::id() . ':' . $token;
            if (!Cache::add($tokenKey, 1, now()->addMinutes(10))) {
                return redirect()->route('drms.fuel-logs.index')
                    ->with('success', 'Data sudah tersimpan (pengiriman ganda diabaikan).');
            }
        }

        // Jaring pengaman (form lama tanpa token / dua tab): data identik dari user yang sama
        // dalam 10 menit terakhir dianggap duplikat.
        $isDuplicate = FuelLog::where('user_id', Auth::id())
            ->where('vehicle_id', $validated['vehicle_id'])
            ->where('filling_date', $validated['filling_date'])
            ->where('odometer_start', $validated['odometer_start'])
            ->where('created_at', '>=', now()->subMinutes(10))
            ->exists();
        if ($isDuplicate) {
            if ($tokenKey) Cache::forget($tokenKey);
            return back()->withInput()->withErrors([
                'odometer_start' => 'Pengisian dengan kendaraan, tanggal, dan odometer yang sama baru saja tercatat. Cek daftar log BBM sebelum mengirim ulang.',
            ]);
        }

        $driver = Auth::user()->driver;
        $validated['driver_id'] = $driver ? $driver->id : null;
        $validated['user_id'] = Auth::id();
        $validated['is_verified'] = 0;
        $validated['is_draft'] = $isDraft ? 1 : 0;
        // Waktu foto disubmit: terisi saat dikirim final; draft belum punya (diisi saat dilengkapi).
        $validated['submitted_at'] = $isDraft ? null : now();

        try {
            $validated['photo_dashboard_before'] = ImageHelper::compressAndStore($request->file('photo_dashboard_before'), 'fuel_dashboards');
            foreach (['photo_dashboard_after' => 'fuel_dashboards', 'receipt_file' => 'fuel_receipts'] as $field => $dir) {
                if ($request->hasFile($field)) {
                    $validated[$field] = ImageHelper::compressAndStore($request->file($field), $dir);
                } else {
                    unset($validated[$field]);
                }
            }

            FuelLog::create($validated);
        } catch (\Throwable $e) {
            // Gagal simpan -> lepas token supaya user bisa mencoba lagi.
            if ($tokenKey) Cache::forget($tokenKey);
            throw $e;
        }

        return redirect()->route('drms.fuel-logs.index')->with('success', $isDraft
            ? 'Draft tersimpan. Lengkapi dalam ' . FuelLog::DRAFT_TTL_HOURS . ' jam, setelah itu draft terkunci dan tidak bisa dilengkapi lagi.'
            : 'Log BBM berhasil disimpan.');
    }

    public function show(Request $request, $id)
    {
        $log = FuelLog::with('vehicle', 'driver', 'user', 'verifier', 'unlocker')->findOrFail($id);
        abort_unless($log->viewableBy(Auth::user()), 403, 'Anda tidak memiliki akses ke log ini.');
        if ($log->verifiableBy(Auth::user())) {
            \App\Support\DrmsStrukSama::muat(collect([$log]));
        }

        // Tombol "Kembali" mengembalikan ke daftar dengan filter yang sama (bulan, kendaraan, status, halaman).
        // Hanya URL daftar log BBM yang diterima, supaya tidak bisa dipakai untuk redirect ke situs lain.
        $back = route('drms.fuel-logs.index');
        $given = parse_url((string) $request->query('back', ''));
        if (($given['path'] ?? null) === parse_url($back, PHP_URL_PATH) && !empty($given['query'])) {
            $back .= '?' . $given['query'];
        }

        return view('drms.fuel_logs.show', compact('log', 'back'));
    }

    public function edit($id)
    {
        $log = FuelLog::with('vehicle', 'driver')->findOrFail($id);
        // Cek hak akses dulu (403 untuk yang bukan pemilik/admin terkait), baru status kunci draft.
        if ($final = $this->guardFinalLog($log)) return $final;
        if ($locked = $this->guardLockedDraft($log)) return $locked;
        // Driver boleh pilih kendaraan semua BU (sama seperti create()), jadi tidak dibatasi BU.
        $buId = Auth::user()->driver ? null : $this->getBusinessUnitId();
        // Sama seperti create(): kendaraan "available" atau "in_use" ditampilkan,
        // ditambah kendaraan yang sudah tersimpan di log ini apa pun statusnya
        // (misalnya sudah berubah jadi "maintenance" setelah log dibuat).
        $vehicles = Vehicle::when($buId, fn($q) => $q->where('business_unit_id', $buId))
            ->where(function ($q) use ($log) {
                $q->whereIn('status', ['available', 'in_use'])
                  ->orWhere('id', $log->vehicle_id); // tetap tampilkan kendaraan yang sudah dipilih di log ini
            })
            ->orderBy('plate_number')
            ->get();
        // Driver yang ditampilkan adalah driver ASLI pemilik log ini, bukan driver dari user yang sedang login
        // (yang mungkin admin dan tidak punya profil driver sama sekali).
        $driver = $log->driver;
        return view('drms.fuel_logs.edit', compact('log', 'vehicles', 'driver'));
    }

    public function update(Request $request, $id)
    {
        $log = FuelLog::with('vehicle', 'driver')->findOrFail($id);
        // Cek hak akses dulu (403 untuk yang bukan pemilik/admin terkait), baru status kunci draft.
        if ($final = $this->guardFinalLog($log)) return $final;
        if ($locked = $this->guardLockedDraft($log)) return $locked;

        // Log yang masih DRAFT: boleh disimpan sebagai draft lagi (save_mode=draft) atau
        // diselesaikan (save_mode=submit -> semua data + foto sesudah + struk wajib).
        // Log yang sudah final: selalu divalidasi penuh seperti sebelumnya.
        $isDraft = $log->is_draft && $request->input('save_mode') === 'draft';
        if ($isDraft && !$this->isElectricVehicle($request->input('vehicle_id', $log->vehicle_id))) {
            return $this->draftNotAllowedResponse();
        }

        $validated = $request->validate($this->rulesFor($isDraft, $log), $this->rulesMessages());
        if ($msg = $this->odometerViolation($validated, $log)) {
            return back()->withInput()->withErrors(['odometer_start' => $msg]);
        }
        $validated = $this->applyCost($validated);

        // PERBAIKAN: sebelumnya driver_id selalu ditimpa dengan driver milik user yang sedang
        // login (Auth::user()->driver). Ini membuat nama driver hilang setiap kali admin
        // (yang tidak punya profil driver) mengedit/menyetujui log milik driver lain.
        // Sekarang driver_id asli pada log dipertahankan kecuali yang mengedit adalah
        // driver itu sendiri (mengedit log miliknya sendiri).
        $editorDriver = Auth::user()->driver;
        if ($editorDriver && $editorDriver->id === $log->driver_id) {
            $validated['driver_id'] = $editorDriver->id;
        }
        // Jika bukan driver pemilik log (mis. admin), driver_id yang sudah tersimpan tidak diubah.

        $photoDirs = [
            'photo_dashboard_after'  => 'fuel_dashboards',
            'receipt_file'           => 'fuel_receipts',
        ];
        $photoReplaced = false;
        foreach ($photoDirs as $field => $dir) {
            if ($log->is_draft && $request->hasFile($field)) {
                $photoReplaced = true;
                if ($log->$field) ImageHelper::deleteImage($log->$field);
                $validated[$field] = ImageHelper::compressAndStore($request->file($field), $dir);
            } else {
                unset($validated[$field]); // tidak diganti -> pertahankan foto lama
            }
        }

        // Draft yang diselesaikan -> jadi log final (masuk analitik & bisa diverifikasi).
        if ($log->is_draft && !$isDraft) {
            $validated['is_draft'] = 0;
            // Draft yang dibuka superadmin dan kini diselesaikan: akses darurat dianggap terpakai.
            if ($log->isDraftUnlocked()) {
                $validated['edit_unlock_used_at'] = now();
            }
        }

        // Admin mengoreksi log final: data berubah, jadi verifikasi sebelumnya dicabut
        // dan harus diverifikasi ulang.
        $wasVerified = false;
        if (!$log->is_draft) {
            // Akses darurat sekali pakai: setelah koreksi tersimpan, kunci kembali otomatis.
            if ($log->isEditUnlocked()) {
                $validated['edit_unlock_used_at'] = now();
            }
            $wasVerified = (bool) $log->is_verified;
            $validated['is_verified'] = 0;
            $validated['verified_by'] = null;
            $validated['verified_at'] = null;
        }

        // submitted_at = waktu foto terakhir disubmit: saat draft diselesaikan atau saat ada foto
        // yang diganti. Edit data biasa (tanpa ganti foto) dan verifikasi TIDAK mengubahnya.
        if (!$isDraft && ($photoReplaced || $log->is_draft)) {
            $validated['submitted_at'] = now();
        }

        $log->update($validated);

        return redirect()->route('drms.fuel-logs.index')->with('success', $isDraft
            ? 'Draft diperbarui.'
            : ($log->wasChanged('is_draft')
                ? 'Log BBM berhasil dilengkapi.'
                : ($wasVerified ? 'Log BBM diperbarui. Verifikasi dicabut, silakan verifikasi ulang.' : 'Log BBM diperbarui.')));
    }

    public function verify(Request $request, $id)
    {
        $log = FuelLog::with('vehicle', 'driver')->findOrFail($id);

        // Superadmin, admin BU kendaraan / BU driver, atau admin dengan hak kendaraan khusus.
        abort_unless($log->verifiableBy(Auth::user()), 403, 'Anda tidak memiliki akses untuk memverifikasi log ini.');

        // Draft belum lengkap (liter, harga, foto sesudah, struk) -> belum boleh diverifikasi.
        if ($log->is_draft) {
            return redirect()->route('drms.fuel-logs.index')
                ->with('error', 'Log masih berstatus draft, belum bisa diverifikasi.');
        }

        // Cukup satu admin: yang pertama tercatat, tidak ditimpa. Update bersyarat supaya
        // dua admin yang klik bersamaan tidak saling menimpa.
        $updated = FuelLog::whereKey($log->id)->where('is_verified', 0)->update([
            'is_verified' => 1,
            'verified_by' => Auth::id(),
            'verified_at' => now(),
            'updated_at'  => now(),
        ]);
        if (!$updated) {
            return redirect()->route('drms.fuel-logs.index')->with('success', 'Log BBM ini sudah diverifikasi.');
        }
        return redirect()->route('drms.fuel-logs.index')->with('success', 'Log BBM diverifikasi.');
    }

    /**
     * Superadmin membuka akses darurat untuk satu log:
     *  - log FINAL: driver pemilik log atau admin boleh mengoreksi data teks SATU KALI dalam
     *    EDIT_UNLOCK_TTL_HOURS jam; foto tetap terkunci.
     *  - DRAFT yang sudah terkunci (lewat batas jam): dibuka lagi selama EDIT_UNLOCK_TTL_HOURS jam
     *    supaya bisa dilengkapi (foto sesudah + struk); terpakai saat draft diselesaikan.
     */
    public function unlockEdit(Request $request, $id)
    {
        abort_unless(Auth::user()->isDrmsSuperAdmin(), 403, 'Hanya superadmin DRMS yang boleh membuka akses edit.');

        $log = FuelLog::findOrFail($id);
        if ($log->is_draft && !$log->isDraftLocked()) {
            return back()->with('error', 'Draft masih bisa dilengkapi, tidak perlu dibuka aksesnya.');
        }

        $data = $request->validate([
            'reason' => 'required|string|min:5|max:255',
        ], [
            'reason.required' => 'Alasan buka akses edit wajib diisi.',
            'reason.min'      => 'Alasan buka akses edit minimal 5 karakter.',
        ]);

        $log->update([
            'edit_unlocked_by'    => Auth::id(),
            'edit_unlocked_at'    => now(),
            'edit_unlocked_until' => now()->addHours(FuelLog::EDIT_UNLOCK_TTL_HOURS),
            'edit_unlock_reason'  => $data['reason'],
            'edit_unlock_used_at' => null,
        ]);

        Log::warning('DRMS fuel log: akses edit darurat dibuka', [
            'fuel_log_id' => $log->id,
            'by_user_id'  => Auth::id(),
            'reason'      => $data['reason'],
            'until'       => $log->edit_unlocked_until,
        ]);

        return back()->with('success', 'Akses edit dibuka sampai ' . $log->edit_unlocked_until->format('d/m/Y H:i')
            . '. Berlaku sekali pakai; foto tetap terkunci.');
    }

    /** Superadmin menutup kembali akses edit darurat sebelum dipakai / sebelum kedaluwarsa. */
    public function lockEdit($id)
    {
        abort_unless(Auth::user()->isDrmsSuperAdmin(), 403, 'Hanya superadmin DRMS yang boleh menutup akses edit.');

        $log = FuelLog::findOrFail($id);
        $log->update(['edit_unlocked_until' => null]);

        Log::warning('DRMS fuel log: akses edit darurat ditutup', ['fuel_log_id' => $log->id, 'by_user_id' => Auth::id()]);

        return back()->with('success', 'Akses edit ditutup kembali.');
    }

    public function destroy($id)
    {
        $log = FuelLog::with('vehicle', 'driver')->findOrFail($id);
        $user = Auth::user();
        abort_unless(
            $log->canBeDeletedBy($user),
            403,
            ($log->isOwnedBy($user) || $log->inAdminScope($user))
                ? 'Log yang sudah dikirim tidak bisa dihapus. Hubungi superadmin DRMS jika perlu.'
                : 'Anda tidak memiliki akses ke log ini.'
        );

        Log::warning('DRMS fuel log dihapus', [
            'fuel_log_id' => $log->id,
            'by_user_id'  => Auth::id(),
            'was_draft'   => (bool) $log->is_draft,
            'vehicle_id'  => $log->vehicle_id,
            'filling_date' => optional($log->filling_date)->toDateString(),
        ]);

        if ($log->receipt_file) ImageHelper::deleteImage($log->receipt_file);
        if ($log->photo_dashboard_before) ImageHelper::deleteImage($log->photo_dashboard_before);
        if ($log->photo_dashboard_after) ImageHelper::deleteImage($log->photo_dashboard_after);
        $log->delete();
        return redirect()->route('drms.fuel-logs.index')->with('success', 'Log BBM dihapus.');
    }

    public function analytics(Request $request)
    {
        $lockedBuId = $this->getBusinessUnitId();           // null = superadmin
        $buId = $this->effectiveBusinessUnitId($request);

        // Periode: pilih Tahun dulu, lalu Bulan (default: tahun ini, semua bulan).
        // year=all => semua data. Dikonversi ke rentang tanggal supaya baseline
        // (pengisian terakhir sebelum periode) tetap dihitung seperti sebelumnya.
        [$year, $month] = PeriodeFilter::resolve($request, false);
        [$dateFrom, $dateTo] = PeriodeFilter::range($year, $month);

        // Semua log masuk analitik, termasuk yang BELUM diverifikasi (tidak ada filter is_verified).
        // Draft tidak ikut analitik (belum ada liter/harga; odometernya juga belum final).
        $query = FuelLog::with(['vehicle.businessUnit', 'driver', 'user', 'verifier'])
            ->where('is_draft', 0)
            ->when($buId, fn($q) => $q->whereHas('vehicle', fn($sq) => $sq->where('business_unit_id', $buId)));

        // Filter per kendaraan
        if ($request->filled('vehicle_id')) {
            $query->where('vehicle_id', $request->vehicle_id);
        }

        // Filter periode (tahun / bulan)
        PeriodeFilter::apply($query, 'filling_date', $year, $month);

        $logs = $query->orderBy('vehicle_id')->orderBy('filling_date')->get();

        // Kalau periode dibatasi (awal periode = $dateFrom), pengisian PERTAMA di dalam periode tidak lagi
        // dianggap "pengisian pertama" (tanpa pembanding), tapi dibandingkan dengan pengisian
        // TERAKHIR sebelum periode (per kendaraan) sebagai angka awal.
        $baselines = $this->baselineFillsBefore($logs, $dateFrom, $buId);

        $grouped = $logs->groupBy('vehicle_id');
        $result = [];
        foreach ($grouped as $vehicleId => $items) {
            $detail = $this->buildVehicleFillDetail($items, $baselines[$vehicleId] ?? null);
            if (!$detail) continue;
            $vehicle = $detail['vehicle'];

            // Total liter/kWh & biaya yang benar-benar dibeli pada periode ini
            $totalLiters = $items->sum('fuel_liters');
            $totalCost = $items->sum('total_cost');
            $count = $items->count();
            $totalDistance = (int) collect($detail['rows'])->sum('distance');

            // Efisiensi aktual = rata-rata efisiensi per-interval (pakai baris riwayat
            // yang sama dengan yang ditampilkan di tabel detail, biar konsisten).
            $validRows = collect($detail['rows'])->filter(fn ($r) => $r['distance'] !== null && $r['efficiency'] !== null);
            $actualEfficiency = $validRows->isNotEmpty() ? round($validRows->avg('efficiency'), 2) : null;

            // ===== Skema standar efisiensi =====
            // Mobil BBM  : 8 km/L, Mobil Listrik : 6 km/kWh.
            // Deviasi (%) = seberapa jauh efisiensi aktual di BAWAH standar:
            //   - deviasi > 10%  -> warning MERAH (boros signifikan)
            //   - deviasi > 5%   -> warning KUNING (mulai boros)
            //   - deviasi <= 5%  -> normal (termasuk yang lebih irit dari standar)
            $efficiencyStandard = $detail['standard'];
            $deviationPercent = null;
            $warningLevel = null;
            if ($actualEfficiency !== null) {
                $deviationPercent = round((($efficiencyStandard - $actualEfficiency) / $efficiencyStandard) * 100, 1);
                if ($deviationPercent > 10) {
                    $warningLevel = 'red';
                } elseif ($deviationPercent > 5) {
                    $warningLevel = 'yellow';
                } else {
                    $warningLevel = 'normal';
                }
            }

            // Baris pengisian PALING TERAKHIR -- ditampilkan langsung di tabel ringkasan
            // supaya orang gak perlu klik ke kendaraan itu dulu buat lihat "sebelum vs sekarang".
            $lastRow = collect($detail['rows'])->last();

            $result[] = [
                'vehicle_id' => $vehicleId,
                'plate_number' => $vehicle->plate_number,
                'fuel_type' => $vehicle->fuel_type,
                'bu_name' => $vehicle->businessUnit->nama_bisnis_unit ?? null,
                // Driver yang PALING SERING mengisi pada periode ini (kalau seri: yang terakhir mengisi)
                'main_driver' => collect($detail['rows'])->reverse()->pluck('drivers')->flatten()
                    ->reject(fn ($name) => $name === '-')->countBy()->sortDesc()->keys()->first(),
                'unit_label' => $detail['unit_label'],
                'fuel_unit_label' => $detail['fuel_unit_label'],
                'total_liters' => $totalLiters,
                'total_cost' => $totalCost,
                'total_distance' => $totalDistance,
                'count' => $count,
                'efficiency_standard' => $efficiencyStandard,
                'actual_efficiency' => $actualEfficiency,
                'deviation_percent' => $deviationPercent,
                'warning_level' => $warningLevel,
                // Pengisian terakhir (sebelum vs sekarang), langsung dari riwayat
                'last_fill_date' => $lastRow['current_date'] ?? null,
                'last_interval_distance' => $lastRow['distance'] ?? null,
                'last_interval_efficiency' => $lastRow['efficiency'] ?? null,
                'last_interval_warning' => $lastRow['warning_level'] ?? null,
                // Seluruh baris riwayat (sesuai filter) -- dipakai popup "Lihat hitungan" rata-rata
                'rows' => $detail['rows'],
            ];
        }
        // Urutkan: kendaraan dengan pengisian PALING BARU di atas.
        // Yang tidak punya tanggal isi terakhir ditaruh paling bawah.
        usort($result, function ($a, $b) {
            $da = $a['last_fill_date'] ? \Carbon\Carbon::parse($a['last_fill_date'])->timestamp : null;
            $db = $b['last_fill_date'] ? \Carbon\Carbon::parse($b['last_fill_date'])->timestamp : null;

            if ($da === null && $db === null) return strcmp((string) $a['plate_number'], (string) $b['plate_number']);
            if ($da === null) return 1;
            if ($db === null) return -1;

            return $db <=> $da; // terbaru dulu
        });

        // Ringkasan total keseluruhan untuk periode/filter yang sedang aktif
        $summary = [
            'total_liters'   => $logs->sum('fuel_liters'),
            'total_cost'     => $logs->sum('total_cost'),
            'total_distance' => array_sum(array_column($result, 'total_distance')),
            'count'          => $logs->count(),
            'warning_yellow_count' => count(array_filter($result, fn ($r) => $r['warning_level'] === 'yellow')),
            'warning_red_count'    => count(array_filter($result, fn ($r) => $r['warning_level'] === 'red')),
        ];

        // Daftar kendaraan untuk dropdown filter
        $vehicles = Vehicle::when($buId, fn($q) => $q->where('business_unit_id', $buId))
            ->orderBy('plate_number')
            ->get();

        // ===== Detail per pengisian (bukan cuma rata-rata) =====
        // Kalau admin sudah memfilter ke SATU kendaraan, tampilkan juga riwayat
        // pengisian sebelum vs sekarang satu-satu (bukan cuma dirangkum jadi
        // satu baris rata-rata).
        $vehicleDetail = null;
        if ($request->filled('vehicle_id') && $logs->isNotEmpty()) {
            $vehicleDetail = $this->buildVehicleFillDetail($logs, $baselines[(int) $request->vehicle_id] ?? null);
        }

        $businessUnits = $this->businessUnitOptions($lockedBuId);
        $filterBusinessUnitId = $buId;

        return view('drms.fuel_logs.analytics', compact(
            'result', 'summary', 'vehicles', 'vehicleDetail', 'businessUnits', 'filterBusinessUnitId',
            'year', 'month', 'dateFrom', 'dateTo'
        ));
    }

    /**
     * Download analitik BBM/EV sebagai Excel (.xlsx) -- isi SAMA dengan halaman analytics
     * (filter BU, kendaraan, tahun/bulan ikut), tapi lengkap sampai tiap pengisian.
     * Memakai buildVehicleFillDetail() + baselineFillsBefore() yang sama dengan halaman,
     * jadi angka jarak / efisiensi / deviasi dijamin identik dengan yang tampil.
     */
    public function exportAnalytics(Request $request)
    {
        $buId = $this->effectiveBusinessUnitId($request);
        [$year, $month] = PeriodeFilter::resolve($request, false);
        [$dateFrom, $dateTo] = PeriodeFilter::range($year, $month);

        $query = FuelLog::with(['vehicle', 'driver', 'user', 'verifier'])
            ->where('is_draft', 0)
            ->when($buId, fn($q) => $q->whereHas('vehicle', fn($sq) => $sq->where('business_unit_id', $buId)));

        if ($request->filled('vehicle_id')) {
            $query->where('vehicle_id', $request->vehicle_id);
        }
        PeriodeFilter::apply($query, 'filling_date', $year, $month);

        $logs = $query->orderBy('vehicle_id')->orderBy('filling_date')->get();
        $logsById = $logs->keyBy('id');
        $baselines = $this->baselineFillsBefore($logs, $dateFrom, $buId);
        $buNames = \App\Models\BisnisUnit::pluck('nama_bisnis_unit', 'id_bisnis_unit');

        $toXl = fn ($d) => $d ? XlDate::PHPToExcel(\Carbon\Carbon::parse($d)) : null;
        $statusLabel = [
            'normal' => 'Normal',
            'yellow' => 'Warning Kuning (boros >5%)',
            'red'    => 'Warning Merah (boros >10%)',
        ];

        $summaryRows = [];
        $detailByPlate = [];

        foreach ($logs->groupBy('vehicle_id') as $vehicleId => $items) {
            $detail = $this->buildVehicleFillDetail($items, $baselines[$vehicleId] ?? null);
            if (!$detail) continue;
            $vehicle = $detail['vehicle'];
            $standard = $detail['standard'];
            $buName = $buNames[$vehicle->business_unit_id] ?? '-';
            $rows = collect($detail['rows']);

            // ----- Sheet 1: ringkasan per kendaraan (rumus sama dengan analytics()) -----
            $validRows = $rows->filter(fn ($r) => $r['distance'] !== null && $r['efficiency'] !== null);
            $actual = $validRows->isNotEmpty() ? round($validRows->avg('efficiency'), 2) : null;
            $deviation = null;
            $level = null;
            if ($actual !== null) {
                $deviation = round((($standard - $actual) / $standard) * 100, 1);
                $level = $deviation > 10 ? 'red' : ($deviation > 5 ? 'yellow' : 'normal');
            }
            $lastRow = $rows->last();

            $summaryRows[] = [
                $vehicle->plate_number,
                $vehicle->type,
                $buName,
                $vehicle->fuel_type ?: 'BBM',
                $items->count(),
                (float) $items->sum('fuel_liters'),
                $detail['fuel_unit_label'],
                (float) $items->sum('total_cost'),
                (int) $rows->sum('distance'),
                $standard,
                $detail['unit_label'],
                $actual,
                $deviation,
                $level ? $statusLabel[$level] : 'Belum ada pembanding',
                $toXl($lastRow['current_date'] ?? null),
                $lastRow['distance'] ?? null,
                $lastRow['efficiency'] ?? null,
                ($lastRow['warning_level'] ?? null) ? $statusLabel[$lastRow['warning_level']] : '-',
            ];

            // ----- Sheet 2: detail per pengisian -----
            foreach ($rows as $r) {
                $entry = $r['entries'][0] ?? [];
                $log = $logsById[$entry['id'] ?? 0] ?? null;

                if (!$r['carries_day_calc']) {
                    $status = 'Digabung ke isi terakhir di hari yang sama';
                } elseif ($r['warning_level']) {
                    $status = $statusLabel[$r['warning_level']];
                } else {
                    $status = 'Belum ada pembanding (pengisian pertama)';
                }

                $detailByPlate[(string) $vehicle->plate_number . '|' . $vehicleId][] = [
                    $vehicle->plate_number,
                    $vehicle->type,
                    $buName,
                    $vehicle->fuel_type ?: 'BBM',
                    $toXl($r['previous_date']),
                    $r['previous_odometer'],
                    $r['previous_date'] ? ($r['previous_outside'] ? 'Ya (sebelum periode)' : 'Tidak') : '-',
                    $toXl($r['current_date']),
                    $r['current_odometer'],
                    $r['same_day_count'] > 1 ? $r['same_day_index'] . ' dari ' . $r['same_day_count'] : '1',
                    (float) $r['liters'],
                    $detail['fuel_unit_label'],
                    $log && $log->fuel_price_per_liter !== null ? (float) $log->fuel_price_per_liter : null,
                    (float) $r['cost'],
                    $r['distance'],
                    $r['eff_liters'] !== null ? (float) $r['eff_liters'] : null,
                    $r['efficiency'],
                    $detail['unit_label'],
                    $standard,
                    $r['deviation_percent'],
                    $status,
                    $entry['driver'] ?? '-',
                    ($entry['approved'] ?? false) ? 'Sudah diverifikasi' : 'Menunggu verifikasi',
                    $entry['approver'] ?? null,
                    $log && $log->verified_at ? $toXl($log->verified_at) : null,
                    $log->notes ?? null,
                    $entry['id'] ?? null,
                ];
            }
        }

        // Ringkasan: pengisian terbaru di atas (sama seperti halaman); detail: per plat lalu kronologis
        usort($summaryRows, fn ($a, $b) => ($b[14] ?? 0) <=> ($a[14] ?? 0));
        ksort($detailByPlate);
        $detailRows = [];
        foreach ($detailByPlate as $rows) {
            foreach ($rows as $row) $detailRows[] = $row;
        }

        $date = NumberFormat::FORMAT_DATE_DDMMYYYY;
        $int  = '#,##0';
        $dec  = '#,##0.00';

        $summarySheet = new FuelLogAnalyticsSheet('Ringkasan Kendaraan', [
            'Plat Nomor', 'Tipe', 'Business Unit', 'Jenis BBM', 'Jumlah Pengisian',
            'Total Isi', 'Satuan', 'Total Biaya (Rp)', 'Total Jarak (km)',
            'Standar Efisiensi', 'Satuan Efisiensi', 'Efisiensi Aktual (rata-rata)', 'Deviasi dari Standar (%)', 'Status',
            'Tgl Pengisian Terakhir', 'Jarak Interval Terakhir (km)', 'Efisiensi Interval Terakhir', 'Status Interval Terakhir',
        ], $summaryRows, [
            'E' => $int, 'F' => $dec, 'H' => $int, 'I' => $int, 'J' => $dec, 'L' => $dec, 'M' => '0.0',
            'O' => $date, 'P' => $int, 'Q' => $dec,
        ]);

        $detailSheet = new FuelLogAnalyticsSheet('Detail Pengisian', [
            'Plat Nomor', 'Tipe', 'Business Unit', 'Jenis BBM',
            'Tgl Pengisian Sebelumnya', 'Odometer Sebelumnya (km)', 'Pembanding dari Luar Periode',
            'Tgl Pengisian', 'Odometer (km)', 'Isi ke- (hari itu)',
            'Jumlah Isi', 'Satuan', 'Harga per Satuan (Rp)', 'Biaya (Rp)',
            'Jarak Interval (km)', 'Total Isi Dipakai Hitung (hari itu)', 'Efisiensi Aktual', 'Satuan Efisiensi', 'Standar', 'Deviasi dari Standar (%)', 'Status Efisiensi',
            'Driver', 'Status Verifikasi', 'Diverifikasi Oleh', 'Waktu Verifikasi', 'Catatan', 'ID Log',
        ], $detailRows, [
            'E' => $date, 'F' => $int, 'H' => $date, 'I' => $int,
            'K' => $dec, 'M' => $int, 'N' => $int, 'O' => $int, 'P' => $dec, 'Q' => $dec, 'S' => $dec, 'T' => '0.0',
            'Y' => 'dd/mm/yyyy hh:mm',
        ]);

        $periode = $year === null ? 'Semua data' : ($month ? sprintf('%02d/%d', $month, $year) : 'Tahun ' . $year);
        $vehicleLabel = 'Semua kendaraan';
        if ($request->filled('vehicle_id')) {
            $v = Vehicle::find($request->vehicle_id);
            $vehicleLabel = $v ? $v->plate_number . ' - ' . $v->type : 'ID ' . $request->vehicle_id;
        }
        $infoRows = [
            ['Laporan', 'Analitik Konsumsi BBM / Listrik (DRMS Fuel Logs)'],
            ['Business Unit', $buId ? ($buNames[$buId] ?? $buId) : 'Semua BU'],
            ['Kendaraan', $vehicleLabel],
            ['Periode', $periode],
            ['Jumlah pengisian (non-draft)', $logs->count()],
            ['Jumlah kendaraan', count($summaryRows)],
            ['Diexport oleh', Auth::user()->name ?? '-'],
            ['Tanggal export', now()->format('d/m/Y H:i')],
            ['', ''],
            ['Standar efisiensi', 'BBM 8 km/L, Listrik 6 km/kWh (CP Perjalanan Dinas MAR 2026)'],
            ['Deviasi (%)', '(Standar - Efisiensi aktual) / Standar x 100. Positif = di bawah standar (boros), negatif = lebih irit dari standar.'],
            ['Status', 'Merah: deviasi > 10%. Kuning: deviasi > 5%. Normal: deviasi <= 5% (termasuk yang lebih irit).'],
            ['Jarak & efisiensi', 'Dihitung per pengisian: odometer pengisian ini - odometer pengisian sebelumnya, dibagi jumlah isi pada pengisian ini. Pengisian di hari yang sama tidak digabung.'],
            ['Pengisian pertama di periode', 'Dibandingkan dengan pengisian terakhir sebelum periode (kolom "Pembanding dari Luar Periode" = Ya).'],
            ['Efisiensi Aktual (Ringkasan)', 'Rata-rata efisiensi semua interval yang valid pada periode.'],
            ['Draft', 'Tidak ikut (draft belum punya jumlah isi / harga).'],
            ['Verifikasi', 'Semua pengisian ikut dihitung, termasuk yang belum diverifikasi.'],
        ];
        $infoSheet = new FuelLogAnalyticsSheet('Info & Filter', ['Keterangan', 'Isi'], $infoRows, [], false);

        $filename = 'analitik-bbm-' . now()->format('Ymd-His') . '.xlsx';

        return Excel::download(new FuelLogAnalyticsExport([$summarySheet, $detailSheet, $infoSheet]), $filename);
    }

    /**
     * Pengisian TERAKHIR (verified maupun pending) sebelum $dateFrom untuk tiap kendaraan di $logs.
     * Dipakai sebagai pembanding (odometer awal) untuk pengisian pertama di dalam periode filter.
     * Mengikuti scope BU yang sama dengan query analitik. 2 query saja, tidak per kendaraan.
     *
     * @return array<int, FuelLog>  key = vehicle_id
     */
    private function baselineFillsBefore($logs, $dateFrom, $buId): array
    {
        if (!$dateFrom || $logs->isEmpty()) return [];

        $vehicleIds = $logs->pluck('vehicle_id')->unique()->values()->all();

        $base = fn () => FuelLog::whereIn('vehicle_id', $vehicleIds)
            ->where('is_draft', 0)
            ->whereDate('filling_date', '<', $dateFrom)
            ->when($buId, fn ($q) => $q->whereHas('vehicle', fn ($sq) => $sq->where('business_unit_id', $buId)));

        // Tanggal pengisian terakhir sebelum periode, per kendaraan
        $lastDates = $base()
            ->selectRaw('vehicle_id, MAX(filling_date) as last_date')
            ->groupBy('vehicle_id')
            ->pluck('last_date', 'vehicle_id');
        if ($lastDates->isEmpty()) return [];

        $candidates = $base()->where(function ($w) use ($lastDates) {
            foreach ($lastDates as $vehicleId => $date) {
                $w->orWhere(fn ($q) => $q->where('vehicle_id', $vehicleId)->whereDate('filling_date', $date));
            }
        })->get();

        // Kalau ada beberapa isi di hari yang sama, ambil yang odometernya paling tinggi
        return $candidates->groupBy('vehicle_id')
            ->map(fn ($g) => $g->sortBy([['odometer_start', 'desc'], ['id', 'desc']])->first())
            ->all();
    }

    /**
     * Bangun riwayat pengisian per-pasangan (pengisian sebelumnya -> pengisian
     * sekarang) untuk SATU kendaraan.
     *
     * @param  \Illuminate\Support\Collection  $items  FuelLog milik SATU kendaraan, urut tanggal (lama -> baru)
     * @param  FuelLog|null  $baseline  pengisian terakhir SEBELUM periode filter (kalau ada), jadi
     *                                  pembanding untuk pengisian pertama di periode
     */
    private function buildVehicleFillDetail($items, $baseline = null)
    {
        $vehicle = $items->first()->vehicle ?? null;
        if (!$vehicle) return null;

        $isListrik = ($vehicle->fuel_type === 'Listrik');
        $standard = $isListrik ? 6 : 8;
        $unitLabel = $isListrik ? 'km/kWh' : 'km/L';
        $fuelUnitLabel = $isListrik ? 'kWh' : 'Liter';

        // ----- Riwayat per pasangan pengisian (sebelum vs sekarang) -----
        $rows = [];
        $prev = $baseline;
        $prevIsBaseline = $baseline !== null;
        // Setiap pengisian = SATU baris sendiri, dihitung sendiri-sendiri (TIDAK digabung walau di hari yang sama).
        // Urutan: tanggal -> odometer -> id. Tiap pengisian dibandingkan dengan pengisian TEPAT sebelumnya
        // (atau baseline sebelum periode untuk yang pertama):
        //   jarak     = odometer pengisian ini - odometer pengisian sebelumnya
        //   efisiensi = jarak / liter (kWh) pengisian INI
        $fills = $items->sortBy(fn ($i) => [$i->filling_date->format('Y-m-d'), (int) $i->odometer_start, (int) $i->id])->values();

        foreach ($fills as $fill) {
            $liters = (float) $fill->fuel_liters;

            $distance = null;
            $efficiency = null;
            $deviationPercent = null;
            $warningLevel = null;

            if ($prev !== null && $fill->odometer_start > $prev->odometer_start) {
                $distance = $fill->odometer_start - $prev->odometer_start;
                if ($liters > 0) {
                    $efficiency = round($distance / $liters, 2);
                    $deviationPercent = round((($standard - $efficiency) / $standard) * 100, 1);
                    if ($deviationPercent > 10) {
                        $warningLevel = 'red';
                    } elseif ($deviationPercent > 5) {
                        $warningLevel = 'yellow';
                    } else {
                        $warningLevel = 'normal';
                    }
                }
            }

            $driverName = $fill->driver->name ?? $fill->user->name ?? '-';
            $approverName = $fill->is_verified ? ($fill->verifier->name ?? '-') : null;

            $rows[] = [
                'previous_date'     => $prev->filling_date ?? null,
                'previous_odometer' => $prev->odometer_start ?? null,
                // true = pembanding berasal dari pengisian SEBELUM periode filter
                'previous_outside'  => $prevIsBaseline,
                'current_date'      => $fill->filling_date,
                'current_odometer'  => $fill->odometer_start,
                'liters'            => $fill->fuel_liters,
                'cost'              => $fill->total_cost,
                'distance'          => $distance,
                'efficiency'        => $efficiency,
                'deviation_percent' => $deviationPercent,
                'warning_level'     => $warningLevel,
                // Kunci lama dipertahankan supaya tampilan & popup hitungan tetap jalan:
                // tiap baris membawa hitungannya sendiri, jadi tidak ada lagi "digabung".
                'eff_liters'        => $efficiency !== null ? $liters : null,
                'same_day_count'    => 1,
                'same_day_index'    => 1,
                'carries_day_calc'  => true,
                'entries'           => [[
                    'id'       => $fill->id,
                    'driver'   => $driverName,
                    'approved' => (bool) $fill->is_verified,
                    'approver' => $approverName,
                    'odometer' => $fill->odometer_start,
                    'liters'   => $fill->fuel_liters,
                    'cost'     => $fill->total_cost,
                ]],
                'drivers'           => [$driverName],
                'approvers'         => $approverName ? [$approverName] : [],
                'status'            => $fill->is_verified ? 'approved' : 'pending',
                'approved_count'    => $fill->is_verified ? 1 : 0,
            ];

            $prev = $fill;
            $prevIsBaseline = false;
        }

        return [
            'vehicle'        => $vehicle,
            'unit_label'     => $unitLabel,
            'fuel_unit_label'=> $fuelUnitLabel,
            'standard'       => $standard,
            'rows'           => $rows,
        ];
    }
}