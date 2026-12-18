<?php

namespace App\Http\Controllers;

use App\Models\Mailing;
use App\Models\Pelanggan;
use App\Models\Ekspedisi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use App\Models\GaFile;
use Illuminate\Support\Facades\Storage;
use App\Services\FileCacheService;
use App\Models\User;
use App\Notifications\MailingDiLantai47;
use Illuminate\Support\Facades\Validator;

class MailingController extends Controller
{
    /** Pencarian & scan tanpa tanggal melihat sekian hari ke belakang. */
    private const HARI_CARI = 14;

    private const LANTAI = [41, 42, 43, 45, 46, 47];

    // ================= HELPER FUNCTIONS =================
    private function getUserAccess()
    {
        $username = Auth::user()->username;
        return DB::table('tb_access_menu')->where('username', $username)->first();
    }

    private function getPelangganId()
    {
        $user = Auth::user();
        $pelanggan = Pelanggan::where('id_login', $user->id)->first();
        return $pelanggan ? $pelanggan->id_pelanggan : null;
    }

    /**
     * Admin mailing = punya baris di tb_access_menu dengan mailing_proses = 1.
     * Syarat yang sama dengan sidebar & applyAccessFilter().
     */
    private function isMailingAdmin(): bool
    {
        $accessMenu = $this->getUserAccess();
        return $accessMenu && (int) ($accessMenu->mailing_proses ?? 0) === 1;
    }

    /**
     * User biasa tidak boleh input maupun melihat proses mailing.
     * Dipanggil di awal setiap aksi proses/input, bukan cuma menyembunyikan menu.
     */
    private function authorizeMailingAdmin(): void
    {
        if (!$this->isMailingAdmin()) {
            abort(403, 'Hanya admin mailing yang dapat mengakses fitur ini.');
        }
    }

    private function applyAccessFilter($query)
    {
        $accessMenu = $this->getUserAccess();
        if (!$accessMenu || (isset($accessMenu->mailing_proses) && $accessMenu->mailing_proses != 1)) {
            $pelangganId = $this->getPelangganId();
            if ($pelangganId) {
                $query->where(function($q) use ($pelangganId) {
                    $q->where('mailing_keterangan', 'LIKE', "Pelanggan ID: {$pelangganId} - %")
                      ->orWhere('mailing_keterangan', 'LIKE', "Pelanggan ID: {$pelangganId} %")
                      ->orWhere('mailing_keterangan', 'LIKE', "%Pelanggan ID: {$pelangganId} - %")
                      ->orWhere('mailing_keterangan', 'LIKE', "%Pelanggan ID: {$pelangganId} %");
                });
            } else {
                $query->whereRaw('1 = 0');
            }
        }
        return $query;
    }

    /**
     * Kompres gambar ke maksimal ukuran (dalam MB)
     * 
     * @param string $sourcePath Path file asli
     * @param string $destPath Path tujuan
     * @param float $maxSizeMB Ukuran maksimal dalam MB (default 1.5)
     * @return bool True jika berhasil
     */
    private function compressImage($sourcePath, $destPath, $maxSizeMB = 1.5)
    {
        if (!file_exists($sourcePath)) {
            return false;
        }

        $info = getimagesize($sourcePath);
        if (!$info) return false;

        $mime = $info['mime'];
        $maxSizeBytes = $maxSizeMB * 1024 * 1024;

        // Jika ukuran awal sudah <= limit, cukup copy
        if (filesize($sourcePath) <= $maxSizeBytes) {
            if ($sourcePath !== $destPath) {
                copy($sourcePath, $destPath);
            }
            return true;
        }

        // Buka gambar asli
        switch ($mime) {
            case 'image/jpeg':
                $src = imagecreatefromjpeg($sourcePath);
                break;
            case 'image/png':
                $src = imagecreatefrompng($sourcePath);
                break;
            case 'image/webp':
                $src = imagecreatefromwebp($sourcePath);
                break;
            default:
                return false;
        }
        if (!$src) return false;

        // Konversi PNG ke JPEG (lebih kecil)
        if ($mime === 'image/png') {
            $width = imagesx($src);
            $height = imagesy($src);
            $jpeg = imagecreatetruecolor($width, $height);
            $white = imagecolorallocate($jpeg, 255, 255, 255);
            imagefill($jpeg, 0, 0, $white);
            imagecopy($jpeg, $src, 0, 0, 0, 0, $width, $height);
            imagedestroy($src);
            $src = $jpeg;
            $mime = 'image/jpeg';
        }

        // Loop kompresi dengan kualitas menurun
        $quality = 90;
        $minQuality = 20;
        $tempPath = $destPath . '.tmp';
        $success = false;

        while ($quality >= $minQuality) {
            if ($mime === 'image/jpeg') {
                imagejpeg($src, $tempPath, $quality);
            } elseif ($mime === 'image/webp') {
                imagewebp($src, $tempPath, $quality);
            } else {
                imagejpeg($src, $tempPath, $quality);
            }
            clearstatcache();
            if (filesize($tempPath) <= $maxSizeBytes) {
                rename($tempPath, $destPath);
                $success = true;
                break;
            }
            $quality -= 5;
        }

        if (!$success && file_exists($tempPath)) {
            rename($tempPath, $destPath);
            $success = true;
        }

        imagedestroy($src);
        return $success;
    }

