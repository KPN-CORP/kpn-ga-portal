<?php

namespace App\Support\OB;

use App\Models\OB\OB_Izin;
use App\Models\OB\OB_JamKerja;
use App\Models\OB\OB_Kerjaan;
use App\Models\OB\OB_Libur;
use App\Models\OB\OB_Lantai;
use App\Models\OB\OB_Master;
use App\Models\OB\OB_Penempatan;
use App\Models\OB\OB_Sabtu;
use App\Models\OB\OB_Setting;
use App\Models\OB\OB_Shift;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Collection;

/**
 * KPI Monitoring OB untuk satu periode.
 *
 * Indikator (masing-masing 0-100, null bila datanya tidak ada):
 *  - kepatuhan: slot lantai+shift+hari kerja yang punya minimal 1 laporan / slot yang wajib (hanya tampilan Semua & lantai)
 *  - selesai  : tugas selesai / tugas yang dihitung. Terlewat dengan alasan bersifat "abaikan"/"vendor" tidak dihitung.
 *  - waktu    : laporan yang dikirim sebelum jam batas kirim OB itu / laporan yang punya jam batas (jam kerja OB atau bawaan)
 *  - sabtu    : hari Sabtu kerja yang Laporan Sabtunya sudah disubmit (hanya tampilan Semua)
 * Skor = rata-rata berbobot dari indikator yang ada nilainya; bobot indikator tanpa data otomatis dibagi ke yang lain.
 */
class OB_Kpi
{
    public const INDIKATOR = [
        'kepatuhan' => 'Kepatuhan lapor',
        'selesai'   => 'Penyelesaian tugas',
        'waktu'     => 'Ketepatan waktu',
        'sabtu'     => 'Laporan Sabtu',
    ];

    public array $setting;
    public array $jam;
    private array $sifat;
    private array $hariKerja;

    public Collection $laporan;
    public Collection $slot;
    public Collection $lantai;
    private Collection $sabtu;
    private array $libur;
    private Collection $izin;
    public Carbon $batasHitung;
    private Collection $penempatan;
    private array $adaKerjaan = [];
    private array $slotOb = [];

    public function __construct(public Carbon $dari, public Carbon $sampai)
    {
        $this->setting   = OB_Setting::kpi();
        $this->jam       = OB_Setting::jamShift();
        $this->sifat     = OB_Master::where('jenis', 'alasan')->pluck('sifat', 'nama')->all();
        $this->hariKerja = array_map('intval', array_filter(explode(',', (string) $this->setting['kpi_hari'])));
        // Tanggal terakhir yang dihitung: tanggal kerja saat ini (lembur lewat tengah malam masih hari kemarin)
        $this->batasHitung = min($sampai->copy(), OB_Setting::tanggalKerja());
        $this->libur     = OB_Libur::dalam($dari, $sampai);
        $this->izin      = OB_Izin::bersinggungan($dari, $sampai)->get();
        $this->penempatan = OB_Penempatan::semua();

        $this->laporan = OB_Shift::with(['detail', 'user:id,name'])
            ->whereBetween('tanggal', [$dari->toDateString(), $sampai->toDateString()])->orderBy('tanggal')->get();
        $this->lantai  = OB_Lantai::untukShift()
            ->concat(OB_Lantai::whereIn('id', $this->laporan->pluck('lantai_id')->unique())->get())->unique('id')->values();
        $this->slot    = $this->slotWajib();
        $this->sabtu   = OB_Sabtu::where('status', 'submit')
            ->whereBetween('tanggal', [$dari->toDateString(), $sampai->toDateString()])->get()
            ->map(fn ($s) => $s->tanggal->toDateString())->unique();
    }

    public function sifatAlasan(?string $alasan): string
    {
        return ($alasan === null ? null : ($this->sifat[$alasan] ?? null)) ?: 'kurangi';
    }

