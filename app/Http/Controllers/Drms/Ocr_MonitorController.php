<?php

namespace App\Http\Controllers\Drms;

use App\Http\Controllers\Controller;
use App\Models\Ocr_Job;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

/** Monitor OCR (hanya baca). Akses: kolom drms_ocr_monitor di tb_access_menu. */
class Ocr_MonitorController extends Controller
{
    private const PERIODE = [1 => 'Hari ini', 7 => '7 hari terakhir', 30 => '30 hari terakhir'];
    private const PER_HALAMAN = 25;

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
        $hari  = array_key_exists((int) $request->get('hari', 7), self::PERIODE) ? (int) $request->get('hari', 7) : 7;
        $jenis = in_array($request->get('jenis'), ['odometer', 'receipt'], true) ? $request->get('jenis') : '';
        $hasil = in_array($request->get('hasil'), ['cek', 'gagal'], true) ? $request->get('hasil') : '';

        // Job dilayani per server (origin), sama dengan API worker
        $jobs = Ocr_Job::with(['user', 'vehicle'])
            ->where('origin', config('ocr.origin', 'cloud'))
            ->where('created_at', '>=', today()->subDays($hari - 1))
            ->when($jenis, fn ($q) => $q->where('kind', $jenis))
            ->orderByDesc('id')
            ->get()
            ->each(fn ($j) => $j->setAttribute('daftar_masalah', $j->masalah()));

        $selesai = $jobs->where('status', 'done');
        $ringkas = [
            'total'   => $jobs->count(),
            'baik'    => $selesai->filter(fn ($j) => !$j->daftar_masalah)->count(),
            'cek'     => $selesai->filter(fn ($j) => $j->daftar_masalah)->count(),
            'gagal'   => $jobs->where('status', 'failed')->count(),
            'antre'   => $jobs->whereIn('status', ['pending', 'processing'])->count(),
            'detik'   => $selesai->isEmpty() ? null : (int) round($selesai->median(fn ($j) => abs($j->created_at->diffInSeconds($j->updated_at)))),
        ];

        $baris = match ($hasil) {
            'cek'   => $jobs->filter(fn ($j) => $j->daftar_masalah)->values(),
            'gagal' => $jobs->where('status', 'failed')->values(),
            default => $jobs,
        };

        $hal = LengthAwarePaginator::resolveCurrentPage();
        $daftar = new LengthAwarePaginator(
            $baris->forPage($hal, self::PER_HALAMAN), $baris->count(), self::PER_HALAMAN, $hal,
            ['path' => $request->url(), 'query' => $request->only('hari', 'jenis', 'hasil')]
        );

        return view('drms.admin.ocr_monitor', [
            'daftar'  => $daftar,
            'ringkas' => $ringkas,
            'status'  => $this->status(),
            'periode' => self::PERIODE,
            'hari'    => $hari,
            'jenis'   => $jenis,
            'hasil'   => $hasil,
        ]);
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