    private function files(): FileCacheService
    {
        return app(FileCacheService::class);
    }

    /**
     * Daftarkan foto final ke sistem penyimpanan GA Portal (Cloud cache + Local master).
     * Gagal mendaftar tidak boleh menggagalkan proses bisnis; file tetap bisa
     * didaftarkan nanti lewat `php artisan gafiles:backfill-mailing`.
     */
    private function registerPhoto(string $path): void
    {
        try {
            $this->files()->register('public', $path);
        } catch (\Throwable $e) {
            Log::error('GaFiles register gagal: ' . $path . ' - ' . $e->getMessage());
        }
    }

    private function ensureDirectoryExists()
    {
        $tempDir = storage_path('app/public/temp');
        $mailingDir = storage_path('app/public/mailing-foto');
        if (!is_dir($tempDir)) mkdir($tempDir, 0755, true);
        if (!is_dir($mailingDir)) mkdir($mailingDir, 0755, true);
    }

    // ================= MAIN METHODS =================
    public function index()
    {
        $query = Mailing::where('mailing_status', 'Selesai');
        $query = $this->applyAccessFilter($query);
        $accessMenu = $this->getUserAccess();
        $canViewAll = $accessMenu && isset($accessMenu->mailing_proses) && $accessMenu->mailing_proses == 1;
        $pelangganId = $this->getPelangganId();

        if (request('search')) {
            $searchTerm = request('search');
            $query->where(function($q) use ($searchTerm) {
                $q->where('mailing_resi', 'like', '%' . $searchTerm . '%')
                  ->orWhere('mailing_pengirim', 'like', '%' . $searchTerm . '%')
                  ->orWhere('mailing_penerima', 'like', '%' . $searchTerm . '%')
                  ->orWhere('mailing_penerima_distribusi', 'like', '%' . $searchTerm . '%')
                  ->orWhere('mailing_expedisi', 'like', '%' . $searchTerm . '%')
                  ->orWhere('mailing_keterangan', 'like', '%' . $searchTerm . '%');
            });
        }
        if (request('start_date')) {
            $query->whereDate('mailing_tanggal_selesai', '>=', request('start_date'));
        }
        if (request('end_date')) {
            $query->whereDate('mailing_tanggal_selesai', '<=', request('end_date'));
        }

        // withQueryString(): link halaman berikutnya membawa semua filter (search, start_date, end_date)
        $mailings = $query->orderBy('mailing_tanggal_selesai', 'desc')->paginate(50)->withQueryString();

        // User biasa: dokumen miliknya yang tercatat masih di Lantai 47 (tujuan notifikasi lonceng)
        $siapDiambil = $canViewAll ? collect() : $this->applyAccessFilter(
            Mailing::where('mailing_status', 'Lantai 47')
                ->where('mailing_tanggal_input', '>=', today()->subDays(self::HARI_CARI))
        )->orderByDesc('mailing_tanggal_ob47')->limit(20)->get();

        return view('mailing.index', compact('mailings', 'canViewAll', 'pelangganId', 'siapDiambil'));
    }

