<?php

namespace App\Http\Controllers\BukuTamu;

use App\Http\Controllers\Controller;
use App\Models\BukuTamu\BukuTamu;
use App\Models\BukuTamu\BukuTamuBuka;
use App\Models\BukuTamu\BukuTamuJenis;
use App\Models\BukuTamu\BukuTamuLokasi;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class AdminController extends Controller
{
    /** Input admin: jam masuk paling jauh sekian hari ke belakang (cegah salah isi, mis. 00:01). */
    public const JAM_MASUK_MAKS_HARI = 7;

    /** Daftar tamu per tanggal (default hari ini). */
    public function index(Request $request)
    {
        [$dari, $sampai] = $this->rentang($request);

        $tamu = $this->query($request, $dari, $sampai)
            ->with('lokasi', 'jenis')
            ->orderByDesc('jam_masuk')
            ->paginate(25)
            ->withQueryString();

        $ringkas = $this->query($request, $dari, $sampai)
            ->selectRaw('COUNT(*) AS kunjungan, COALESCE(SUM(jumlah_orang), 0) AS orang, SUM(jam_keluar IS NULL) AS di_dalam')
            ->first();

        $perJenis = $this->query($request, $dari, $sampai)->selectRaw('jenis_id, COUNT(*) AS n')->groupBy('jenis_id')->pluck('n', 'jenis_id');

        $lokasi = BukuTamuLokasi::orderBy('nama')->get();
        $hariIni = $this->tamuHariIniPerLokasi();
        $kuotaPenuh = $lokasi->filter(fn ($l) => $l->is_active && ($hariIni[$l->id] ?? 0) >= $l->batas_harian);

        // Panel "Buka QR": jenis aktif x lokasi aktif, dengan sisa waktu yang sedang terbuka.
        $jenis = BukuTamuJenis::orderByDesc('is_active')->orderBy('urutan')->orderBy('nama')->get();
        $jenisAktif = $jenis->where('is_active', true)->values();
        $terbuka = BukuTamuBuka::terbuka();

        // Auto-refresh hanya kalau rentang yang dilihat mencakup hari ini (data lama tidak akan berubah).
        $pantau = $sampai->gte(today());
        $tanda = $pantau ? $this->tandaData() : null;

        return view('bukutamu.admin.index', compact('tamu', 'ringkas', 'perJenis', 'lokasi', 'jenis', 'jenisAktif', 'terbuka', 'dari', 'sampai', 'kuotaPenuh', 'pantau', 'tanda'));
    }

    /** Resepsionis mencatat tamu dari portal (tamu tanpa HP, QR nonaktif, dll.). */
    public function create()
    {
        $lokasi = BukuTamuLokasi::orderByDesc('is_active')->orderBy('nama')->get();
        $jenis = BukuTamuJenis::aktif()->get();

        return view('bukutamu.admin.create', compact('lokasi', 'jenis'));
    }

    public function store(Request $request)
    {
        $jenis = BukuTamuJenis::where('is_active', true)->find($request->integer('jenis_id'));
        $data = $request->validate(BukuTamu::aturan($jenis) + [
            'jenis_id' => ['required', 'integer', Rule::exists('tb_bukutamu_jenis', 'id')->where('is_active', 1)],
            'lokasi_id' => 'required|integer|exists:tb_bukutamu_lokasi,id',
            'jam_masuk' => 'nullable|date|before_or_equal:' . now()->addMinutes(5)->toDateTimeString()
                . '|after_or_equal:' . now()->subDays(self::JAM_MASUK_MAKS_HARI)->startOfMinute()->toDateTimeString(),
        ], BukuTamu::pesanValidasi() + [
            'jam_masuk.before_or_equal' => 'Jam masuk tidak boleh di masa depan.',
            'jam_masuk.after_or_equal' => 'Jam masuk paling jauh ' . self::JAM_MASUK_MAKS_HARI . ' hari ke belakang.',
        ], BukuTamu::namaAtributJenis($jenis) + ['jenis_id' => 'jenis kunjungan']);

        $data = BukuTamu::rapikan($data);
        $tamu = BukuTamu::create([
            'jam_masuk' => $data['jam_masuk'] ?? now(),
            'diinput_oleh' => Auth::user()->username,
            'ip' => $request->ip(),
        ] + $data);

        return redirect()->route($request->boolean('lagi') ? 'bukutamu.create' : 'bukutamu.index')
            ->with('success', "Tamu {$tamu->nama} dicatat.")
            ->withInput($request->boolean('lagi') ? ['lokasi_id' => $tamu->lokasi_id, 'jenis_id' => $tamu->jenis_id] : []);
    }

    /** Dipanggil halaman Daftar Tamu tiap beberapa detik: berubah kalau ada tamu baru atau data diubah. */
    public function terbaru()
    {
        return response()->json(['tanda' => $this->tandaData()])->header('Cache-Control', 'no-store');
    }

    public function keluar(BukuTamu $tamu)
    {
        if ($tamu->jam_keluar === null) {
            $tamu->update(['jam_keluar' => now(), 'keluar_oleh' => Auth::user()->username]);
        }

        return back()->with('success', "{$tamu->nama} ditandai sudah keluar.");
    }

    public function export(Request $request)
    {
        [$dari, $sampai] = $this->rentang($request);
        $rows = $this->query($request, $dari, $sampai)->with('lokasi', 'jenis')->orderBy('jam_masuk')->get();

        $nama = 'buku-tamu_' . $dari->format('Ymd') . '-' . $sampai->format('Ymd') . '.csv';

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM agar Excel membaca UTF-8
            fputcsv($out, ['Jam Masuk', 'Jam Keluar', 'Lokasi', 'Jenis', 'Nama', 'Instansi', 'No HP', 'Bertemu', 'Keperluan', 'Jumlah Orang', 'Diisi Lewat']);
            foreach ($rows as $r) {
                fputcsv($out, array_map([$this, 'csvAman'], [
                    $r->jam_masuk->format('Y-m-d H:i'),
                    optional($r->jam_keluar)->format('Y-m-d H:i'),
                    optional($r->lokasi)->nama,
                    optional($r->jenis)->nama,
                    $r->nama, $r->instansi, $r->no_hp, $r->bertemu, $r->keperluan, $r->jumlah_orang,
                    $r->diinput_oleh ? 'Admin: ' . $r->diinput_oleh : 'QR',
                ]));
            }
            fclose($out);
        }, $nama, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    // ---------------- Lokasi & QR ----------------

    public function lokasi()
    {
        $lokasi = BukuTamuLokasi::orderBy('nama')->get();
        $hariIni = $this->tamuHariIniPerLokasi();

        return view('bukutamu.admin.lokasi', compact('lokasi', 'hariIni'));
    }

    public function lokasiStore(Request $request)
    {
        $data = $request->validate([
            'nama' => 'required|string|max:100',
            'keterangan' => 'nullable|string|max:255',
            'batas_harian' => 'required|integer|min:1|max:5000',
        ], BukuTamu::pesanUmum(), ['nama' => 'nama lokasi', 'batas_harian' => 'batas harian']);

        BukuTamuLokasi::create($data + [
            'kode' => BukuTamuLokasi::kodeBaru(),
            'is_active' => true,
            'created_by' => Auth::user()->username,
        ]);

        return back()->with('success', 'Lokasi ditambahkan. Silakan cetak QR-nya.');
    }

    public function lokasiToggle(BukuTamuLokasi $lokasi)
    {
        $lokasi->update(['is_active' => !$lokasi->is_active]);

        return back()->with('success', "Lokasi {$lokasi->nama} " . ($lokasi->is_active ? 'diaktifkan.' : 'dinonaktifkan.'));
    }

    public function lokasiBatas(Request $request, BukuTamuLokasi $lokasi)
    {
        $data = $request->validate(['batas_harian' => 'required|integer|min:1|max:5000'], BukuTamu::pesanUmum(), ['batas_harian' => 'batas harian']);
        $lokasi->update($data);

        return back()->with('success', "Batas harian {$lokasi->nama} menjadi {$lokasi->batas_harian} tamu.");
    }

    /** Ganti kode: QR lama yang sudah tercetak langsung tidak berlaku. */
    public function lokasiKodeBaru(BukuTamuLokasi $lokasi)
    {
        $lokasi->update(['kode' => BukuTamuLokasi::kodeBaru()]);

        return back()->with('success', "QR {$lokasi->nama} dibuat ulang. QR lama tidak berlaku lagi, cetak QR yang baru.");
    }

    public function qr(BukuTamuLokasi $lokasi)
    {
        $url = $lokasi->urlScan();
        $svg = QrCode::format('svg')->size(360)->margin(1)->errorCorrection('M')->generate($url);

        return view('bukutamu.admin.qr', compact('lokasi', 'url', 'svg'));
    }

    // ---------------- Buka QR 15 menit ----------------

    /** Buka (atau ulang 15 menit) / tutup QR satu lokasi untuk satu jenis kunjungan. */
    public function buka(Request $request)
    {
        $data = $request->validate([
            'lokasi_id' => ['required', 'integer', Rule::exists('tb_bukutamu_lokasi', 'id')->where('is_active', 1)],
            'jenis_id' => ['required', 'integer', Rule::exists('tb_bukutamu_jenis', 'id')->where('is_active', 1)],
            'aksi' => 'required|in:buka,tutup',
        ], ['lokasi_id.exists' => 'Lokasi tidak aktif.', 'jenis_id.exists' => 'Jenis kunjungan tidak aktif.'] + BukuTamu::pesanUmum());

        $lokasi = BukuTamuLokasi::find($data['lokasi_id']);
        $jenis = BukuTamuJenis::find($data['jenis_id']);

        if ($data['aksi'] === 'tutup') {
            BukuTamuBuka::tutup($lokasi->id, $jenis->id);

            return back()->with('success', "QR {$lokasi->nama} untuk {$jenis->nama} ditutup.");
        }

        BukuTamuBuka::buka($lokasi->id, $jenis->id, Auth::user()->username);

        return back()->with('success', "QR {$lokasi->nama} dibuka untuk {$jenis->nama} sampai "
            . now()->addMinutes(BukuTamuBuka::MENIT)->format('H:i') . '.');
    }

    // ---------------- Jenis kunjungan ----------------

    public function jenis()
    {
        $jenis = BukuTamuJenis::withCount('tamu')->orderByDesc('is_active')->orderBy('urutan')->orderBy('nama')->get();

        return view('bukutamu.admin.jenis', compact('jenis'));
    }

    public function jenisStore(Request $request)
    {
        $data = $this->validasiJenis($request);
        BukuTamuJenis::create($data + ['is_active' => true, 'created_by' => Auth::user()->username]);

        return back()->with('success', "Jenis {$data['nama']} ditambahkan. Buka QR-nya dari halaman Daftar Tamu.");
    }

    public function jenisUpdate(Request $request, BukuTamuJenis $jenis)
    {
        $jenis->update($this->validasiJenis($request, $jenis));

        return back()->with('success', "Jenis {$jenis->nama} disimpan.");
    }

    public function jenisToggle(BukuTamuJenis $jenis)
    {
        $jenis->update(['is_active' => !$jenis->is_active]);
        if (!$jenis->is_active) {
            DB::table(BukuTamuBuka::TABEL)->where('jenis_id', $jenis->id)->delete();
        }

        return back()->with('success', "Jenis {$jenis->nama} " . ($jenis->is_active ? 'diaktifkan.' : 'dinonaktifkan, QR-nya ikut ditutup.'));
    }

    /** Hapus hanya kalau belum pernah dipakai; kalau sudah ada data, cukup dinonaktifkan. */
    public function jenisDestroy(BukuTamuJenis $jenis)
    {
        if ($jenis->tamu()->exists()) {
            return back()->with('error', "Jenis {$jenis->nama} sudah punya data tamu. Nonaktifkan saja.");
        }
        DB::table(BukuTamuBuka::TABEL)->where('jenis_id', $jenis->id)->delete();
        $jenis->delete();

        return back()->with('success', "Jenis {$jenis->nama} dihapus.");
    }

    private function validasiJenis(Request $request, ?BukuTamuJenis $jenis = null): array
    {
        $aturan = [
            'nama' => ['required', 'string', 'max:60', Rule::unique('tb_bukutamu_jenis', 'nama')->ignore($jenis?->id)],
            'keterangan' => 'nullable|string|max:255',
            'urutan' => 'nullable|integer|min:0|max:999',
            'isian' => 'nullable|array',
        ];
        foreach (array_keys(BukuTamuJenis::ISIAN) as $k) {
            $aturan["isian.$k.label"] = 'nullable|string|max:60';
            $aturan["isian.$k.bantu"] = 'nullable|string|max:80';
        }
        $data = $request->validate($aturan, BukuTamu::pesanUmum(), ['nama' => 'nama jenis']);

        $isian = [];
        foreach (BukuTamuJenis::ISIAN as $k => $bawaan) {
            $in = $request->input("isian.$k", []);
            $isian[$k] = [
                'label' => trim((string) ($in['label'] ?? '')) ?: $bawaan['label'],
                'bantu' => trim((string) ($in['bantu'] ?? '')),
                'tampil' => !empty($in['tampil']),
                'wajib' => !empty($in['tampil']) && !empty($in['wajib']),
            ];
        }

        return [
            'nama' => $data['nama'],
            'keterangan' => $data['keterangan'] ?? null,
            'urutan' => (int) ($data['urutan'] ?? 0),
            'isian' => $isian,
        ];
    }

    // ---------------- Helper ----------------

    /** Penanda isi tabel tamu: id terakhir + waktu ubah terakhir. Murah (2 agregat ber-index). */
    private function tandaData(): string
    {
        $r = BukuTamu::selectRaw('MAX(id) AS id, MAX(updated_at) AS ubah')->first();

        return ($r->id ?? 0) . '|' . ($r->ubah ?? '');
    }

    /** [lokasi_id => jumlah tamu hari ini], satu query untuk semua lokasi. */
    private function tamuHariIniPerLokasi(): array
    {
        return BukuTamu::lewatQr()->whereBetween('jam_masuk', [today(), today()->endOfDay()])
            ->selectRaw('lokasi_id, COUNT(*) AS n')
            ->groupBy('lokasi_id')
            ->pluck('n', 'lokasi_id')
            ->map(fn ($n) => (int) $n)
            ->all();
    }

    private function rentang(Request $request): array
    {
        try {
            $dari = Carbon::parse($request->input('dari', today()->toDateString()))->startOfDay();
            $sampai = Carbon::parse($request->input('sampai', $dari->toDateString()))->endOfDay();
        } catch (\Throwable $e) {
            $dari = today()->startOfDay();
            $sampai = today()->endOfDay();
        }

        if ($sampai->lt($dari)) {
            $sampai = $dari->copy()->endOfDay();
        }

        return [$dari, $sampai];
    }

    private function query(Request $request, Carbon $dari, Carbon $sampai)
    {
        return BukuTamu::query()
            ->whereBetween('jam_masuk', [$dari, $sampai])
            ->when($request->filled('lokasi_id'), fn ($q) => $q->where('lokasi_id', $request->integer('lokasi_id')))
            ->when($request->filled('jenis_id'), fn ($q) => $q->where('jenis_id', $request->integer('jenis_id')))
            ->when($request->input('status') === 'di_dalam', fn ($q) => $q->whereNull('jam_keluar'))
            ->when(is_string($request->input('q')) && trim($request->input('q')) !== '', function ($q) use ($request) {
                $kata = '%' . trim($request->input('q')) . '%';
                $q->where(fn ($w) => $w->where('nama', 'like', $kata)
                    ->orWhere('instansi', 'like', $kata)
                    ->orWhere('bertemu', 'like', $kata)
                    ->orWhere('keperluan', 'like', $kata)
                    ->orWhere('no_hp', 'like', $kata));
            });
    }

    /** Cegah formula injection saat CSV dibuka di Excel (isi diketik tamu). */
    private function csvAman($v): string
    {
        $v = (string) $v;

        return ($v !== '' && in_array($v[0], ['=', '+', '-', '@', "\t", "\r"], true)) ? "'" . $v : $v;
    }
}