    /** Ringkasan satu cakupan. $lantaiId / $userId null = semua. */
    public function ringkas(?int $lantaiId = null, ?int $userId = null): array
    {
        $laporan = $this->laporan
            ->when($lantaiId, fn ($c) => $c->where('lantai_id', $lantaiId))
            ->when($userId, fn ($c) => $c->where('user_id', $userId));

        // Periode tanpa satu pun laporan (modul belum dipakai) dianggap belum ada data, bukan 0
        $kepatuhan = null;
        if ($userId) {
            // Per OB: dari penempatannya (OB tanpa penempatan -> tidak bisa dihitung)
            $slot = $this->slotOb($userId)->when($lantaiId, fn ($c) => $c->where('lantai_id', $lantaiId));
            $ada  = $laporan->map(fn ($r) => $this->kunci($r->tanggal->toDateString(), $r->lantai_id, $r->shift))->flip();
            $isi  = $slot->filter(fn ($x) => isset($ada[$x['kunci']]))->count();
            $kepatuhan = $this->laporan->isNotEmpty() ? $this->persen($isi, $slot->count()) : null;
        } elseif ($this->laporan->isNotEmpty()) {
            $slot = $this->slot->when($lantaiId, fn ($c) => $c->where('lantai_id', $lantaiId));
            $ada  = $this->laporan->when($lantaiId, fn ($c) => $c->where('lantai_id', $lantaiId))
                ->map(fn ($r) => $this->kunci($r->tanggal->toDateString(), $r->lantai_id, $r->shift))->flip();
            $isi  = $slot->filter(fn ($s) => isset($ada[$s['kunci']]))->count();
            $kepatuhan = $this->persen($isi, $slot->count());
        }

        $detail  = $laporan->flatMap->detail;
        $dihitung = $detail->filter(fn ($d) => $d->selesai || $this->sifatAlasan($d->alasan) === 'kurangi');
        $selesai = $this->persen($detail->where('selesai', true)->count(), $dihitung->count());

        $berbatas = $laporan->filter(fn ($r) => $this->tepatWaktu($r) !== null);
        $tepat    = $berbatas->filter(fn ($r) => $this->tepatWaktu($r))->count();
        $waktu    = $this->persen($tepat, $berbatas->count());

        $sabtu = null;
        if (!$lantaiId && !$userId) {
            $wajib = collect(CarbonPeriod::create($this->dari, $this->batasHitung))
                ->filter(fn ($t) => $t->isSaturday() && $this->hariKerja($t))
                ->map(fn ($t) => $t->toDateString());
            $sabtu = $this->persen($wajib->intersect($this->sabtu)->count(), $wajib->count());
        }

        $nilai = compact('kepatuhan', 'selesai', 'waktu', 'sabtu');

        return [
            'nilai'    => $nilai,
            'skor'     => $this->skor($nilai),
            'laporan'  => $laporan->count(),
            'hari'     => $laporan->pluck('tanggal')->map->toDateString()->unique()->count(),
            'tugas'    => $detail->count(),
            'terlewat' => $detail->where('selesai', false)->count(),
            'tepat'    => [$tepat, $berbatas->count()],
            'slot'     => isset($slot) && $slot->count() ? [$isi ?? 0, $slot->count()] : null,
            'lembur'   => $laporan->filter->lembur()->count(),
            'dobel'    => $laporan->groupBy(fn ($r) => $r->user_id . '|' . $r->tanggal->toDateString())
                ->filter(fn ($g) => $g->pluck('shift')->unique()->count() > 1)->count(),
            'cuti'     => $userId ? $this->hariCuti($userId) : null,
        ];
    }

    /** Bobot yang dipakai (indikator dengan bobot > 0). */
    public function bobot(): array
    {
        return collect(self::INDIKATOR)->mapWithKeys(fn ($n, $k) => [$k => max(0, (int) $this->setting['kpi_bobot_' . $k])])
            ->filter()->all();
    }

    public function skor(array $nilai): ?float
    {
        $total = $jumlah = 0;
        foreach ($this->bobot() as $k => $b) {
            if ($nilai[$k] !== null) {
                $total  += $b * $nilai[$k];
                $jumlah += $b;
            }
        }

        return $jumlah ? round($total / $jumlah, 1) : null;
    }

    /** ['label', 'kelas warna'] untuk skor. */
    public function predikat(?float $skor): array
    {
        if ($skor === null) {
            return ['Belum ada data', 'abu'];
        }

        return match (true) {
            $skor >= (float) $this->setting['kpi_target'] => ['Sesuai target', 'baik'],
            $skor >= (float) $this->setting['kpi_cukup']  => ['Perlu perhatian', 'cukup'],
            default                                      => ['Di bawah target', 'kurang'],
        };
    }