    /**
     * Grafik: jumlah mailing yang sudah diserahkan ke user (status Selesai) per bulan, satu tahun.
     * Khusus admin mailing (mailing_proses = 1); user lain mendapat 403. Menu sidebarnya memakai syarat yang sama.
     */
    public function chart(Request $request)
    {
        $accessMenu = $this->getUserAccess();
        if (!$accessMenu || (int) ($accessMenu->mailing_proses ?? 0) !== 1) {
            abort(403, 'Grafik mailing hanya untuk admin.');
        }

        $tahunIni  = (int) now()->format('Y');
        $minTanggal = Mailing::where('mailing_status', 'Selesai')->whereNotNull('mailing_tanggal_selesai')->min('mailing_tanggal_selesai');
        $tahunAwal = $minTanggal ? min((int) substr((string) $minTanggal, 0, 4), $tahunIni) : $tahunIni;
        $tahunAwal = max($tahunAwal, 2000);

        $tahun = (int) $request->input('tahun', $tahunIni);
        if ($tahun < $tahunAwal || $tahun > $tahunIni) {
            $tahun = $tahunIni;
        }

        // Jumlah per bulan berdasarkan tanggal diserahkan (mailing_tanggal_selesai)
        $perBulan = Mailing::where('mailing_status', 'Selesai')
            ->whereYear('mailing_tanggal_selesai', $tahun)
            ->selectRaw('MONTH(mailing_tanggal_selesai) as bln, COUNT(*) as jml')
            ->groupBy('bln')
            ->pluck('jml', 'bln');

        $counts = [];
        for ($m = 1; $m <= 12; $m++) {
            $counts[] = (int) ($perBulan[$m] ?? 0);
        }

        // Bulan berjalan: tahun ini sampai bulan ini; tahun lalu 12 (bulan terakhir)
        $bulanBerjalan = $tahun === $tahunIni ? (int) now()->format('n') : 12;
        $total   = array_sum($counts);
        // Jumlah mailing diserahkan pada bulan berjalan (tahun lalu: bulan terakhir, Des)
        $jmlBulanIni = $bulanBerjalan > 0 ? (int) $counts[$bulanBerjalan - 1] : 0;
        $maxJml  = max($counts);
        $bulanTertinggi = $maxJml > 0 ? array_search($maxJml, $counts, true) : null;

        $labels = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        $years  = range($tahunIni, $tahunAwal);

        return view('mailing.chart', compact('tahun', 'years', 'labels', 'counts', 'total', 'jmlBulanIni', 'maxJml', 'bulanTertinggi', 'bulanBerjalan'));
    }

    public function proses(Request $request)
    {
        $this->authorizeMailingAdmin();
        $canViewAll = true;
        $pelangganId = $this->getPelangganId();

        [$mulai, $akhir] = $this->rentangProses($request);
        $kata = trim((string) $request->input('search'));

        $query = Mailing::whereIn('mailing_status', ['Mailing Room', 'Lantai 47'])
            ->where('mailing_tanggal_input', '>=', $mulai)
            ->where('mailing_tanggal_input', '<', $akhir->copy()->addDay());

        if ($kata !== '') {
            $this->filterKata($query, $kata);
        }
        if ($request->filled('lantai')) {
            $query->where('mailing_lantai', $request->input('lantai'));
        }

        // Jumlah per tab dihitung sebelum filter status, supaya angka tab lain tetap terlihat
        $jumlahStatus = (clone $query)->selectRaw('mailing_status, COUNT(*) as jml')
            ->groupBy('mailing_status')->pluck('jml', 'mailing_status');

        if (in_array($request->input('status'), ['Mailing Room', 'Lantai 47'], true)) {
            $query->where('mailing_status', $request->input('status'));
        }

        $mailings = $query->orderBy('mailing_tanggal_input', 'desc')->paginate(50)->withQueryString();
        $pelanggans = Pelanggan::orderBy('nama_pelanggan', 'asc')->get(['id_pelanggan', 'nama_pelanggan']);

        // Dicari tetapi sudah diserahkan: beri tahu, jangan hanya "tidak ada data"
        $sudahSelesai = collect();
        if ($kata !== '') {
            $selesai = Mailing::where('mailing_status', 'Selesai')
                ->where('mailing_tanggal_input', '>=', $mulai)
                ->where('mailing_tanggal_input', '<', $akhir->copy()->addDay());
            $this->filterKata($selesai, $kata);
            $sudahSelesai = $selesai->orderByDesc('mailing_tanggal_selesai')->limit(5)->get();
        }

        return view('mailing.proses', compact(
            'mailings', 'pelanggans', 'canViewAll', 'pelangganId', 'mulai', 'akhir', 'jumlahStatus', 'sudahSelesai'
        ) + ['hariCari' => self::HARI_CARI, 'daftarLantai' => self::LANTAI]);
    }

