<?php

namespace App\Http\Controllers\Drms;

use App\Http\Controllers\Controller;
use App\Models\Ocr_Job;
use App\Services\FileCacheService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

/** Monitor OCR (hanya baca). Akses: kolom drms_ocr_monitor di tb_access_menu. */
class Ocr_MonitorController extends Controller
{
    private const HARI_BAWAAN = 7;
    private const MAKS_HARI = 366; // semua baris periode dinilai di memori
    private const PER_HALAMAN = 25;
    /** Kelompok ringkasan & filter => kode dari Ocr_Job::penilaian(). Tiap foto masuk tepat satu kelompok. */
    private const KELOMPOK = [
        'benar'  => ['benar'],
        'beda'   => ['beda'],
        'kosong' => ['kosong', 'gagal'],
        'belum'  => ['cek', 'belum', 'antre'],
    ];

    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware(function ($request, $next) {
            abort_unless(Auth::user()->canViewOcrMonitor(), 403, 'Anda tidak memiliki akses ke Monitor OCR.');
            return $next($request);
        });
    }

    public function index(Request $request)
    {
        [$dari, $sampai] = $this->periode($request);
        $jenis = in_array($request->get('jenis'), ['odometer', 'receipt'], true) ? $request->get('jenis') : '';
        $hasil = array_key_exists($request->get('hasil'), self::KELOMPOK) ? $request->get('hasil') : '';

        // Job dilayani per server (origin), sama dengan API worker
        $jobs = Ocr_Job::with(['user', 'vehicle'])
            ->where('origin', config('ocr.origin', 'cloud'))
            ->whereBetween('created_at', [$dari, $sampai->copy()->endOfDay()])
            ->when($jenis, fn ($q) => $q->where('kind', $jenis))
            ->orderByDesc('id')
            ->get();
        Ocr_Job::muatLog($jobs);
        $jobs->each(fn ($j) => $j->setAttribute('nilai', $j->penilaian()));

        $kelompok = fn (string $k) => $jobs->filter(fn ($j) => in_array($j->nilai['kode'], self::KELOMPOK[$k], true))->values();
        $selesai  = $jobs->where('status', 'done');
        $ringkas  = [
            'total' => $jobs->count(),
            'antre' => $jobs->whereIn('status', ['pending', 'processing'])->count(),
            'detik' => $selesai->isEmpty() ? null : (int) round($selesai->median(fn ($j) => abs($j->created_at->diffInSeconds($j->updated_at)))),
        ];
        foreach (array_keys(self::KELOMPOK) as $k) {
            $ringkas[$k] = $kelompok($k)->count();
        }

        $baris = $hasil ? $kelompok($hasil) : $jobs;

        $hal = LengthAwarePaginator::resolveCurrentPage();
        $daftar = new LengthAwarePaginator(
            $baris->forPage($hal, self::PER_HALAMAN), $baris->count(), self::PER_HALAMAN, $hal,
            ['path' => $request->url(), 'query' => ['dari' => $dari->toDateString(), 'sampai' => $sampai->toDateString(), 'jenis' => $jenis, 'hasil' => $hasil]]
        );

        return view('drms.admin.ocr_monitor', [
            'daftar'  => $daftar,
            'ringkas' => $ringkas,
            'status'  => $this->status(),
            'dari'    => $dari->toDateString(),
            'sampai'  => $sampai->toDateString(),
            'jenis'   => $jenis,
            'hasil'   => $hasil,
        ]);
    }

    /** Rentang tanggal dari kalender; tanpa pilihan = 7 hari terakhir. @return array{0:Carbon,1:Carbon} */
    private function periode(Request $request): array
    {
        $baca = function (string $nama) use ($request) {
            $v = $request->query($nama);

            return is_string($v) && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $v, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1])
                ? Carbon::parse($v)->startOfDay() : null;
        };
        $dari   = $baca('dari');
        $sampai = $baca('sampai');
        if (! $dari && ! $sampai) {
            return [today()->subDays(self::HARI_BAWAAN - 1), today()];
        }

        $dari   ??= $sampai->copy();
        $sampai ??= $dari->copy();
        if ($dari->gt($sampai)) {
            [$dari, $sampai] = [$sampai, $dari];
        }

        return [$dari->max($sampai->copy()->subDays(self::MAKS_HARI - 1)), $sampai];
    }

    /** Foto yang dibaca OCR. Bila salinan Cloud sudah dihapus, diambil lagi dari server Local. */
    public function foto(Request $request, int $id)
    {
        $job = Ocr_Job::where('origin', config('ocr.origin', 'cloud'))->findOrFail($id);
        $foto = $job->lokasiFoto();
        abort_unless($foto, 404);

        return app(FileCacheService::class)->respond($request, $foto[0], $foto[1], ['Cache-Control' => 'private, max-age=3600']);
    }

    /** Kondisi OCR saat ini, tidak terpengaruh filter. @return array{0:string,1:string,2:string} [warna, judul, keterangan] */
    private function status(): array
    {
        $asal   = fn () => Ocr_Job::where('origin', config('ocr.origin', 'cloud'));
        $macet  = $asal()->whereIn('status', ['pending', 'processing'])->where('created_at', '<', now()->subMinutes(2))->count();
        $sinyal = (int) Cache::get(Ocr_Job::SINYAL_WORKER, 0);
        $kapan  = $sinyal ? Carbon::createFromTimestamp($sinyal, config('app.timezone')) : null;

        if ($macet) {
            return ['merah', 'Antrean macet', $macet . ' foto belum selesai lebih dari 2 menit. Periksa layanan ocr_worker di server kantor.'];
        }
        if ($kapan && $kapan->lt(now()->subMinutes(3))) {
            return ['merah', 'Worker tidak terhubung', 'Terakhir terhubung ' . $kapan->isoFormat('D MMM Y HH:mm') . '. Periksa layanan ocr_worker di server kantor.'];
        }

        $akhir = $asal()->whereIn('status', ['done', 'failed'])->orderByDesc('id')->limit(5)->get(['status', 'updated_at']);
        if ($akhir->where('status', 'failed')->count() >= 3) {
            return ['kuning', 'Banyak foto gagal', $akhir->where('status', 'failed')->count() . ' dari ' . $akhir->count() . ' foto terakhir gagal diproses.'];
        }

        $ket = $akhir->isEmpty() ? 'Belum ada foto yang diproses.' : 'Foto terakhir diproses ' . $akhir->first()->updated_at->isoFormat('D MMM Y HH:mm') . '.';

        return $kapan
            ? ['hijau', 'Normal', 'Worker terhubung. ' . $ket]
            : ['abu', 'Tidak ada antrean macet', 'Sinyal worker belum tercatat di server ini. ' . $ket];
    }
}
