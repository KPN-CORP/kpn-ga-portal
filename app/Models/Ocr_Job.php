<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class Ocr_Job extends Model
{
    /** Kunci cache: waktu terakhir worker menghubungi server ini. */
    public const SINYAL_WORKER = 'ocr_worker_terakhir';

    /** Sejak saat ini hasil OCR dihubungkan ke log driver; foto sebelumnya tidak punya hasil OCR. */
    public const MULAI_DICATAT = '2026-12-21 16:23:25';

    private const KET_BUKTI_BAYAR = 'Bukti bayar QRIS/EDC, tidak memuat jumlah liter/kWh.';

    /** Kolom foto di log untuk tiap peran. */
    private const KOLOM_FOTO = [
        'fuel' => ['start' => 'photo_dashboard_before', 'sesudah' => 'photo_dashboard_after', 'struk' => 'receipt_file'],
        'trip' => ['start' => 'photo_before', 'finish' => 'photo_after'],
    ];

    protected $table = 'ocr_jobs';

    protected $fillable = [
        'kind', 'origin', 'user_id', 'vehicle_id', 'context', 'disk', 'image_path',
        'status', 'attempts', 'lease_until', 'result', 'score', 'error',
    ];

    protected $casts = [
        'context'     => 'array',
        'result'      => 'array',
        'lease_until' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function vehicle()
    {
        return $this->belongsTo(Drms\Vehicle::class, 'vehicle_id');
    }

    /**
     * Foto struk ini bukti bayar QRIS/EDC, bukan struk pompa: jumlah liter/kWh memang tidak tertulis, bukan gagal dibaca.
     * Struk pompa bisa memuat kata QRIS atau debit, jadi harus ada minimal 3 ciri mesin EDC dan tanpa ciri struk pompa.
     */
    public function buktiBayar(): bool
    {
        $r = $this->result ?? [];
        if ($this->kind !== 'receipt' || $this->status !== 'done' || ! empty($r['liters']) || ! empty($r['kwh'])) {
            return false;
        }
        $teks = implode("\n", $r['raw'] ?? []);
        if (preg_match('/lit(er|re)|\biter\b|volume|kwh|pertama[xk]|pertalite|dexlite|bio ?solar|pulau|pompa|nozzle/i', $teks)) {
            return false;
        }
        $ciri = ['/acquirer/i', '/\bissuer/i', '/(customer|merchant) copy/i', '/\bPAN\b/', '/\bb?atch\b/i',
            '/\bappr(oval)?\b/i', '/\bqris\b/i', '/\b[TM]ID\b/', '/\br?eff? ?no\b/i', '/\b(debit|credit) card\b/i'];

        return count(array_filter($ciri, fn ($c) => preg_match($c, $teks))) >= 3;
    }

    /**
     * Detik sejak foto dikirim sampai hasil OCR tersimpan (termasuk menunggu diambil worker), minimal 1.
     * null = belum selesai, atau foto lama yang dibaca ulang kemudian (selisihnya bukan waktu baca).
     */
    public function detikOcr(): ?int
    {
        if ($this->status !== 'done') {
            return null;
        }
        $detik = (int) abs($this->created_at->diffInSeconds($this->updated_at));

        return $detik > 3600 ? null : max(1, $detik);
    }

    /**
     * Alasan job ini perlu dicek (kosong = baik). Status "done" hanya berarti foto selesai diproses,
     * jadi hasil yang kosong atau tidak wajar ikut ditandai.
     *
     * @return string[]
     */
    public function masalah(): array
    {
        if ($this->status === 'failed') {
            return ['Gagal dibaca karena kendala teknis'];
        }
        if ($this->status !== 'done') {
            return $this->created_at->lt(now()->subMinutes(2)) ? ['Belum selesai dibaca lebih dari 2 menit'] : [];
        }

        $r = $this->result ?? [];

        if ($this->kind === 'odometer') {
            if (($r['value'] ?? null) === null) {
                return ['Angka km tidak terbaca oleh OCR'];
            }
            return ($r['plausible'] ?? true) === false ? ['Km tidak wajar dibanding km terakhir kendaraan'] : [];
        }

        $masalah = [];
        $total = $r['total'] ?? null;
        $liter = $r['liters'] ?? null;
        $kwh   = $r['kwh'] ?? null;

        if ($total === null) {
            $masalah[] = 'Total harga tidak terbaca oleh OCR';
        }
        if ($liter === null && $kwh === null && ! $this->buktiBayar()) {
            $masalah[] = 'Jumlah liter/kWh tidak terbaca oleh OCR';
        }
        // Harga satuan di luar kisaran umum = kemungkinan salah baca liter, kWh, atau total
        if ($total && $liter && ($total / $liter < 5000 || $total / $liter > 40000)) {
            $masalah[] = 'Harga per liter tidak wajar (Rp ' . number_format($total / $liter, 0, ',', '.') . ')';
        }
        if ($total && $kwh && ($total / $kwh < 1000 || $total / $kwh > 10000)) {
            $masalah[] = 'Harga per kWh tidak wajar (Rp ' . number_format($total / $kwh, 0, ',', '.') . ')';
        }

        return $masalah;
    }

    /**
     * Hubungkan foto OCR dengan log yang dikirim driver, supaya Monitor OCR bisa membandingkan hasil baca
     * dengan isian driver. Disimpan di context.isian (tanpa kolom baru).
     * Fotonya cukup satu: setelah foto log tersimpan, salinan OCR dihapus dan foto log yang dipakai.
     *
     * @param  array<string,int>  $peran  peran foto (start | finish | sesudah | struk) => id job
     */
    public static function catatIsian(array $peran, int $userId, Drms\FuelLog|Drms\TripLog $log, ?int $vehicleId): void
    {
        foreach (array_filter($peran) as $nama => $id) {
            $job = static::where('user_id', $userId)->find($id);
            if (! $job) {
                continue;
            }
            $jenis = $log instanceof Drms\TripLog ? 'trip' : 'fuel';
            $foto  = $log->{self::KOLOM_FOTO[$jenis][$nama]};
            $isian = ['log' => $jenis, 'id' => $log->id, 'peran' => $nama, 'foto' => $foto];
            $salinan = $foto && Storage::disk('local')->exists($foto) ? $job->image_path : null;
            $ubah = ['context' => json_encode(array_merge($job->context ?? [], [
                'isian' => $isian + ['awal' => self::angkaLog($log, $nama)],
            ]))];
            if (! $job->vehicle_id && $vehicleId) {
                $ubah['vehicle_id'] = $vehicleId;
            }
            if ($salinan) {
                $ubah['image_path'] = null;
            }
            // toBase: updated_at = waktu selesai OCR, jangan berubah
            static::whereKey($job->id)->toBase()->update($ubah);
            if ($salinan) {
                Storage::disk($job->disk)->delete($salinan);
            }
        }
    }

    /**
     * Lokasi foto [disk, path]: salinan OCR selama form belum dikirim, sesudahnya foto di log.
     * null = tidak ada lagi (foto lama, sudah diganti driver, atau lognya dihapus).
     *
     * @return array{0:string,1:string}|null
     */
    public function lokasiFoto(): ?array
    {
        if ($this->image_path) {
            return [$this->disk, $this->image_path];
        }
        $isian = $this->context['isian'] ?? [];
        if (empty($isian['foto'])) {
            return null;
        }
        if (! $this->relationLoaded('logIsian')) {
            self::muatLog(collect([$this]));
        }
        // Foto di log sudah diganti = bukan lagi foto yang dibaca OCR
        $kini = $this->logIsian?->{self::KOLOM_FOTO[$isian['log']][$isian['peran']]};

        return $kini === $isian['foto'] ? ['local', $kini] : null;
    }

    /**
     * Hapus foto OCR yang tidak pernah dikirim driver, setelah config ocr.hari_simpan hari
     * (0 = simpan terus). Hanya file di server ini (sesuai origin).
     */
    public static function bersihkanFotoLama(): void
    {
        $hari = (int) config('ocr.hari_simpan', 90);
        if ($hari <= 0) {
            return;
        }

        static::where('origin', config('ocr.origin', 'cloud'))
            ->whereNotNull('image_path')
            ->where('image_path', 'like', 'ocr/%')
            ->whereIn('status', ['done', 'failed'])
            ->where('created_at', '<', now()->subDays($hari))
            ->orderBy('id')->limit(200)->get()
            ->each(function ($job) {
                if (Storage::disk($job->disk)->exists($job->image_path)
                    && ! Storage::disk($job->disk)->delete($job->image_path)) {
                    return; // gagal dihapus: coba lagi besok
                }
                static::whereKey($job->id)->toBase()->update(['image_path' => null]);
            });
    }

    /** Angka isian driver di log untuk satu peran foto. */
    private static function angkaLog(Drms\FuelLog|Drms\TripLog $log, string $peran): array
    {
        $bulat = fn ($v) => $v === null ? null : (int) round((float) $v);

        return match ($peran) {
            'finish' => ['km' => $bulat($log->odometer_finish)],
            'struk'  => ['total' => $bulat($log->total_cost), 'jumlah' => $log->fuel_liters === null ? null : (float) $log->fuel_liters],
            default  => ['km' => $bulat($log->odometer_start)],
        };
    }

    /**
     * Isi relasi 'logIsian' untuk banyak job sekaligus (menghindari query per baris).
     *
     * @param  \Illuminate\Support\Collection<int, self>  $jobs
     */
    public static function muatLog($jobs): void
    {
        $id = fn (string $log) => $jobs->filter(fn ($j) => ($j->context['isian']['log'] ?? '') === $log)
            ->map(fn ($j) => $j->context['isian']['id'])->unique()->values();
        $log = [
            'trip' => ($i = $id('trip'))->isEmpty() ? collect() : Drms\TripLog::whereIn('id', $i)->get()->keyBy('id'),
            'fuel' => ($i = $id('fuel'))->isEmpty() ? collect() : Drms\FuelLog::whereIn('id', $i)->get()->keyBy('id'),
        ];
        foreach ($jobs as $j) {
            $isian = $j->context['isian'] ?? null;
            $j->setRelation('logIsian', $isian ? $log[$isian['log']]->get($isian['id']) : null);
        }
    }

    /**
     * Asal foto: trip (log perjalanan) | bbm | charger | isi (BBM atau charger, jenis kendaraan tidak diketahui) |
     * null (foto lama yang tidak dikirim, form asalnya tidak tercatat).
     */
    public function asalForm(): ?string
    {
        $form = $this->context['isian']['log'] ?? $this->context['form'] ?? ($this->kind === 'receipt' ? 'fuel' : null);
        if ($form !== 'fuel') {
            return $form;
        }

        // Jenis kendaraan lebih pasti daripada hasil baca struk
        $jenis = strtolower(trim((string) $this->vehicle?->fuel_type));
        if ($jenis !== '') {
            return $jenis === 'listrik' ? 'charger' : 'bbm';
        }
        $r = $this->result ?? [];

        return isset($r['kwh']) ? 'charger' : (isset($r['liters']) ? 'bbm' : 'isi');
    }

    /**
     * Penilaian hasil baca untuk Monitor OCR. Satu foto hanya punya satu kode:
     * antre | gagal | benar (sama dengan isian driver) | beda (driver mengisi angka lain) |
     * kosong (ada yang tidak terbaca) | bukan (bukti bayar QRIS/EDC, tidak memuat liter/kWh) | cek (tidak wajar, belum ada pembanding) | belum (wajar, belum ada pembanding).
     *
     * @return array{kode:string, isian:?array, awal:?array, catatan:string[]}
     */
    public function penilaian(): array
    {
        $isian = $this->context['isian'] ?? null;
        $awal  = $isian['awal'] ?? null;
        // Angka log saat ini (bisa sudah dikoreksi sesudah dikirim); log terhapus -> pakai angka saat dikirim
        $kini  = $isian && $this->logIsian ? self::angkaLog($this->logIsian, $isian['peran']) : $awal;
        $hasil = fn (string $kode, array $catatan) => ['kode' => $kode, 'isian' => $kini, 'awal' => $awal, 'catatan' => $catatan];

        if ($this->status === 'failed') {
            return $hasil('gagal', []);
        }
        if ($this->status !== 'done') {
            return $hasil('antre', $this->masalah());
        }

        $r = $this->result ?? [];
        $jumlah = array_values(array_filter([$r['liters'] ?? null, $r['kwh'] ?? null], fn ($v) => $v !== null));
        // [nama, angka terbaca, angka driver, toleransi]
        $bagian = $this->kind === 'odometer'
            ? [['Km', array_filter([$r['value'] ?? null]), $kini['km'] ?? null, 0]]
            : [
                ['Total', array_filter([$r['total'] ?? null]), $kini['total'] ?? null, 1],
                ['Liter/kWh', $jumlah, $kini['jumlah'] ?? null, 0.011],
            ];

        $bukan = $this->buktiBayar();
        if ($bukan) {
            unset($bagian[1]); // liter/kWh tidak tertulis di bukti bayar, jadi hanya totalnya yang dinilai
        }

        $beda = $kosong = $catatan = [];
        $dibandingkan = false;
        foreach ($bagian as [$nama, $terbaca, $driver, $toleransi]) {
            if (! $terbaca) {
                $kosong[] = $nama;
                $catatan[] = trim($nama . ' tidak terbaca oleh OCR. ' . $this->sebab(null, $driver));
                continue;
            }
            if ($driver === null) {
                continue;
            }
            $dibandingkan = true;
            $selisih = min(array_map(fn ($v) => abs($v - $driver), $terbaca));
            // Foto sesudah isi BBM: mobil hampir tidak berpindah, km boleh naik sedikit
            if (($isian['peran'] ?? '') === 'sesudah' && $terbaca[0] >= $driver && $selisih <= 5) {
                $selisih = 0;
            }
            if ($selisih > $toleransi) {
                $beda[] = $nama;
                $catatan[] = trim($nama . ' berbeda dari submit driver. ' . $this->sebab($terbaca[0], $driver));
            }
        }

        if ($beda) {
            return $hasil('beda', $catatan);
        }
        if ($kosong) {
            return $hasil('kosong', $catatan);
        }
        if ($bukan) {
            return $hasil('bukan', [self::KET_BUKTI_BAYAR . ($dibandingkan ? ' Totalnya sama dengan submit driver.' : '')]);
        }
        if ($dibandingkan) {
            return $hasil('benar', []);
        }

        return $hasil(($m = $this->masalah()) ? 'cek' : 'belum', $m);
    }

    /**
     * Tulis context.ai tanpa menyentuh isi context lainnya (isian driver bisa ditulis bersamaan).
     * updated_at tidak diubah: tetap waktu selesai OCR.
     */
    public function simpanAi(array $ai): void
    {
        DB::update(
            'UPDATE ocr_jobs SET context = JSON_SET(COALESCE(context, JSON_OBJECT()), \'$.ai\', CAST(? AS JSON)) WHERE id = ?',
            [json_encode($ai), $this->id]
        );
        $this->context = array_merge($this->context ?? [], ['ai' => $ai]);
    }

    /**
     * Penilaian hasil baca AI (pembaca ketiga, hanya untuk analisis; tidak mengisi form driver).
     * kode: belum | proses | gagal | tanpa_foto | kosong (AI tidak menemukan angka) | benar | beda | bukan (bukti bayar QRIS/EDC) | tanpa (tidak ada pembanding).
     * wajar = jawaban lolos pemeriksaan kewajaran yang sama dengan OCR (km terakhir, harga per liter/kWh).
     * Panggil sesudah penilaian() (butuh isian driver yang sama).
     *
     * @return array{kode:string, angka:?array, wajar:?bool, detik:?float, model:?string, catatan:?string, sepakatOcr:bool}
     */
    public function penilaianAi(array $nilaiOcr): array
    {
        $ai = $this->context['ai'] ?? null;
        $hasil = fn (string $kode, array $lain = []) => $lain + [
            'kode' => $kode, 'angka' => null, 'wajar' => null, 'detik' => $ai['detik'] ?? null,
            'model' => $ai['model'] ?? null, 'catatan' => null, 'sepakatOcr' => false,
        ];

        if (! $ai) {
            return $hasil('belum');
        }
        if (($ai['status'] ?? '') === 'proses') {
            return $hasil('proses');
        }
        if (($ai['status'] ?? '') === 'tanpa_foto') {
            return $hasil('tanpa_foto', ['catatan' => 'Foto sudah tidak ada saat giliran QWEN.']);
        }
        if (($ai['status'] ?? '') === 'gagal') {
            return $hasil('gagal', ['catatan' => $ai['error'] ?? null]);
        }

        $j = is_array($ai['jawaban'] ?? null) ? $ai['jawaban'] : [];
        $num = fn ($v) => is_numeric($v) ? (float) $v : null;
        if ($this->kind === 'odometer') {
            $angka = ['km' => ($v = $num($j['value'] ?? null)) === null ? null : (int) round($v)];
            $bagian = [['km', 0]];
        } else {
            // QWEN sering mengisi liters dan kwh sekaligus: pakai satuan sesuai jenis kendaraan
            $liter = $num($j['liters'] ?? null) ?: null;
            $kwh   = $num($j['kwh'] ?? null) ?: null;
            $angka = [
                'total'  => ($v = $num($j['total'] ?? null)) === null ? null : (int) round($v),
                'jumlah' => $this->asalForm() === 'charger' ? ($kwh ?? $liter) : ($liter ?? $kwh),
            ];
            $bagian = [['total', 1], ['jumlah', 0.011]];
        }
        if (! array_filter($angka, fn ($v) => $v !== null && $v > 0)) {
            return $hasil('kosong', ['catatan' => ($nilaiOcr['kode'] ?? null) === 'benar'
                ? 'QWEN tidak menemukan angka di foto, OCR sama dengan submit driver.'
                : 'QWEN tidak menemukan angka di foto.']);
        }

        // Pemeriksaan kewajaran (sama dengan yang dipakai untuk OCR)
        $wajar = true;
        if ($this->kind === 'odometer') {
            $last = $this->context['last_km'] ?? null;
            $wajar = $last === null || ($angka['km'] >= $last && $angka['km'] <= $last + (int) ($this->context['max_jump'] ?? 5000));
        } elseif ($angka['total'] && $angka['jumlah']) {
            $satuan = $angka['total'] / $angka['jumlah'];
            $wajar = ($satuan >= 5000 && $satuan <= 40000) || ($satuan >= 1000 && $satuan <= 10000);
        }

        // Sama dengan hasil OCR? (dua pembaca sepakat)
        $r = $this->result ?? [];
        $ocr = $this->kind === 'odometer'
            ? ['km' => $r['value'] ?? null]
            : ['total' => $r['total'] ?? null, 'jumlah' => $r['liters'] ?? $r['kwh'] ?? null];
        // Sepakat = tiap bagian sama-sama kosong, atau sama-sama terisi dengan selisih dalam toleransi
        $sepakat = collect($bagian)->every(fn ($b) => ($angka[$b[0]] === null && $ocr[$b[0]] === null)
            || ($angka[$b[0]] !== null && $ocr[$b[0]] !== null && abs($angka[$b[0]] - $ocr[$b[0]]) <= $b[1]));

        // Bukti bayar tidak memuat liter/kWh: wajar bila QWEN tidak menemukannya.
        // Bila QWEN tetap menyebut jumlah, angkanya dinilai seperti biasa.
        $bukan = $this->buktiBayar() && $angka['jumlah'] === null && $angka['total'] !== null;
        if ($bukan) {
            unset($bagian[1]);
        }

        $driver = $nilaiOcr['isian'] ?? null;
        $lain = ['angka' => $angka, 'wajar' => $wajar, 'sepakatOcr' => $sepakat];
        if (! $driver || ! array_filter($driver, fn ($v) => $v !== null)) {
            return $hasil($bukan ? 'bukan' : 'tanpa', $lain + ['catatan' => ($bukan ? self::KET_BUKTI_BAYAR . ' ' : '')
                . 'Tidak ada submit driver sebagai pembanding.'
                . ($sepakat ? ' Angka QWEN sama dengan OCR.' : ' Angka QWEN berbeda dari OCR.')]);
        }

        $beda = $kosong = false;
        $bagianBeda = [];
        foreach ($bagian as [$k, $tol]) {
            if (($driver[$k] ?? null) === null) {
                continue;
            }
            if ($angka[$k] === null) {
                $kosong = true;
                continue;
            }
            $selisih = abs($angka[$k] - $driver[$k]);
            // Foto sesudah isi BBM: km boleh naik sedikit (sama dengan penilaian OCR)
            if ($k === 'km' && ($this->context['isian']['peran'] ?? '') === 'sesudah' && $angka[$k] >= $driver[$k] && $selisih <= 5) {
                $selisih = 0;
            }
            if ($selisih > $tol) {
                $beda = true;
                $bagianBeda[] = $k;
            }
        }

        // Catatan membandingkan QWEN dengan OCR terhadap submit driver
        $kodeOcr = $nilaiOcr['kode'] ?? null;
        if ($beda) {
            $catatan = match (true) {
                $sepakat && $kodeOcr === 'beda' => 'OCR dan QWEN membaca angka yang sama, berbeda dari submit driver. Kemungkinan driver salah input.',
                $kodeOcr === 'benar'            => 'QWEN berbeda dari submit driver, OCR sama dengan driver.',
                $kodeOcr === 'beda'             => 'OCR dan QWEN sama-sama berbeda dari submit driver, dengan angka yang tidak sama.',
                $kodeOcr === 'kosong'           => 'OCR tidak terbaca, QWEN membaca tetapi berbeda dari submit driver.',
                default                         => 'QWEN berbeda dari submit driver.',
            };
            if (count($bagian) > 1) { // struk: sebutkan bagian mana yang berbeda
                $catatan .= match ($bagianBeda) {
                    ['total']  => ' Yang berbeda hanya total.',
                    ['jumlah'] => ' Yang berbeda hanya liter/kWh.',
                    default    => ' Total dan liter/kWh berbeda.',
                };
            }
            if ($wajar) {
                $catatan .= ' Angka QWEN lolos cek kewajaran: bila driver yang benar, angka ini akan salah terisi seandainya QWEN dipakai mengisi form. Cocokkan dengan foto.';
            } else {
                $catatan .= ' Angka QWEN tidak wajar, jadi akan ditolak pemeriksa kewajaran.';
            }

            return $hasil('beda', $lain + ['catatan' => $catatan]);
        }
        if ($kosong) {
            return $hasil('kosong', $lain + ['catatan' => $kodeOcr === 'benar'
                ? 'QWEN tidak menemukan sebagian angka, OCR sama dengan submit driver.'
                : 'QWEN tidak menemukan sebagian angka.']);
        }

        if ($bukan) {
            return $hasil('bukan', $lain + ['catatan' => self::KET_BUKTI_BAYAR
                . (($driver['total'] ?? null) !== null ? ' Total QWEN sama dengan submit driver.' : '')]);
        }

        return $hasil('benar', $lain + ['catatan' => match ($kodeOcr) {
            'benar'  => 'OCR dan QWEN sama dengan submit driver.',
            'kosong' => 'Terbantu QWEN: OCR tidak terbaca, QWEN sama dengan submit driver.',
            'beda'   => 'QWEN sama dengan submit driver, OCR berbeda. Kemungkinan OCR salah baca.',
            default  => 'QWEN sama dengan submit driver.',
        }]);
    }

    /** Perkiraan sebab hasil baca kosong / berbeda, dari teks mentah yang terbaca. */
    private function sebab(int|float|null $terbaca, int|float|null $driver): string
    {
        $raw = $this->result['raw'] ?? [];
        // Worker mengenali foto yang salah (struk di kolom odometer, hanya jarum tanpa angka ODO, dll.)
        if ($terbaca === null && ! empty($this->result['peringatan'])) {
            return $this->result['peringatan'];
        }
        if ($terbaca === null && count($raw) < 3) {
            return 'Hampir tidak ada tulisan yang terbaca. Kemungkinan foto buram, gelap, atau diambil terlalu jauh.';
        }
        if ($driver === null) {
            return '';
        }

        // Bandingkan digitnya saja; 45.0 dan 45,00 dianggap sama
        $digit = fn ($v) => preg_replace('/\D/', '', is_float($v) ? rtrim(rtrim(number_format($v, 2, '.', ''), '0'), '.') : (string) $v);
        $benar = $digit($driver);
        foreach ($raw as $teks) {
            preg_match_all('/\d[\d.,]*/', (string) $teks, $m);
            foreach ($m[0] as $angka) {
                $angka = rtrim($angka, '.,');
                $tanpaDesimal = preg_replace('/[.,]0{1,2}$/', '', $angka);
                if (in_array($benar, [$digit($angka), $digit($tanpaDesimal)], true)) {
                    return $terbaca === null
                        ? 'Angka submit driver terlihat di foto, tetapi OCR tidak mengenalinya. Kemungkinan besar submit driver benar.'
                        : 'Angka submit driver terlihat di foto, tetapi OCR memilih angka lain. Kemungkinan besar submit driver benar.';
                }
            }
        }
        if ($terbaca === null) {
            return 'Angka submit driver tidak ditemukan di foto.';
        }

        $ocr = $digit($terbaca);
        if (strlen($ocr) < strlen($benar) && $this->sisipan($ocr, $benar)) {
            return 'Ada digit yang terlewat dibaca OCR.';
        }
        if (strlen($ocr) > strlen($benar) && $this->sisipan($benar, $ocr)) {
            return 'OCR membaca digit tambahan yang bukan bagian dari angka.';
        }
        if (strlen($ocr) === strlen($benar)) {
            $n = count(array_diff_assoc(str_split($ocr), str_split($benar)));
            if ($n <= 2) {
                return 'Berbeda ' . $n . ' digit: OCR salah baca atau driver salah input. Cocokkan dengan foto.';
            }
        }

        return 'Selisihnya besar. Periksa foto: kemungkinan salah foto, salah kendaraan, atau salah input.';
    }

    /** Semua digit $pendek muncul berurutan di dalam $panjang (mis. 2086 di 208613). */
    private function sisipan(string $pendek, string $panjang): bool
    {
        $i = 0;
        foreach (str_split($panjang) as $c) {
            if ($i < strlen($pendek) && $c === $pendek[$i]) {
                $i++;
            }
        }

        return $i === strlen($pendek);
    }

    /**
     * Rincian per angka untuk tabel Monitor OCR: km | total | jumlah (liter/kWh).
     * ocr & ai: cocok | beda | tanpa (terbaca, driver tidak mengisi) | kosong (tidak terbaca).
     * pola (null bila tidak ada isian driver):
     * sama (ketiganya sama) | driver (OCR & QWEN sama, driver berbeda) | ocr / ai (hanya itu yang cocok) | beda (tidak ada yang cocok).
     * Bukti bayar QRIS/EDC tidak punya 'jumlah', supaya tidak dihitung "Tidak Terbaca".
     * Toleransi sama dengan penilaian(). Panggil sesudah penilaian() dan penilaianAi().
     *
     * @return array<string, array{ocr:string, ai:string, driver:bool, pola:?string}>
     */
    public function rincian(array $nilaiOcr, array $nilaiAi): array
    {
        $r = $this->result ?? [];
        $ada = fn (array $v) => array_values(array_filter($v, fn ($x) => $x !== null && $x > 0));
        $bagian = $this->kind === 'odometer'
            ? ['km' => [$ada([$r['value'] ?? null]), 0]]
            : ['total' => [$ada([$r['total'] ?? null]), 1], 'jumlah' => [$ada([$r['liters'] ?? null, $r['kwh'] ?? null]), 0.011]];
        if ($this->buktiBayar()) {
            unset($bagian['jumlah']);
        }
        $sesudah = ($this->context['isian']['peran'] ?? '') === 'sesudah';

        $hasil = [];
        foreach ($bagian as $k => [$ocr, $tol]) {
            $ai = $ada([$nilaiAi['angka'][$k] ?? null]);
            $driver = $nilaiOcr['isian'][$k] ?? null;
            $nilai = function (array $baca) use ($driver, $tol, $k, $sesudah) {
                if (! $baca) {
                    return 'kosong';
                }
                if ($driver === null) {
                    return 'tanpa';
                }
                foreach ($baca as $v) {
                    // Foto sesudah isi BBM: km boleh naik sedikit (sama dengan penilaian)
                    if (abs($v - $driver) <= $tol || ($k === 'km' && $sesudah && $v >= $driver && $v - $driver <= 5)) {
                        return 'cocok';
                    }
                }

                return 'beda';
            };
            $o = $nilai($ocr);
            $a = $nilai($ai);
            $sepakat = $ocr && $ai && min(array_map(fn ($v) => abs($v - $ai[0]), $ocr)) <= $tol;
            $hasil[$k] = ['ocr' => $o, 'ai' => $a, 'driver' => $driver !== null, 'pola' => $driver === null ? null : match (true) {
                $o === 'cocok' && $a === 'cocok' => 'sama',
                $o === 'cocok' => 'ocr',
                $a === 'cocok' => 'ai',
                $sepakat => 'driver',
                default => 'beda',
            }];
        }

        return $hasil;
    }

    // origin otomatis diisi dari OCR_ORIGIN di .env (local / cloud)
    protected static function booted(): void
    {
        static::creating(function ($m) {
            if (empty($m->origin)) {
                $m->origin = config('ocr.origin', 'cloud');
            }
        });
    }
}