    /**
     * Rentang tanggal halaman Proses. Tanggal yang diisi user selalu dipakai.
     * Tanpa tanggal: hari ini, atau HARI_CARI hari terakhir bila sedang mencari.
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    private function rentangProses(Request $request): array
    {
        $baca = function (string $key) use ($request): ?Carbon {
            try {
                return $request->filled($key) ? Carbon::createFromFormat('!Y-m-d', $request->input($key)) : null;
            } catch (\Throwable $e) {
                return null;
            }
        };

        $mulai = $baca('start_date');
        $akhir = $baca('end_date');

        if (!$mulai && !$akhir) {
            $mencari = trim((string) $request->input('search')) !== '';
            return [$mencari ? today()->subDays(self::HARI_CARI) : today(), today()];
        }

        $akhir ??= $mulai->greaterThan(today()) ? $mulai->copy() : today();
        $mulai ??= $akhir->copy()->subDays(self::HARI_CARI);

        return [$mulai, $akhir];
    }

    private function filterKata($query, string $kata): void
    {
        $like = '%' . addcslashes($kata, '\\%_') . '%';
        $query->where(function ($q) use ($like) {
            foreach (['resi', 'pengirim', 'penerima', 'expedisi', 'lantai', 'keterangan'] as $kolom) {
                $q->orWhere('mailing_' . $kolom, 'like', $like);
            }
        });
    }

    /**
     * Cari resi untuk scan barcode: yang sama persis dulu, baru yang mengandung kode itu
     * (sebagian resi diketik dengan teks tambahan, mis. "8806089021-FIRST LOGSTIK").
     */
    public function cariResi(Request $request)
    {
        $this->authorizeMailingAdmin();
        $resi = trim((string) $request->input('resi'));
        if (mb_strlen($resi) < 4 || mb_strlen($resi) > 100) {
            return response()->json(['persis' => false, 'data' => []]);
        }

        $dasar = fn () => Mailing::whereIn('mailing_status', ['Mailing Room', 'Lantai 47', 'Selesai'])
            ->where('mailing_tanggal_input', '>=', today()->subDays(self::HARI_CARI))
            ->orderByRaw("mailing_status = 'Selesai'")
            ->orderByDesc('id_mailing')
            ->limit(10);

        $hasil = $dasar()->where('mailing_resi', $resi)->get();
        $persis = $hasil->isNotEmpty();
        if (!$persis && !$request->boolean('persis')) {
            $hasil = $dasar()->where('mailing_resi', 'like', '%' . addcslashes($resi, '\\%_') . '%')->get();
        }

        return response()->json([
            'persis' => $persis,
            'data' => $hasil->map(fn (Mailing $m) => [
                'id' => (string) $m->id_mailing,
                'resi' => $m->mailing_resi,
                'pengirim' => $m->mailing_pengirim,
                'penerima' => $m->mailing_penerima,
                'lantai' => $m->mailing_lantai,
                'ekspedisi' => $m->mailing_expedisi,
                'status' => $m->mailing_status,
                'tanggal_input' => $m->mailing_tanggal_input?->format('d M Y, H:i'),
                'diterima_oleh' => $m->mailing_penerima_distribusi,
                'tanggal_selesai' => $m->mailing_tanggal_selesai?->format('d M Y, H:i'),
            ])->values(),
        ]);
    }

