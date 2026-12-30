<?php

namespace App\Http\Controllers\Drms;

use App\Http\Controllers\Controller;
use App\Models\Drms\Vehicle;
use App\Models\Ocr_Job;
use App\Models\User;
use App\Services\FileCacheService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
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
        'kosong' => ['kosong'],
        'bukan'  => ['bukan'],
        'cek'    => ['cek'],
        'gagal'  => ['gagal'],
        'belum'  => ['belum'],
        'antre'  => ['antre'],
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
        $hasil = array_key_exists($request->get('hasil'), self::KELOMPOK) || $request->get('hasil') === 'lama'
            ? $request->get('hasil') : '';
        $driver    = ctype_digit((string) $request->get('driver')) ? (int) $request->get('driver') : null;
        $kendaraan = ctype_digit((string) $request->get('kendaraan')) ? (int) $request->get('kendaraan') : null;

        // Filter yang ikut dibawa di semua tautan (kartu, halaman, pembatas uji coba)
        $param = array_filter([
            'dari' => $dari->toDateString(), 'sampai' => $sampai->toDateString(),
            'jenis' => $jenis, 'driver' => $driver, 'kendaraan' => $kendaraan,
        ]);

        // Job dilayani per server (origin), sama dengan API worker
        $jobs = Ocr_Job::with(['user', 'vehicle'])
            ->where('origin', config('ocr.origin', 'cloud'))
            ->whereBetween('created_at', [$dari, $sampai->copy()->endOfDay()])
            ->when($jenis, fn ($q) => $q->where('kind', $jenis))
            ->when($driver, fn ($q) => $q->where('user_id', $driver))
            ->when($kendaraan, fn ($q) => $q->where('vehicle_id', $kendaraan))
            ->orderByDesc('id')
            ->get();
        Ocr_Job::muatLog($jobs);
        $jobs->each(function ($j) {
            $j->setAttribute('nilai', $j->penilaian());
            $j->setAttribute('nilaiAi', $j->penilaianAi($j->nilai));
            $j->setAttribute('rincian', $j->status === 'done' ? $j->rincian($j->nilai, $j->nilaiAi) : []);
        });

        // Pembatas uji coba: foto sebelum input driver dicatat tidak punya pembanding,
        // jadi dipisah dan tidak ikut dihitung di ringkasan.
        $mulai = $this->mulaiPembanding();
        $lama  = $mulai ? $jobs->filter(fn ($j) => $j->created_at->lt($mulai))->values() : collect();
        $jobs  = $mulai ? $jobs->filter(fn ($j) => $j->created_at->gte($mulai))->values() : $jobs;

        $this->tandaiFotoDiganti($jobs->where('nilai.kode', 'belum'));

        $pilih  = $this->pilihan($request);
        if ($pilih) {
            $hasil = ''; // klik di tabel menggantikan pilihan "Tampilkan"
        }

        $baris = match (true) {
            $pilih !== null    => $jobs->filter(fn ($j) => $this->cocokPilihan($j, $pilih))->values(),
            $hasil === ''      => $jobs,
            $hasil === 'lama'  => $lama,
            default            => $jobs->filter(fn ($j) => in_array($j->nilai['kode'], self::KELOMPOK[$hasil], true))->values(),
        };

        $hal = LengthAwarePaginator::resolveCurrentPage();
        $daftar = new LengthAwarePaginator(
            $baris->forPage($hal, self::PER_HALAMAN), $baris->count(), self::PER_HALAMAN, $hal,
            ['path' => $request->url(), 'query' => $param + array_filter(['hasil' => $hasil, 'pilih' => $pilih ? implode('.', $pilih) : null]), 'fragment' => 'daftar']
        );

        return view('drms.admin.ocr_monitor', [
            'daftar'  => $daftar,
            'jumlahLama' => $lama->count(),
            'tabel'   => $this->tabel($jobs),
            'pilih'   => $pilih ? implode('.', $pilih) : '',
            'adaAntre' => $jobs->contains(fn ($j) => $j->nilai['kode'] === 'antre'),
            'status'  => $this->status(),
            'dari'    => $dari->toDateString(),
            'sampai'  => $sampai->toDateString(),
            'jenis'   => $jenis,
            'hasil'   => $hasil,
            'mulai'   => $mulai,
            'mulaiQwen' => $this->mulaiQwen(),
            'driver'    => $driver,
            'kendaraan' => $kendaraan,
            'param'     => $param,
            'opsiDriver'    => $this->opsiDriver(),
            'opsiKendaraan' => $this->opsiKendaraan(),
        ]);
    }

    /** Tahap foto untuk satu pembaca: selesai | tunggu | gagal | tanpa_foto | lewat (OCR gagal, jadi tidak diteruskan ke QWEN). */
    private function tahap(Ocr_Job $j, string $pembaca): string
    {
        if ($pembaca === 'ocr' || $j->status !== 'done') {
            return match ($j->status) {
                'done'   => 'selesai',
                'failed' => $pembaca === 'ocr' ? 'gagal' : 'lewat',
                default  => 'tunggu',
            };
        }

        return match ($j->nilaiAi['kode']) {
            'belum', 'proses' => 'tunggu',
            'gagal'           => 'gagal',
            'tanpa_foto'      => 'tanpa_foto',
            default           => 'selesai',
        };
    }

    /** Sudah dibaca OCR dan QWEN: dasar tabel akurasi & perbandingan, supaya keduanya dinilai dari foto yang sama. */
    private function dibacaKeduanya(Ocr_Job $j): bool
    {
        return $this->tahap($j, 'ai') === 'selesai';
    }

    /**
     * Angka tabel yang diklik (?pilih=...), format:
     * tahap.{ocr|ai}.{tahap} | baca.{km|total|jumlah}.{ocr|ai}.{semua|terbaca|kosong|cocok|beda|tanpa} |
     * pola.{km|total|jumlah}.{pola} | belajar.{bahan|terisi}
     *
     * @return string[]|null
     */
    private function pilihan(Request $request): ?array
    {
        $v = $request->query('pilih');
        $pola = '/^(tahap\.(ocr|ai)\.(semua|selesai|tunggu|gagal|tanpa_foto|lewat)'
            . '|baca\.(km|total|jumlah)\.(ocr|ai)\.(semua|terbaca|kosong|cocok|beda|tanpa)'
            . '|pola\.(km|total|jumlah)\.(sama|driver|ocr|ai|beda)|belajar\.(bahan|terisi))$/D';

        return is_string($v) && preg_match($pola, $v) ? explode('.', $v) : null;
    }

    /** Satu aturan untuk menghitung angka tabel dan menyaring daftar, jadi jumlahnya selalu sama. */
    private function cocokPilihan(Ocr_Job $j, array $p): bool
    {
        switch ($p[0]) {
            case 'tahap':
                return $p[2] === 'semua' || $this->tahap($j, $p[1]) === $p[2];
            case 'baca':
                $n = $this->dibacaKeduanya($j) ? ($j->rincian[$p[1]][$p[2]] ?? null) : null;

                return $n !== null && match ($p[3]) {
                    'semua'   => true,
                    'terbaca' => $n !== 'kosong',
                    default   => $n === $p[3],
                };
            case 'pola':
                return $this->dibacaKeduanya($j) && ($j->rincian[$p[1]]['pola'] ?? null) === $p[2];
            default: // belajar
                return $p[1] === 'terisi'
                    ? ($j->result['source'] ?? null) === 'belajar'
                    // syarat sama dengan Ocr_AgentController::contoh()
                    : $j->kind === 'receipt' && $j->status === 'done' && $j->logIsian
                        && ! $j->logIsian->is_draft && ! empty($j->result['raw']);
        }
    }

    /** Isi semua tabel ringkasan. Kunci angka = nilai ?pilih= yang menyaring daftar foto. */
    private function tabel($jobs): array
    {
        $hitung = fn (string $kunci) => $jobs->filter(fn ($j) => $this->cocokPilihan($j, explode('.', $kunci)))->count();
        $angka = [];
        foreach (['ocr', 'ai'] as $x) {
            foreach (['semua', 'selesai', 'tunggu', 'gagal', 'tanpa_foto', 'lewat'] as $t) {
                $angka["tahap.$x.$t"] = $hitung("tahap.$x.$t");
            }
        }
        $persen = [];
        foreach (['km', 'total', 'jumlah'] as $b) {
            foreach (['ocr', 'ai'] as $x) {
                foreach (['semua', 'terbaca', 'kosong', 'cocok', 'beda', 'tanpa'] as $t) {
                    $angka["baca.$b.$x.$t"] = $hitung("baca.$b.$x.$t");
                }
                $persen["$b.$x"] = $this->kecocokan($jobs, $x, $b);
            }
            foreach (['sama', 'driver', 'ocr', 'ai', 'beda'] as $t) {
                $angka["pola.$b.$t"] = $hitung("pola.$b.$t");
            }
        }

        $dibaca = $jobs->filter(fn ($j) => $this->dibacaKeduanya($j));

        return [
            'angka'  => $angka,
            'persen' => $persen,
            'bahan'  => $hitung('belajar.bahan'),
            'terisi' => $hitung('belajar.terisi'),
            'dibaca' => $dibaca->count(),
            'bukan'  => $dibaca->filter(fn ($j) => $j->buktiBayar())->count(),
            'detik'  => ($d = $dibaca->pluck('nilaiAi.detik')->filter())->isEmpty() ? null : (int) round($d->median()),
            // Foto dikirim -> hasil OCR tersimpan (updated_at tidak berubah lagi sesudahnya), termasuk menunggu diambil worker
            'detikOcr' => ($o = $jobs->where('status', 'done'))->isEmpty() ? null : (int) round($o->median(fn ($j) => abs($j->created_at->diffInSeconds($j->updated_at)))),
            'model'  => $dibaca->pluck('nilaiAi.model')->filter()->countBy()->sortDesc()->keys()->first(),
        ];
    }

    /**
     * Kecocokan dengan driver: angka yang cocok dari semua angka yang diisi driver (tidak terbaca = tidak cocok).
     *
     * @return array{cocok:int, dari:int, persen:?int}
     */
    private function kecocokan($jobs, string $pembaca, string $bagian): array
    {
        $angka = $jobs->filter(fn ($j) => $this->dibacaKeduanya($j))
            ->map(fn ($j) => $j->rincian[$bagian] ?? null)
            ->where('driver', true);
        $cocok = $angka->where($pembaca, 'cocok')->count();

        return ['cocok' => $cocok, 'dari' => $angka->count(), 'persen' => $angka->isEmpty() ? null : (int) round($cocok / $angka->count() * 100)];
    }

    /**
     * Foto yang terbaca OCR tetapi tidak dikirim driver: tandai "diganti" bila driver yang sama
     * mengirim foto lain berjenis sama dalam 2 jam sesudahnya (driver mengambil ulang foto).
     */
    private function tandaiFotoDiganti($belum): void
    {
        if ($belum->isEmpty()) {
            return;
        }
        $dikirim = Ocr_Job::where('origin', config('ocr.origin', 'cloud'))
            ->whereIn('user_id', $belum->pluck('user_id')->unique()->all())
            ->where('context', 'like', '%"isian"%')
            ->whereBetween('created_at', [$belum->min('created_at'), $belum->max('created_at')->copy()->addHours(2)])
            ->get(['id', 'user_id', 'kind', 'created_at']);

        foreach ($belum as $j) {
            $j->setAttribute('diganti', $dikirim->contains(fn ($d) => $d->user_id === $j->user_id
                && $d->kind === $j->kind && $d->id > $j->id
                && $d->created_at->lte($j->created_at->copy()->addHours(2))));
        }
    }

    /** Pilihan filter driver: hanya user yang pernah mengirim foto OCR di server ini. */
    private function opsiDriver()
    {
        return User::whereIn('id', Ocr_Job::where('origin', config('ocr.origin', 'cloud'))
                ->whereNotNull('user_id')->select('user_id'))
            ->orderBy('name')->get(['id', 'name']);
    }

    /** Pilihan filter plat mobil: hanya kendaraan yang pernah tercatat di foto OCR server ini. */
    private function opsiKendaraan()
    {
        return Vehicle::whereIn('id', Ocr_Job::where('origin', config('ocr.origin', 'cloud'))
                ->whereNotNull('vehicle_id')->select('vehicle_id'))
            ->orderBy('plate_number')->get(['id', 'plate_number', 'type']);
    }

    /**
     * Awal uji coba dengan pembanding: waktu foto pertama yang mencatat input driver
     * (context.isian). Null = belum ada pembanding sama sekali, semua foto ditampilkan seperti biasa.
     */
    private function mulaiPembanding(): ?Carbon
    {
        $awal = Ocr_Job::where('origin', config('ocr.origin', 'cloud'))
            ->where('context', 'like', '%"isian"%')
            ->min('created_at');

        return $awal ? Carbon::parse($awal) : null;
    }

    /**
     * Kapan QWEN pertama kali selesai membaca foto (context.ai.waktu, format Y-m-d H:i:s).
     * Null = worker QWEN belum jalan.
     */
    private function mulaiQwen(): ?Carbon
    {
        $awal = Ocr_Job::where('origin', config('ocr.origin', 'cloud'))
            ->whereRaw("JSON_UNQUOTE(JSON_EXTRACT(context, '$.ai.status')) = 'selesai'")
            ->min(DB::raw("JSON_UNQUOTE(JSON_EXTRACT(context, '$.ai.waktu'))"));

        return $awal ? Carbon::parse($awal) : null;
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
            return ['merah', 'Antrean Tertahan', $macet . ' foto belum selesai dibaca lebih dari 2 menit. Periksa layanan ocr_worker di server kantor.'];
        }
        if ($kapan && $kapan->lt(now()->subMinutes(3))) {
            return ['merah', 'Worker OCR Tidak Terhubung', 'Terakhir terhubung ' . $kapan->isoFormat('D MMM Y HH:mm') . '. Periksa layanan ocr_worker di server kantor.'];
        }

        $akhir = $asal()->whereIn('status', ['done', 'failed'])->orderByDesc('id')->limit(5)->get(['status', 'updated_at']);
        if ($akhir->where('status', 'failed')->count() >= 3) {
            return ['kuning', 'Banyak Foto Gagal Dibaca', $akhir->where('status', 'failed')->count() . ' dari ' . $akhir->count() . ' foto terakhir gagal dibaca karena kendala teknis.'];
        }

        $ket = $akhir->isEmpty() ? 'Belum ada foto yang dibaca.' : 'Foto terakhir dibaca ' . $akhir->first()->updated_at->isoFormat('D MMM Y HH:mm') . '.';

        return $kapan
            ? ['hijau', 'Berjalan Normal', 'Worker OCR terhubung. ' . $ket]
            : ['abu', 'Tidak Ada Antrean Tertahan', 'Sinyal worker OCR belum tercatat di server ini. ' . $ket];
    }
}