    /** Nilai harian untuk grafik tren cakupan itu. */
    public function harian(?int $lantaiId = null, ?int $userId = null): Collection
    {
        return collect(CarbonPeriod::create($this->dari, $this->batasHitung))->map(function ($t) use ($lantaiId, $userId) {
            $tgl     = $t->toDateString();
            $laporan = $this->laporan->filter(fn ($r) => $r->tanggal->toDateString() === $tgl)
                ->when($lantaiId, fn ($c) => $c->where('lantai_id', $lantaiId))
                ->when($userId, fn ($c) => $c->where('user_id', $userId));
            $detail  = $laporan->flatMap->detail;
            $hitung  = $detail->filter(fn ($d) => $d->selesai || $this->sifatAlasan($d->alasan) === 'kurangi')->count();
            $slot    = ($userId ? $this->slotOb($userId) : $this->slot)->where('tanggal', $tgl)->when($lantaiId, fn ($c) => $c->where('lantai_id', $lantaiId));
            $ada     = $laporan->map(fn ($r) => $this->kunci($tgl, $r->lantai_id, $r->shift))->flip();

            return [
                'tanggal'   => $t->copy(),
                'kerja'     => $this->hariKerja($t),
                'libur'     => $this->libur[$tgl] ?? null,
                'cuti'      => $userId && $this->izin->contains(fn ($i) => $i->user_id === $userId && $i->berlakuPada($t)),
                'kepatuhan' => $this->persen($slot->filter(fn ($s) => isset($ada[$s['kunci']]))->count(), $slot->count()),
                'selesai'   => $this->persen($detail->where('selesai', true)->count(), $hitung),
                'laporan'   => $laporan->count(),
            ];
        })->values();
    }

    /** Kerjaan yang paling sering terlewat beserta alasannya. */
    public function terlewat(?int $lantaiId = null, ?int $userId = null, int $batas = 8): Collection
    {
        return $this->detailCakupan($lantaiId, $userId)->where('selesai', false)
            ->groupBy('nama_kerjaan')
            ->map(fn ($g, $nama) => [
                'nama'   => $nama,
                'jumlah' => $g->count(),
                'alasan' => $g->countBy(fn ($d) => $d->alasan ?: '-')->sortDesc(),
            ])
            ->sortByDesc('jumlah')->take($batas)->values();
    }

    /** Rekap alasan terlewat + sifatnya. */
    public function alasan(?int $lantaiId = null, ?int $userId = null): Collection
    {
        return $this->detailCakupan($lantaiId, $userId)->where('selesai', false)
            ->countBy(fn ($d) => $d->alasan ?: '-')->sortDesc()
            ->map(fn ($n, $a) => ['alasan' => $a, 'jumlah' => $n, 'sifat' => $this->sifatAlasan($a)])->values();
    }

    /** Terlewat karena alasan bersifat "vendor": bahan evaluasi vendor. */
    public function temuanVendor(?int $lantaiId = null, ?int $userId = null): Collection
    {
        $nama = $this->lantai->pluck('nama', 'id');

        return $this->laporan
            ->when($lantaiId, fn ($c) => $c->where('lantai_id', $lantaiId))
            ->when($userId, fn ($c) => $c->where('user_id', $userId))
            ->flatMap(fn ($r) => $r->detail->filter(fn ($d) => !$d->selesai && $this->sifatAlasan($d->alasan) === 'vendor')
                ->map(fn ($d) => [
                    'tanggal' => $r->tanggal, 'lantai' => $nama[$r->lantai_id] ?? '-', 'shift' => $r->shift,
                    'oleh' => $r->user->name ?? '-', 'kerjaan' => $d->nama_kerjaan, 'alasan' => $d->alasan,
                ]))
            ->sortByDesc('tanggal')->values();
    }

    public function tepatWaktu(OB_Shift $r): ?bool
    {
        $batas = OB_JamKerja::batas((int) $r->user_id, $r->shift, $r->tanggal);

        return $batas ? $r->created_at->lte($batas) : null;
    }

    private function detailCakupan(?int $lantaiId, ?int $userId): Collection
    {
        return $this->laporan
            ->when($lantaiId, fn ($c) => $c->where('lantai_id', $lantaiId))
            ->when($userId, fn ($c) => $c->where('user_id', $userId))
            ->flatMap->detail;
    }