    /**
     * Saran "Diterima oleh": nama terdaftar yang mirip nama di paket, lalu orang yang biasa
     * mengambil untuk nama tersebut. Yang menerima sering bukan orang yang dituju
     * (1 tim / sudah resign), jadi ini hanya saran dan tidak pernah terisi otomatis.
     */
    public function saranPenerima(Request $request)
    {
        $this->authorizeMailingAdmin();
        $ids = array_slice(array_filter((array) $request->input('ids', []), 'is_numeric'), 0, 200);
        $tujuan = Mailing::whereIn('id_mailing', $ids)->pluck('mailing_penerima')
            ->map(fn ($n) => trim((string) $n))->filter()
            ->unique(fn ($n) => mb_strtolower($n))->take(10)->values();

        if ($tujuan->isEmpty()) {
            return response()->json(['tujuan' => [], 'saran' => []]);
        }

        $riwayat = Mailing::where('mailing_status', 'Selesai')
            ->whereIn('mailing_penerima', $tujuan)
            ->where('mailing_tanggal_input', '>=', now()->subDays(180))
            ->where('mailing_penerima_distribusi', '<>', '')
            ->selectRaw('mailing_penerima_distribusi as nama, COUNT(*) as jml')
            ->groupBy('mailing_penerima_distribusi')
            ->orderByDesc('jml')->limit(8)->get();

        // tb_pelanggan beda collation dengan tb_mailing, jadi query terpisah (bukan JOIN)
        $terdaftar = Pelanggan::whereIn('nama_pelanggan', $riwayat->pluck('nama'))
            ->get(['id_pelanggan', 'nama_pelanggan'])
            ->keyBy(fn ($p) => mb_strtolower(trim($p->nama_pelanggan)));

        $saran = [];
        $tambah = function (string $nama, $id, int $kali) use (&$saran) {
            $key = mb_strtolower(trim($nama));
            $saran[$key] ??= ['id' => $id ? (string) $id : '', 'nama' => trim($nama), 'kali' => $kali];
        };

        foreach ($tujuan as $nama) {
            if (mb_strlen($nama) < 3) {
                continue;
            }
            Pelanggan::where('nama_pelanggan', 'like', addcslashes($nama, '\\%_') . '%')
                ->orderBy('nama_pelanggan')->limit(3)->get(['id_pelanggan', 'nama_pelanggan'])
                ->each(function ($p) use ($tambah, $riwayat) {
                    $kali = $riwayat->first(fn ($r) => mb_strtolower(trim($r->nama)) === mb_strtolower(trim($p->nama_pelanggan)));
                    $tambah($p->nama_pelanggan, $p->id_pelanggan, (int) ($kali->jml ?? 0));
                });
        }
        foreach ($riwayat as $r) {
            $tambah($r->nama, $terdaftar[mb_strtolower(trim($r->nama))]->id_pelanggan ?? null, (int) $r->jml);
        }

        // Nama terdaftar didahulukan karena arsipnya akan muncul di akun penerima
        $saran = collect($saran)->sortBy([
            fn ($a, $b) => ($b['id'] !== '') <=> ($a['id'] !== ''),
            fn ($a, $b) => $b['kali'] <=> $a['kali'],
        ])->take(8)->values();

        return response()->json(['tujuan' => $tujuan, 'saran' => $saran]);
    }

    /**
     * Notifikasi lonceng ke orang yang dituju, hanya bila nama di paket cocok dengan tepat satu pelanggan.
     * Gagal kirim tidak boleh menggagalkan perpindahan status.
     */
    private function notifikasiLantai47(iterable $mailings): void
    {
        try {
            $perNama = collect($mailings)->groupBy(fn ($m) => mb_strtolower(trim((string) $m->mailing_penerima)))->forget('');
            if ($perNama->isEmpty()) {
                return;
            }
            $pelanggan = Pelanggan::whereIn('nama_pelanggan', $perNama->keys())->whereNotNull('id_login')
                ->get(['id_login', 'nama_pelanggan'])
                ->groupBy(fn ($p) => mb_strtolower(trim($p->nama_pelanggan)));

            foreach ($perNama as $nama => $items) {
                $cocok = $pelanggan->get($nama);
                if ($cocok && $cocok->count() === 1) {
                    User::find($cocok->first()->id_login)
                        ?->notify(new MailingDiLantai47($items->pluck('mailing_resi')->all()));
                }
            }
        } catch (\Throwable $e) {
            Log::warning('Notifikasi mailing Lantai 47 gagal: ' . $e->getMessage());
        }
    }

    /**
     * Bulk selesaikan mailing - dengan kompresi di server
     */
    public function bulkSelesai(Request $request)
    {
        $this->authorizeMailingAdmin();
        $request->validate([
            'mailing_ids' => 'required|array|min:1',
            'mailing_ids.*' => 'exists:tb_mailing,id_mailing',
            'mailing_foto' => 'required|image', // tanpa max, karena batasan sudah di .user.ini
            'penerima_id' => 'nullable|exists:tb_pelanggan,id_pelanggan',
            'mailing_penerima_distribusi' => 'required|string|max:100',
        ]);

        DB::beginTransaction();

        try {
            $this->ensureDirectoryExists();

            $file = $request->file('mailing_foto');
            $originalExtension = $file->getClientOriginalExtension();
            $fileName = 'bulk_' . time() . '_' . auth()->id() . '.' . $originalExtension;

            // Simpan sementara
            $tempPath = $file->storeAs('temp', $fileName, 'public');
            $fullTempPath = storage_path('app/public/' . $tempPath);

            $finalPath = 'mailing-foto/' . $fileName;
            $fullFinalPath = storage_path('app/public/' . $finalPath);

            // Kompres gambar (server-side)
            $compressSuccess = $this->compressImage($fullTempPath, $fullFinalPath, 1.5);

            if ($compressSuccess) {
                if (file_exists($fullTempPath)) unlink($fullTempPath);
                $storedPath = $finalPath;
            } else {
                // fallback: gunakan file asli jika kompres gagal
                $storedPath = $tempPath;
            }

            // Tentukan penerima
            $pelanggan = $request->filled('penerima_id') ? Pelanggan::find($request->penerima_id) : null;
            $penerimaNama = trim($pelanggan ? $pelanggan->nama_pelanggan : (string) $request->mailing_penerima_distribusi);

            $now = now()->format('Y-m-d H:i:s');
            $userId = auth()->id();

            // Format "Pelanggan ID: X - Nama" dibaca applyAccessFilter(), jadi arsip langsung
            // terlihat di akun penerima (cron_mailing_update melewati baris yang sudah punya).
            $catatan = " | Selesai: {$now} oleh {$penerimaNama}"
                . ($pelanggan ? " | Pelanggan ID: {$pelanggan->id_pelanggan} - {$penerimaNama}" : '');

            $updated = DB::table('tb_mailing')
                ->whereIn('id_mailing', $request->mailing_ids)
                ->where('mailing_status', 'Lantai 47')
                ->update([
                    'mailing_status' => 'Selesai',
                    'mailing_tanggal_selesai' => $now,
                    'mailing_selesai_by' => $userId,
                    'mailing_foto' => $storedPath,
                    'mailing_penerima_distribusi' => $penerimaNama,
                    'mailing_keterangan' => DB::raw("CONCAT(COALESCE(mailing_keterangan, ''), " . DB::getPdo()->quote($catatan) . ')'),
                    'updated_at' => $now
                ]);

            DB::commit();

            $this->registerPhoto($storedPath);

            return redirect()->route('mailing.proses')
                ->with('success', "✅ {$updated} mailing berhasil diselesaikan (foto dikompres ≤ 1.5 MB)");

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal menyelesaikan mailing: ' . $e->getMessage())->withInput();
        }
    }

    /**
     * Single selesai - dengan kompresi server
     */
    public function selesai(Request $request, $id)
    {
        $this->authorizeMailingAdmin();
        try {
            $validated = $request->validate([
                'mailing_foto' => 'required|image',
                'mailing_penerima_distribusi' => 'required|string|max:255',
                'penerima_id' => 'nullable|string|max:100',
            ]);

            $mailing = Mailing::findOrFail($id);

            if ($request->hasFile('mailing_foto')) {
                $file = $request->file('mailing_foto');
                $fileName = 'mailing_' . $id . '_' . time() . '.' . $file->getClientOriginalExtension();

                $this->ensureDirectoryExists();
                $tempPath = $file->storeAs('temp', $fileName, 'public');
                $fullTempPath = storage_path('app/public/' . $tempPath);

                $finalPath = 'mailing-foto/' . $fileName;
                $fullFinalPath = storage_path('app/public/' . $finalPath);

                if ($this->compressImage($fullTempPath, $fullFinalPath, 1.5)) {
                    if (file_exists($fullTempPath)) unlink($fullTempPath);
                    $path = $finalPath;
                } else {
                    $path = $tempPath;
                }

                $updateData = [
                    'mailing_status' => 'Selesai',
                    'mailing_tanggal_selesai' => now(),
                    'mailing_selesai_by' => auth()->id(),
                    'mailing_foto' => $path,
                    'mailing_penerima_distribusi' => $validated['mailing_penerima_distribusi'],
                ];

                if ($request->filled('penerima_id')) {
                    if (is_numeric($request->penerima_id)) {
                        $pelanggan = Pelanggan::find($request->penerima_id);
                        $keteranganBaru = $pelanggan ? "Pelanggan ID: {$request->penerima_id} - {$pelanggan->nama_pelanggan}" : "Pelanggan ID: {$request->penerima_id} - Tidak Dikenal";
                    } else {
                        $keteranganBaru = "Penerima ID: {$request->penerima_id}";
                    }
                    $updateData['mailing_keterangan'] = trim(($mailing->mailing_keterangan ?: '') . ' | ' . $keteranganBaru);
                }

                $mailing->update($updateData);
                $this->registerPhoto($path);
                return back()->with('success', 'Mailing selesai (foto dikompres ≤ 1.5 MB)');
            }
            return back()->with('error', 'Foto tidak ditemukan');
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal: ' . $e->getMessage());
        }
    }