    /**
     * Slot lantai + shift + tanggal yang wajib ada laporannya: hari kerja, lantai untuk shift, ada kerjaan berlaku.
     * Hari kerja = hari yang dicentang di setting dan bukan tanggal libur. Shift baru wajib setelah batas kirimnya lewat.
     * Daftar kerjaan memakai setting saat ini (perubahan kerjaan di masa lalu tidak tercatat).
     */
    private function slotWajib(): Collection
    {
        $jumlah = [];
        foreach ([false, true] as $sabtu) {
            $tgl = $sabtu ? today()->next(Carbon::SATURDAY) : today()->next(Carbon::MONDAY);
            foreach (OB_Kerjaan::with('lantai:id')->berlaku($tgl)->get() as $k) {
                foreach ($k->lantai as $l) {
                    foreach ($k->shift === 'keduanya' ? array_keys(OB_Kerjaan::SHIFT) : [$k->shift] as $s) {
                        $jumlah[$sabtu][$l->id][$s] = true;
                    }
                }
            }
        }

        $this->adaKerjaan = $jumlah;
        $aktif = OB_Lantai::untukShift()->pluck('id');
        $slot  = collect();
        foreach (CarbonPeriod::create($this->dari, $this->batasHitung) as $t) {
            if (!$this->hariKerja($t)) {
                continue;
            }
            foreach ($aktif as $lid) {
                foreach (array_keys(OB_Kerjaan::SHIFT) as $s) {
                    // Baru wajib setelah batas kirim lewat (tanpa batas: setelah jam kerja selesai), per OB yang ditempatkan
                    if (empty($jumlah[$t->isSaturday()][$lid][$s]) || !$this->lantaiJatuhTempo($lid, $s, $t)) {
                        continue;
                    }
                    $tgl = $t->toDateString();
                    $slot->push(['tanggal' => $tgl, 'lantai_id' => $lid, 'shift' => $s, 'kunci' => $this->kunci($tgl, $lid, $s)]);
                }
            }
        }

        return $slot;
    }

    /**
     * Slot wajib satu OB: tiap hari kerja x lantai+shift penempatan efektifnya (izin dikeluarkan,
     * lantai OB yang ia gantikan ditambahkan), yang punya kerjaan dan sudah jatuh tempo.
     * Penempatan memakai data saat ini (riwayat perubahan penempatan tidak disimpan).
     */
    public function slotOb(int $userId): Collection
    {
        if (isset($this->slotOb[$userId])) {
            return $this->slotOb[$userId];
        }

        $slot = collect();
        $terlibat = $this->penempatan->where('user_id', $userId)->isNotEmpty()
            || $this->izin->contains('pengganti_id', $userId);
        foreach ($terlibat ? CarbonPeriod::create($this->dari, $this->batasHitung) : [] as $t) {
            if (!$this->hariKerja($t)) {
                continue;
            }
            $izinHari = $this->izin->filter(fn ($i) => $i->berlakuPada($t))->keyBy('user_id');
            foreach (OB_Penempatan::efektif($this->penempatan, $izinHari)->where('user_id', $userId) as $p) {
                if (empty($this->adaKerjaan[$t->isSaturday()][$p['lantai_id']][$p['shift']]) || !OB_JamKerja::jatuhTempo($userId, $p['shift'], $t)) {
                    continue;
                }
                $tgl = $t->toDateString();
                $slot->push(['tanggal' => $tgl, 'lantai_id' => $p['lantai_id'], 'shift' => $p['shift'], 'kunci' => $this->kunci($tgl, $p['lantai_id'], $p['shift'])]);
            }
        }

        return $this->slotOb[$userId] = $slot->unique('kunci')->values();
    }

    /** Slot lantai+shift jatuh tempo: ada OB penempatannya yang jatuh tempo (tanpa penempatan: jam bawaan). */
    private function lantaiJatuhTempo(int $lantaiId, string $shift, Carbon $t): bool
    {
        $ob = $this->penempatan->where('lantai_id', $lantaiId)->where('shift', $shift)->pluck('user_id')->unique();
        if ($ob->isEmpty()) {
            return OB_JamKerja::jatuhTempo(null, $shift, $t);
        }

        return $ob->contains(fn ($uid) => OB_JamKerja::jatuhTempo((int) $uid, $shift, $t));
    }

    /** Hari kerja: dicentang di setting dan bukan tanggal libur. */
    public function hariKerja(Carbon $t): bool
    {
        return in_array($t->isoWeekday(), $this->hariKerja, true) && !isset($this->libur[$t->toDateString()]);
    }

    /** Jumlah hari kerja dalam periode (sampai tanggal kerja) yang OB ini tercatat cuti/izin. */
    public function hariCuti(int $userId): int
    {
        $n = 0;
        foreach ($this->izin->where('user_id', $userId) as $i) {
            $a = max($i->dari->copy(), $this->dari->copy());
            $b = min($i->sampai->copy(), $this->batasHitung->copy());
            foreach ($a->lte($b) ? CarbonPeriod::create($a, $b) : [] as $t) {
                $n += $this->hariKerja($t) ? 1 : 0;
            }
        }

        return $n;
    }

    private function kunci(string $tgl, int $lantai, string $shift): string
    {
        return "$tgl|$lantai|$shift";
    }

    private function persen(int $a, int $b): ?float
    {
        return $b ? round($a / $b * 100, 1) : null;
    }
}