    public function storeBulk(Request $request)
    {
        $this->authorizeMailingAdmin();
        $request->validate(['mailings' => 'required|array|min:1']);

        $user = Auth::user();
        $pelanggan = Pelanggan::where('id_login', $user->id)->first();
        $keteranganAwal = $pelanggan ? "Pelanggan ID: {$pelanggan->id_pelanggan} - {$pelanggan->nama_pelanggan}" : '';
        $ekspedisi = Ekspedisi::pluck('nama_ekspedisi', 'id_ekspedisi')->map(fn ($n) => $this->rapikan($n));

        $count = 0;
        $gagal = [];
        foreach ($request->input('mailings') as $baris) {
            $baris = collect(is_array($baris) ? $baris : [])
                ->only(['mailing_resi', 'mailing_pengirim', 'mailing_penerima', 'mailing_lantai', 'id_ekspedisi'])
                ->map(fn ($v) => is_scalar($v) ? trim((string) $v) : '')->all();

            $validator = Validator::make($baris, [
                'mailing_resi' => 'required|max:100',
                'mailing_pengirim' => 'required|max:100',
                'mailing_penerima' => 'required|max:100',
                'mailing_lantai' => 'required|in:' . implode(',', self::LANTAI),
                'id_ekspedisi' => 'required|in:' . $ekspedisi->keys()->implode(','),
            ], [
                'required' => ':attribute belum diisi',
                'max' => ':attribute terlalu panjang (maks. :max huruf)',
                'in' => ':attribute tidak dikenal',
            ], [
                'mailing_resi' => 'Resi', 'mailing_pengirim' => 'Pengirim', 'mailing_penerima' => 'Penerima',
                'mailing_lantai' => 'Lantai', 'id_ekspedisi' => 'Ekspedisi',
            ]);

            if ($validator->fails()) {
                $gagal[] = $baris + ['alasan' => implode(', ', $validator->errors()->all())];
                continue;
            }

            try {
                Mailing::create([
                    'mailing_resi' => $baris['mailing_resi'],
                    'mailing_pengirim' => $baris['mailing_pengirim'],
                    'mailing_penerima' => $baris['mailing_penerima'],
                    'mailing_lantai' => $baris['mailing_lantai'],
                    'mailing_expedisi' => $ekspedisi[$baris['id_ekspedisi']],
                    'mailing_status' => 'Mailing Room',
                    'mailing_prioritas' => 'Normal',
                    'mailing_tanggal_input' => now(),
                    'mailing_input_by' => $user->id,
                    'mailing_keterangan' => $keteranganAwal,
                ]);
                $count++;
            } catch (\Throwable $e) {
                Log::error('Input mailing gagal: ' . $e->getMessage());
                $gagal[] = $baris + ['alasan' => 'Gagal disimpan ke database, coba simpan lagi'];
            }
        }

        // Baris gagal dikembalikan ke form supaya tidak hilang dan tidak perlu diketik ulang
        if ($gagal) {
            $redirect = redirect()->route('mailing.create')->with('baris_gagal', $gagal)
                ->with('error', count($gagal) . ' mailing BELUM tersimpan. Perbaiki baris di bawah lalu simpan lagi.');
            return $count > 0 ? $redirect->with('success', "{$count} mailing berhasil ditambahkan.") : $redirect;
        }

        return redirect()->route('mailing.proses')->with('success', "✅ {$count} mailing berhasil ditambahkan!");
    }

    /** Sebagian nama ekspedisi di database berisi baris baru / spasi khusus. */
    private function rapikan(?string $teks): string
    {
        return trim(preg_replace('/\s+/u', ' ', (string) $teks));
    }

    public function create()
    {
        $this->authorizeMailingAdmin();
        $ekspedisi = Ekspedisi::orderBy('nama_ekspedisi')->get(['id_ekspedisi', 'nama_ekspedisi'])
            ->map(fn ($e) => ['id' => $e->id_ekspedisi, 'nama' => $this->rapikan($e->nama_ekspedisi)]);
        $pelanggans = Pelanggan::orderBy('nama_pelanggan')->pluck('nama_pelanggan')
            ->map(fn ($n) => trim((string) $n))->filter()->unique()->values();

        return view('mailing.create', compact('ekspedisi', 'pelanggans') + [
            'daftarLantai' => self::LANTAI,
            'barisGagal' => session('baris_gagal', []),
        ]);
    }

    /**
     * Foto baru ada di disk 'public'. Sebagian foto lama hanya tersimpan di disk 'local'
     * (storage/app/private) dengan path yang sama, jadi dicari ke sana bila tidak ada di 'public'.
     */
    private function diskFoto(string $path): string
    {
        $path = $this->files()->normalize($path);
        $ada = fn (string $disk) => Storage::disk($disk)->exists($path)
            || GaFile::lookup($disk, $path)?->isLocalVerified();

        return ! $ada('public') && $ada('local') ? 'local' : 'public';
    }

    public function viewFoto(Request $request, $id)
    {
        // User biasa hanya boleh membuka foto mailing miliknya (filter sama dengan Arsip)
        $mailing = $this->applyAccessFilter(Mailing::query())->where('id_mailing', $id)->firstOrFail();
        if (!$mailing->mailing_foto) abort(404, 'Foto tidak ditemukan');

        // Cloud punya file -> tampil langsung. Tidak ada di Cloud tetapi aman di Local ->
        // buat request pengambilan (202) dan loader di browser menunggu otomatis.
        return $this->files()->respond($request, $this->diskFoto($mailing->mailing_foto), $mailing->mailing_foto, [
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }

    public function bulkLantai47(Request $request)
    {
        $this->authorizeMailingAdmin();
        $request->validate(['mailing_ids' => 'required|array|min:1', 'mailing_ids.*' => 'exists:tb_mailing,id_mailing']);
        try {
            $pindah = Mailing::whereIn('id_mailing', $request->mailing_ids)
                ->where('mailing_status', 'Mailing Room')->get(['id_mailing', 'mailing_resi', 'mailing_penerima']);
            $updated = DB::table('tb_mailing')
                ->whereIn('id_mailing', $pindah->pluck('id_mailing'))
                ->where('mailing_status', 'Mailing Room')
                ->update(['mailing_status' => 'Lantai 47', 'mailing_tanggal_ob47' => now(), 'mailing_ob47_by' => auth()->id()]);
            $this->notifikasiLantai47($pindah);
            return redirect()->route('mailing.proses')->with('success', "✅ {$updated} mailing dipindahkan ke Lantai 47");
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal memproses: ' . $e->getMessage());
        }
    }

    public function lantai47Get($id)
    {
        $this->authorizeMailingAdmin();
        try {
            $mailing = Mailing::findOrFail($id);
            if ($mailing->mailing_status !== 'Mailing Room') return back()->with('error', 'Status harus "Mailing Room"');
            DB::table('tb_mailing')->where('id_mailing', $id)->update(['mailing_status' => 'Lantai 47', 'mailing_tanggal_ob47' => now(), 'mailing_ob47_by' => auth()->id()]);
            return back()->with('success', 'Status berhasil diperbarui ke Lantai 47');
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal: ' . $e->getMessage());
        }
    }

    public function selesaiGet($id)
    {
        $this->authorizeMailingAdmin();
        $mailing = Mailing::findOrFail($id);
        $pelanggans = Pelanggan::orderBy('nama_pelanggan')->get();
        return view('mailing.complete-form', compact('mailing', 'pelanggans'));
    }

    public function getPelanggans()
    {
        $this->authorizeMailingAdmin();
        try {
            return response()->json(Pelanggan::orderBy('nama_pelanggan')->select('id_pelanggan', 'nama_pelanggan')->get());
        } catch (\Exception $e) {
            return response()->json([], 500);
        }
    }

    public function lantai47($id)
    {
        $this->authorizeMailingAdmin();
        try {
            $mailing = Mailing::findOrFail($id);
            if ($mailing->mailing_status !== 'Mailing Room') return back()->with('error', 'Status harus "Mailing Room"');
            $mailing->update(['mailing_status' => 'Lantai 47', 'mailing_tanggal_ob47' => now(), 'mailing_ob47_by' => auth()->id()]);
            $this->notifikasiLantai47([$mailing]);
            return back()->with('success', 'Status berhasil diperbarui ke Lantai 47');
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal: ' . $e->getMessage());
        }
    }
}